<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Expenses;
use App\Models\ExpensesType;
use App\Models\User;
use Carbon\Carbon;
use PDF;

/**
 * Builds the "Expense Report" PDF. Shared by the CRM (ExpensesController) and the
 * mobile API (Api\ExpensesTypeController) so both download exactly the same report.
 */
class ExpensePdfService
{
    public const STATUS_LABELS = [
        '0' => 'Pending',
        '1' => 'Approved',
        '2' => 'Rejected',
        '3' => 'Checked',
        '4' => 'Checked By Reporting',
        '5' => 'Hold',
    ];

    /**
     * @param array<int>|null $accessibleUserIds null = no restriction (all users)
     * @param int|null        $userId            null = every accessible user
     * @param array<string>   $excludedStatuses  checker_status values left out of the report
     */
    public function build(?array $accessibleUserIds, ?int $userId, string $startDate, string $endDate, array $excludedStatuses = ['0', '2'])
    {
        $expenses = Expenses::with(['expense_type', 'users.getdesignation', 'users.getbranch', 'users.getdivision', 'users.getdepartment'])
            ->when($accessibleUserIds !== null, function ($query) use ($accessibleUserIds) {
                $query->whereIn('user_id', $accessibleUserIds);
            })
            ->when(!empty($userId), function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            // Default (CRM) excludes pending (0) and rejected (2); callers may override
            ->when(!empty($excludedStatuses), function ($query) use ($excludedStatuses) {
                $query->whereNotIn('checker_status', $excludedStatuses);
            })
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date')
            ->orderBy('user_id')
            ->get();

        // Only render expense types present in the selected report. The master contains
        // payroll-specific variants, so showing every row creates dozens of empty columns.
        $expenseTypes = ExpensesType::query()
            ->whereIn('id', $expenses->pluck('expenses_type')->filter()->unique())
            ->select('id', 'name')
            ->orderBy('name')
            ->get()
            ->groupBy(function ($type) {
                return trim((string) $type->name);
            })
            ->map(function ($types, $name) {
                return [
                    'name' => $name,
                    'ids' => $types->pluck('id')->map(function ($id) {
                        return (int) $id;
                    })->all(),
                ];
            })
            ->values();

        $attendanceByUserDate = Attendance::query()
            ->whereIn('user_id', $expenses->pluck('user_id')->unique())
            ->whereBetween('punchin_date', [$startDate, $endDate])
            ->orderBy('punchin_time')
            ->get()
            ->keyBy(function ($attendance) {
                return $attendance->user_id . '|' . Carbon::parse($attendance->punchin_date)->toDateString();
            });

        return PDF::loadView('expenses.pdf', [
            'expenses' => $expenses,
            'expenseTypes' => $expenseTypes,
            'attendanceByUserDate' => $attendanceByUserDate,
            'startDate' => Carbon::parse($startDate),
            'endDate' => Carbon::parse($endDate),
            'submissionDate' => Carbon::now(),
            'selectedUser' => !empty($userId) ? User::find($userId) : null,
            'statusLabels' => self::STATUS_LABELS,
        ])->setPaper('a4', 'landscape');
    }

    public static function fileName(string $startDate, string $endDate): string
    {
        return 'expense-report-' . $startDate . '-to-' . $endDate . '.pdf';
    }
}
