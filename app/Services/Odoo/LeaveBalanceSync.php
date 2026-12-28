<?php

namespace App\Services\Odoo;

use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Odoo employee leave balances into odoo_leave_balances.
|--------------------------------------------------------------------------
| Odoo: hr.employee / get_fieldkonnect_leave_balances, full snapshot of every active
| employee as of today. `php artisan odoo:sync-leave-balances` (cron twice a day).
| Each record: external_id ("hr.employee:<id>_leave:<type id>"), employee_external_id,
| employee_code, leave_type_code/name, period_start, period_end, opening_balance, accrued,
| availed, pending, adjusted, available_balance, as_of_date, expiry_date, active, updated_at.
|
| - Upsert key is Odoo's external_id. After a complete read, balances Odoo no longer
|   returns are removed. A failed read changes nothing.
| - user_id links the FieldKonnect user by users.odoo_employee_id (set by EmployeeSync).
| - Shown on Odoo Sync -> Leave Balance Odoo only: FieldKonnect's own leave balances
|   (users.casual_leave_balance etc.) are NOT changed.
*/
class LeaveBalanceSync extends OdooPullSync
{
    public const ENTITY = 'leave_balances';

    /** Odoo employee id => users.id */
    private array $users = [];

    public function entity(): string
    {
        return self::ENTITY;
    }

    protected function source(): array
    {
        return ['hr.employee', 'get_fieldkonnect_leave_balances'];
    }

    protected function pageSize(): int
    {
        return 500;
    }

    protected function mergeRequestIntoRecords(): bool
    {
        return false;
    }

    protected function prepare(array $records): void
    {
        $keys = array_values(array_filter(array_map(fn ($r) => trim((string) ($r['external_id'] ?? '')), $records)));
        DB::table('odoo_leave_balances')->whereNotIn('balance_key', $keys ?: [''])->delete();

        $this->users = DB::table('users')->whereNull('deleted_at')->whereNotNull('odoo_employee_id')
            ->pluck('id', 'odoo_employee_id')->mapWithKeys(fn ($id, $odooId) => [(int) $odooId => (int) $id])->all();
    }

    protected function upsert(array $record, string $correlationId): array
    {
        $key = trim((string) ($record['external_id'] ?? ''));
        if ($key === '') {
            return ['status' => 'failed', 'errors' => ['record' => ['external_id is required.']]];
        }

        $employeeId = ProductSync::idFrom($record['employee_external_id'] ?? null) ?: null;
        $userId = $employeeId ? ($this->users[$employeeId] ?? null) : null;
        $odooUpdatedAt = $this->toLocal($record['updated_at'] ?? null);

        $row = [
            'employee_odoo_id' => $employeeId,
            'employee_code' => $record['employee_code'] ?? null,
            'leave_type_code' => ($record['leave_type_code'] ?? null) ?: null,
            'leave_type_name' => $record['leave_type_name'] ?? null,
            'period_start' => $record['period_start'] ?? null,
            'period_end' => $record['period_end'] ?? null,
            'opening_balance' => (float) ($record['opening_balance'] ?? 0),
            'accrued' => (float) ($record['accrued'] ?? 0),
            'availed' => (float) ($record['availed'] ?? 0),
            'pending' => (float) ($record['pending'] ?? 0),
            'adjusted' => (float) ($record['adjusted'] ?? 0),
            'available_balance' => (float) ($record['available_balance'] ?? 0),
            'as_of_date' => $record['as_of_date'] ?? null,
            'expiry_date' => $record['expiry_date'] ?? null,
            'active' => filter_var($record['active'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'user_id' => $userId,
            'odoo_updated_at' => $odooUpdatedAt,
        ];

        // Balances move with leaves taken, not only with the employee's write_date: compare the
        // payload itself (as_of_date left out, it changes every day) and the user link
        $existing = DB::table('odoo_leave_balances')->where('balance_key', $key)->first(['id', 'raw_payload', 'user_id']);
        if ($existing && (int) $existing->user_id === (int) $userId && $this->comparable(json_decode((string) $existing->raw_payload, true) ?: []) === $this->comparable($record)) {
            return ['status' => 'skipped'];
        }

        $row += ['last_correlation_id' => $correlationId, 'raw_payload' => json_encode($record), 'updated_at' => now()];

        if ($existing) {
            DB::table('odoo_leave_balances')->where('id', $existing->id)->update($row);
            return ['status' => 'updated'];
        }

        DB::table('odoo_leave_balances')->insert($row + ['balance_key' => $key, 'created_at' => now()]);

        return ['status' => 'created'];
    }

    private function comparable(array $record): string
    {
        unset($record['as_of_date']);
        ksort($record);

        return json_encode($record);
    }
}
