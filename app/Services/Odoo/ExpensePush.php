<?php

namespace App\Services\Odoo;

use App\Models\Expenses;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/*
|--------------------------------------------------------------------------
| PUSH checked expenses to Odoo (hr.expense / upsert_fieldkonnect_expense).
|--------------------------------------------------------------------------
| Agreed with Odoo (23 Dec 2026):
| - Only expenses accounts have Checked (checker_status 3) or Approved (1) go to Odoo,
|   with the final approved amount. Pending / hold / rejected / deleted ones never go.
| - Category = expenses_types.odoo_category_code (set in the CRM). Types without a code
|   are held back until a code is filled in.
| - Employee = users.employee_codes (Odoo registration_number).
| - Bills go as open links in attachment_urls.
|
| The expense screens are not touched: odoo:push-expenses (every 5 minutes) picks up
| what is new or changed since the last push. Odoo upserts on fieldkonnect_expense_id,
| so a re-send never duplicates. A failed expense is retried after an hour, or as soon
| as it changes. See odoo-integration-docs/README.md
*/
class ExpensePush
{
    public const ENTITY = 'expense_push';

    private const MODEL = 'hr.expense';
    private const METHOD = 'upsert_fieldkonnect_expense';

    // checker_status values that count as approved by accounts
    private const PUSH_STATUSES = [3, 1];
    private const RETRY_AFTER_MINUTES = 60;

    // An expense counts as changed when the row or one of its bills changed
    private const LAST_MODIFIED = 'GREATEST(COALESCE(e.updated_at, e.created_at), COALESCE(md.media_updated_at, e.updated_at, e.created_at))';

    public function __construct(private OdooRpcClient $odoo)
    {
    }

    /**
     * @param  int[]|null  $ids  push only these expenses (still only checked / approved ones), ignoring the date and retry rules
     * @return array{received: int, created: int, updated: int, skipped: int, failed: int, unmapped: int, status_code: int, errors: array, correlation_id: string, payloads?: array}
     */
    public function run(int $limit = 200, ?array $ids = null, ?string $from = null, bool $dryRun = false): array
    {
        $correlationId = (string) Str::uuid();
        $summary = ['received' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0];
        $errors = [];
        $payloads = [];
        $statusCode = 200;

        // A dry run also previews expenses whose type has no Odoo Category Code yet
        $expenses = $this->candidates($limit, $ids, $from, !$dryRun);
        $unmapped = $this->unmappedCount($ids, $from);

        foreach ($expenses as $expense) {
            $summary['received']++;
            try {
                $payload = $this->payload($expense);
                $hash = sha1(json_encode(collect($payload)->except('updated_at')->all()));

                if ($dryRun) {
                    $payloads[] = $payload;
                    $summary['skipped']++;
                    continue;
                }

                // Changed in FieldKonnect but nothing Odoo receives changed (e.g. Checked -> Approved)
                if ($expense->odoo_payload_hash === $hash && $expense->odoo_expense_id) {
                    $this->mark($expense->id, ['odoo_synced_at' => now(), 'odoo_sync_attempted_at' => now(), 'odoo_sync_status' => 'synced', 'odoo_sync_error' => null]);
                    $summary['skipped']++;
                    continue;
                }

                $result = $this->odoo->call(self::MODEL, self::METHOD, [$payload]);
                $data = $result['data'] ?? [];
                $odooId = $data['external_id'] ?? (isset($data['id']) ? self::MODEL . ':' . $data['id'] : $expense->odoo_expense_id);

                $this->mark($expense->id, [
                    'odoo_expense_id' => $odooId,
                    'odoo_sync_status' => 'synced',
                    'odoo_sync_error' => null,
                    'odoo_payload_hash' => $hash,
                    'odoo_synced_at' => now(),
                    'odoo_sync_attempted_at' => now(),
                ]);
                ($result['action'] ?? '') === 'updated' ? $summary['updated']++ : $summary['created']++;
            } catch (Throwable $e) {
                $summary['failed']++;
                $errors[] = ['index' => $summary['received'] - 1, 'external_id' => $expense->id, 'status' => 'failed', 'errors' => ['expense' => [$e->getMessage()]]];
                $this->mark($expense->id, [
                    'odoo_sync_status' => 'failed',
                    'odoo_sync_error' => Str::limit($e->getMessage(), 1000),
                    'odoo_sync_attempted_at' => now(),
                ]);

                // Odoo down, wrong URL/credentials: stop instead of failing every expense in turn
                if ($this->isConnectionProblem($e)) {
                    $statusCode = 502;
                    Log::error('Odoo expense push stopped', ['correlation_id' => $correlationId, 'error' => $e->getMessage()]);
                    break;
                }
            }
        }

        if ($statusCode === 200 && $summary['failed'] > 0) {
            $statusCode = 207;
        }
        if ($unmapped > 0) {
            $errors[] = ['index' => null, 'external_id' => null, 'status' => 'skipped', 'errors' => ['category' => ["{$unmapped} checked expense(s) wait for an Odoo Category Code on their expense type"]]];
        }

        if (!$dryRun && ($summary['received'] > 0 || $statusCode !== 200)) {
            $this->writeLog($correlationId, $summary + ['skipped' => $summary['skipped'] + $unmapped], $statusCode, $errors);
        }

        $out = $summary + ['unmapped' => $unmapped, 'status_code' => $statusCode, 'errors' => $errors, 'correlation_id' => $correlationId];

        return $dryRun ? $out + ['payloads' => $payloads] : $out;
    }

    /**
     * The JSON object Odoo receives in params.args[0].
     */
    public function payload(object $expense): array
    {
        $amount = (float) ($expense->approve_amount ?? $expense->claim_amount ?? 0);
        if ($amount <= 0) {
            throw new RuntimeException('Approved amount must be more than 0');
        }

        $employeeCode = trim((string) $expense->employee_codes);
        if ($employeeCode === '' && trim((string) $expense->employee_name) === '') {
            throw new RuntimeException('Employee has no employee code in FieldKonnect');
        }

        $date = $this->date($expense->date);
        $typeName = ucwords((string) $expense->type_name);

        $payload = [
            'fieldkonnect_expense_id' => 'FK-EXP-' . $expense->id,
            'employee_code' => $employeeCode !== '' ? $employeeCode : null,
            'employee_name' => $expense->employee_name,
            'expense_category_code' => trim((string) $expense->odoo_category_code),
            'name' => trim($typeName . ($date ? ' - ' . $date : '')),
            'date' => $date,
            'quantity' => 1,
            'total_amount' => round($amount, 2),
            'currency_code' => 'INR',
            'payment_mode' => 'own_account',
            'description' => $this->description($expense, $typeName, $amount),
            'attachment_urls' => $this->billUrls($expense->id),
            'updated_at' => Carbon::parse($expense->last_modified)->utc()->format('Y-m-d\TH:i:s\Z'),
        ];
        if ($expense->odoo_expense_id) {
            $payload = ['external_id' => $expense->odoo_expense_id] + $payload;
        }

        return $payload;
    }

    private function candidates(int $limit, ?array $ids, ?string $from, bool $requireCode = true)
    {
        $query = $this->baseQuery($ids, $from);
        if ($requireCode) {
            $query->whereNotNull('t.odoo_category_code')->where('t.odoo_category_code', '<>', '');
        }

        if ($ids === null) {
            // New, or changed since the last push...
            $query->where(fn ($q) => $q->whereNull('e.odoo_synced_at')
                ->orWhereRaw(self::LAST_MODIFIED . ' > e.odoo_synced_at'));
            // ...and not a recent failure that has not changed since
            $query->where(fn ($q) => $q->whereNull('e.odoo_sync_attempted_at')
                ->orWhereRaw(self::LAST_MODIFIED . ' > e.odoo_sync_attempted_at')
                ->orWhere('e.odoo_sync_attempted_at', '<=', now()->subMinutes(self::RETRY_AFTER_MINUTES)));
        }

        return $query->selectRaw('e.*, t.name as type_name, t.allowance_type_id, t.odoo_category_code, '
                . 'u.name as employee_name, u.employee_codes, u.payroll, ap.name as action_by, ' . self::LAST_MODIFIED . ' as last_modified')
            ->orderBy('e.id')
            ->limit($limit)
            ->get();
    }

    /**
     * Why each of these expenses would not be sent (expense id => reason); sendable ones are left out.
     */
    public function explain(array $ids): array
    {
        $labels = [0 => 'Pending', 1 => 'Approved', 2 => 'Rejected', 3 => 'Checked', 4 => 'Checked By Reporting', 5 => 'Hold'];
        $rows = DB::table('expenses as e')->leftJoin('expenses_types as t', 't.id', '=', 'e.expenses_type')
            ->whereIn('e.id', $ids)->get(['e.id', 'e.checker_status', 't.name', 't.odoo_category_code'])->keyBy('id');

        $reasons = [];
        foreach ($ids as $id) {
            $row = $rows->get($id);
            if (!$row) {
                $reasons[$id] = 'not found';
            } elseif (!in_array((int) $row->checker_status, self::PUSH_STATUSES, true)) {
                $reasons[$id] = 'status is ' . ($labels[(int) $row->checker_status] ?? $row->checker_status) . '; only Checked / Approved expenses go to Odoo';
            } elseif (trim((string) $row->odoo_category_code) === '') {
                $reasons[$id] = 'expense type "' . $row->name . '" has no Odoo Category Code';
            }
        }

        return $reasons;
    }

    private function unmappedCount(?array $ids, ?string $from): int
    {
        return $this->baseQuery($ids, $from)
            ->where(fn ($q) => $q->whereNull('t.odoo_category_code')->orWhere('t.odoo_category_code', ''))
            ->whereNull('e.odoo_synced_at')
            ->count();
    }

    private function baseQuery(?array $ids, ?string $from)
    {
        $media = DB::table('media')
            ->selectRaw('model_id, MAX(updated_at) as media_updated_at')
            ->where('model_type', Expenses::class)
            ->where('collection_name', 'expense_file')
            ->groupBy('model_id');

        $query = DB::table('expenses as e')
            ->leftJoinSub($media, 'md', 'md.model_id', '=', 'e.id')
            ->leftJoin('expenses_types as t', 't.id', '=', 'e.expenses_type')
            ->leftJoin('users as u', 'u.id', '=', 'e.user_id')
            ->leftJoin('users as ap', 'ap.id', '=', 'e.approve_reject_by')
            ->whereIn('e.checker_status', self::PUSH_STATUSES);

        if ($ids !== null) {
            $query->whereIn('e.id', $ids);
        } elseif ($from) {
            $query->whereDate('e.date', '>=', $from);
        }

        return $query;
    }

    private function description(object $e, string $typeName, float $amount): string
    {
        $grades = config('constants.pay_roll', []);
        $allowance = config('constants.allowance_type', []);
        $lines = [
            'FieldKonnect expense ID: ' . $e->id,
            'Expense type: ' . $typeName . (isset($allowance[$e->allowance_type_id]) ? ' (' . $allowance[$e->allowance_type_id] . ')' : ''),
        ];
        if ($e->payroll !== null && isset($grades[$e->payroll])) {
            $lines[] = 'Grade: ' . $grades[$e->payroll];
        }
        if ($this->filled($e->from_location ?? null) || $this->filled($e->to_location ?? null)) {
            $lines[] = 'From: ' . ($e->from_location ?: '-') . '  To: ' . ($e->to_location ?: '-');
        }
        if ($this->filled($e->total_km)) {
            $lines[] = 'KM: ' . ($this->filled($e->start_km) ? $e->start_km . ' to ' . ($e->stop_km ?: '-') . ' = ' : '') . $e->total_km
                . ($e->rate !== null && (float) $e->rate > 0 ? ' x Rs ' . (float) $e->rate . '/km' : '');
        }
        if (!empty($e->night_halt)) {
            $lines[] = 'Night halt: Yes';
        }
        $lines[] = 'Claimed: Rs ' . (float) $e->claim_amount . '  Approved: Rs ' . $amount;
        if ($this->filled($e->note)) {
            $lines[] = 'Employee note: ' . trim($e->note);
        }
        if ($this->filled($e->reason)) {
            $lines[] = 'Checker remark: ' . trim($e->reason);
        }
        if ($this->filled($e->action_by)) {
            $lines[] = 'Checked by: ' . $e->action_by;
        }

        return implode("\n", $lines);
    }

    private function billUrls(int $expenseId): array
    {
        return Media::where('model_type', Expenses::class)
            ->where('model_id', $expenseId)
            ->where('collection_name', 'expense_file')
            ->orderBy('id')
            ->get()
            ->map(fn ($media) => $media->getFullUrl())
            ->values()
            ->all();
    }

    private function date($value): ?string
    {
        if (!$this->filled($value)) {
            return null;
        }
        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable $e) {
            return null;
        }
    }

    private function filled($value): bool
    {
        return $value !== null && trim((string) $value) !== '';
    }

    // Query builder update: does not touch expenses.updated_at, so a push never looks like a change
    private function mark(int $id, array $values): void
    {
        DB::table('expenses')->where('id', $id)->update($values);
    }

    private function isConnectionProblem(Throwable $e): bool
    {
        return $e instanceof ConnectionException
            || str_contains($e->getMessage(), 'returned HTTP')
            || str_contains($e->getMessage(), 'not configured');
    }

    private function writeLog(string $correlationId, array $summary, int $statusCode, array $errors): void
    {
        try {
            DB::table('odoo_sync_logs')->insert([
                'correlation_id' => $correlationId,
                'client_id' => null,
                'mode' => config('services.odoo.mode') === 'live' ? 'live' : 'test',
                'entity' => self::ENTITY,
                'method' => 'PUSH',
                'ip' => null,
                'received_count' => $summary['received'],
                'created_count' => $summary['created'],
                'updated_count' => $summary['updated'],
                'skipped_count' => $summary['skipped'],
                'failed_count' => $summary['failed'],
                'status_code' => $statusCode,
                'errors' => $errors ? json_encode(array_slice($errors, 0, 100)) : null,
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::error('Could not write odoo_sync_logs row', ['error' => $e->getMessage()]);
        }
    }
}
