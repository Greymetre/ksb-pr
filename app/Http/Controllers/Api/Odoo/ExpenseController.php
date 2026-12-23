<?php

namespace App\Http\Controllers\Api\Odoo;

use App\Http\Controllers\Controller;
use App\Models\Expenses;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/*
| FieldKonnect -> Odoo employee expenses (read only, live data). A new expense shows up here as soon
| as it is created in FieldKonnect. Incremental sync with updated_since.
| API spec: odoo-integration-docs/expense-api.md
*/
class ExpenseController extends Controller
{
    private const MAX_PAGE_SIZE = 200;

    // Same codes as the CRM expense list (checker_status)
    private const STATUS = [
        0 => 'Pending',
        1 => 'Approved',
        2 => 'Rejected',
        3 => 'Checked',
        4 => 'Checked By Reporting',
        5 => 'Hold',
    ];

    // An expense counts as changed when the expense row or one of its bills (attachments) changed
    private const LAST_MODIFIED = 'GREATEST(COALESCE(e.updated_at, e.created_at), COALESCE(md.media_updated_at, e.updated_at, e.created_at))';

    public function index(Request $request)
    {
        $client = $request->attributes->get('odoo_client');
        $correlationId = $request->attributes->get('correlation_id');

        $since = null;
        if ($request->filled('updated_since')) {
            try {
                $since = Carbon::parse((string) $request->query('updated_since'))->setTimezone(config('app.timezone'));
            } catch (\Throwable $e) {
                return $this->error($request, $client, 'updated_since must be a date-time, e.g. 2026-12-23 09:30:00', 'updated_since');
            }
        }
        foreach (['from_date', 'to_date'] as $field) {
            if ($request->filled($field) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query($field))) {
                return $this->error($request, $client, "$field must be YYYY-MM-DD", $field);
            }
        }

        $statusCode = null;
        if ($request->filled('status')) {
            $statusCode = collect(self::STATUS)->search(fn ($label) => strcasecmp($label, trim((string) $request->query('status'))) === 0);
            if ($statusCode === false) {
                return $this->error($request, $client, 'status must be one of: ' . implode(', ', self::STATUS), 'status');
            }
        }

        $pageSize = min(max((int) $request->query('page_size', 50), 1), self::MAX_PAGE_SIZE);
        $page = max((int) $request->query('page', 1), 1);

        $media = DB::table('media')
            ->selectRaw('model_id, MAX(updated_at) as media_updated_at')
            ->where('model_type', Expenses::class)
            ->where('collection_name', 'expense_file')
            ->groupBy('model_id');

        $query = DB::table('expenses as e')
            ->leftJoinSub($media, 'md', 'md.model_id', '=', 'e.id')
            ->leftJoin('users as u', 'u.id', '=', 'e.user_id');

        if ($since) {
            $query->whereRaw(self::LAST_MODIFIED . ' >= ?', [$since->format('Y-m-d H:i:s')]);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('e.date', '>=', $request->query('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('e.date', '<=', $request->query('to_date'));
        }
        if ($request->filled('expense_id')) {
            $query->where('e.id', (int) $request->query('expense_id'));
        }
        if ($request->filled('employee_code')) {
            $query->where('u.employee_codes', $request->query('employee_code'));
        }
        if ($statusCode !== null) {
            $statusCode === 0
                ? $query->where(fn ($q) => $q->where('e.checker_status', 0)->orWhereNull('e.checker_status'))
                : $query->where('e.checker_status', $statusCode);
        }

        $total = (clone $query)->count();
        $expenses = $query->selectRaw('e.*, ' . self::LAST_MODIFIED . ' as last_modified')
            ->orderBy('last_modified')->orderBy('e.id')
            ->forPage($page, $pageSize)
            ->get();

        $data = $this->build($expenses);
        $totalPages = (int) ceil($total / $pageSize);

        $this->writeLog($request, $client, $data->count(), 200, []);

        return response()->json([
            'success' => true,
            'message' => 'Records fetched successfully',
            'data' => $data,
            'pagination' => [
                'page' => $page,
                'page_size' => $pageSize,
                'total_records' => $total,
                'total_pages' => $totalPages,
                'has_next' => $page < $totalPages,
            ],
            'correlation_id' => $correlationId,
        ]);
    }

    private function build($expenses)
    {
        if ($expenses->isEmpty()) {
            return collect();
        }

        $types = DB::table('expenses_types')->whereIn('id', $expenses->pluck('expenses_type')->filter()->unique())
            ->get(['id', 'name', 'allowance_type_id'])->keyBy('id');

        $userIds = $expenses->pluck('user_id')->merge($expenses->pluck('approve_reject_by'))->filter()->unique();
        $users = DB::table('users as u')
            ->leftJoin('designations as dg', 'dg.id', '=', 'u.designation_id')
            ->leftJoin('divisions as dv', 'dv.id', '=', 'u.division_id')
            ->leftJoin('branches as br', 'br.id', '=', 'u.branch_id')
            ->whereIn('u.id', $userIds)
            ->get(['u.id', 'u.name', 'u.employee_codes', 'u.payroll', 'u.reportingid', 'dg.designation_name', 'dv.division_name', 'br.branch_name'])
            ->keyBy('id');

        $managerIds = $users->pluck('reportingid')->filter()
            ->flatMap(fn ($ids) => explode(',', (string) $ids))
            ->map(fn ($id) => (int) trim($id))->filter()->unique();
        $managers = DB::table('users')->whereIn('id', $managerIds)->pluck('name', 'id');

        $bills = Media::where('model_type', Expenses::class)
            ->where('collection_name', 'expense_file')
            ->whereIn('model_id', $expenses->pluck('id'))
            ->orderBy('id')
            ->get()
            ->groupBy('model_id');

        $allowanceTypes = config('constants.allowance_type', []);
        $grades = config('constants.pay_roll', []);

        return $expenses->map(function ($e) use ($types, $users, $managers, $bills, $allowanceTypes, $grades) {
            $type = $types->get($e->expenses_type);
            $user = $users->get($e->user_id);
            $approver = $users->get($e->approve_reject_by);

            return [
                'expense_id' => $e->id,
                'expense_date' => $this->date($e->date),
                'status' => self::STATUS[(int) $e->checker_status] ?? 'Pending',
                'employee' => [
                    'code' => $user && $user->employee_codes !== null ? trim($user->employee_codes) : null,
                    'name' => $user->name ?? null,
                    'designation' => $user->designation_name ?? null,
                    'grade' => $user && $user->payroll !== null ? ($grades[$user->payroll] ?? null) : null,
                    'reporting_manager' => $user && $user->reportingid
                        ? collect(explode(',', (string) $user->reportingid))->map(fn ($id) => $managers->get((int) trim($id)))->filter()->implode(', ') ?: null
                        : null,
                    'branch' => $user->branch_name ?? null,
                    'zone' => $user->division_name ?? null,
                ],
                'expense_type' => [
                    'id' => $type ? (int) $type->id : null,
                    'name' => $type ? ucwords($type->name) : null,
                    'allowance_type' => $type ? ($allowanceTypes[$type->allowance_type_id] ?? null) : null,
                ],
                'rate' => $e->rate !== null ? (float) $e->rate : null,
                'claim_amount' => $e->claim_amount !== null ? (float) $e->claim_amount : null,
                'approve_amount' => $e->approve_amount !== null ? (float) $e->approve_amount : null,
                'from_location' => $this->text($e->from_location ?? null),
                'to_location' => $this->text($e->to_location ?? null),
                'night_halt' => isset($e->night_halt) ? (bool) $e->night_halt : false,
                'start_km' => $this->number($e->start_km),
                'stop_km' => $this->number($e->stop_km),
                'total_km' => $this->number($e->total_km),
                'note' => $this->text($e->note),
                'remark' => $this->text($e->reason),
                'action_by' => $approver->name ?? null,
                'attachments' => ($bills->get($e->id) ?? collect())->map(fn ($m) => [
                    'file_name' => $m->file_name,
                    'mime_type' => $m->mime_type,
                    'url' => $m->getFullUrl(),
                ])->values(),
                'created_at' => $e->created_at,
                'updated_at' => $e->last_modified,
                'time_zone' => config('app.timezone'),
            ];
        })->values();
    }

    private function date($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable $e) {
            return (string) $value;
        }
    }

    private function number($value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }

    private function text($value): ?string
    {
        $value = $value === null ? '' : trim((string) $value);

        return $value !== '' ? $value : null;
    }

    private function error(Request $request, $client, string $message, string $field)
    {
        $this->writeLog($request, $client, 0, 400, [['field' => $field, 'message' => $message]]);

        return response()->json([
            'success' => false,
            'error' => ['code' => 'VALIDATION_ERROR', 'message' => $message, 'details' => [['field' => $field]]],
            'correlation_id' => $request->attributes->get('correlation_id'),
        ], 400);
    }

    private function writeLog(Request $request, $client, int $count, int $statusCode, array $errors): void
    {
        try {
            DB::table('odoo_sync_logs')->insert([
                'correlation_id' => $request->attributes->get('correlation_id'),
                'client_id' => $client->id,
                'mode' => $client->mode,
                'entity' => 'expenses',
                'method' => $request->method(),
                'ip' => $request->ip(),
                'received_count' => $count,
                'status_code' => $statusCode,
                'errors' => $errors ? json_encode($errors) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Could not write odoo_sync_logs row', ['error' => $e->getMessage()]);
        }
    }
}
