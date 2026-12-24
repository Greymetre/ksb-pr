<?php

namespace App\Services\Odoo;

use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Odoo employee master (hr.employee) into odoo_employees, linked to FieldKonnect users.
|--------------------------------------------------------------------------
| Two ways in, saved by the same upsert():
| - Push: Odoo's "Sync to FieldKonnect" -> POST /api/v1/fieldkonnect/employees (receive()).
| - Pull: hr.employee / get_fieldkonnect_employee_list, ID-based (employee_odoo_ids),
|   `php artisan odoo:sync-employees` (employees already known) or `--id=945 --id=2644`.
| Each record: employee_odoo_id / external_id, employee_code, name, work_email, work_phone,
| mobile_phone, department, job_title, manager_external_id, manager_code, manager_name,
| company_code, active, created_at, updated_at.
|
| - Upsert key is the Odoo employee id; re-sending never duplicates. Nothing is deleted.
| - The FieldKonnect user is found by users.odoo_employee_id, else by Odoo's employee_code
|   (users.odoo_employee_code, then users.employee_codes), else by work_email (users.email).
|   A user already linked to another Odoo employee is never taken.
| - On a match only users.odoo_employee_id and users.odoo_employee_code are written. Odoo
|   never creates a user and never changes the user's name, login, role, branch or grade.
| - A record whose updated_at is not newer than the stored one is skipped (unless its link changed).
*/
class EmployeeSync extends OdooPullSync
{
    public const ENTITY = 'employees';

    private const IDS_PER_REQUEST = 500;

    private ?array $onlyIds = null;

    public function entity(): string
    {
        return self::ENTITY;
    }

    protected function source(): array
    {
        return ['hr.employee', 'get_fieldkonnect_employee_list'];
    }

    protected function pageSize(): int
    {
        return 500;
    }

    /**
     * Odoo returns employees only for the IDs asked for: every employee already known
     * (odoo_employees / users.odoo_employee_id), or only those given to withIds().
     */
    protected function requests(): array
    {
        $ids = $this->onlyIds ?? DB::table('odoo_employees')->pluck('employee_odoo_id')
            ->merge(DB::table('users')->whereNotNull('odoo_employee_id')->pluck('odoo_employee_id'))
            ->map(fn ($id) => (int) $id)->filter()->unique()->sort()->values()->all();

        return array_map(fn ($chunk) => ['employee_odoo_ids' => $chunk], array_chunk($ids, self::IDS_PER_REQUEST));
    }

    protected function mergeRequestIntoRecords(): bool
    {
        return false;
    }

    /** Pull only these Odoo employee ids */
    public function withIds(array $ids): self
    {
        $this->onlyIds = array_values(array_unique(array_filter(array_map([ProductSync::class, 'idFrom'], $ids))));

        return $this;
    }

    /**
     * One employee PUSHED by Odoo (POST /api/v1/fieldkonnect/employees).
     *
     * @return array{status: string, user_id: ?int, errors?: array}
     */
    public function receive(array $payload, string $correlationId): array
    {
        $result = $this->upsert($payload + ['push_payload' => $payload], $correlationId);
        $odooId = $this->odooId($payload);
        $userId = $odooId ? DB::table('odoo_employees')->where('employee_odoo_id', $odooId)->value('user_id') : null;

        return $result + ['user_id' => $userId ? (int) $userId : null];
    }

    protected function upsert(array $record, string $correlationId): array
    {
        $odooId = $this->odooId($record);
        $name = trim((string) ($record['name'] ?? ''));

        if (!$odooId || $name === '') {
            return ['status' => 'failed', 'errors' => ['record' => ['external_id (or employee_odoo_id) and name are required.']]];
        }

        $code = trim((string) ($record['employee_code'] ?? '')) ?: null;
        $email = strtolower(trim((string) ($record['work_email'] ?? ''))) ?: null;
        [$userId, $linkMethod] = $this->findUser($odooId, $code, $email);
        $odooUpdatedAt = $this->toLocal($record['updated_at'] ?? null);

        $existing = DB::table('odoo_employees')->where('employee_odoo_id', $odooId)
            ->first(['id', 'odoo_updated_at', 'user_id']);

        if ($existing && $this->isUnchanged($existing, $odooUpdatedAt) && (int) $existing->user_id === (int) $userId) {
            return ['status' => 'skipped'];
        }

        if ($userId) {
            DB::table('users')->where('id', $userId)->update(['odoo_employee_id' => $odooId, 'odoo_employee_code' => $code]);
        }
        // A user that pointed at this Odoo employee but no longer matches is unlinked
        DB::table('users')->where('odoo_employee_id', $odooId)->when($userId, fn ($q) => $q->where('id', '!=', $userId))
            ->update(['odoo_employee_id' => null, 'odoo_employee_code' => null]);

        $row = [
            'employee_code' => $code,
            'name' => $name,
            'work_email' => $email,
            'work_phone' => $record['work_phone'] ?? null,
            'mobile_phone' => $record['mobile_phone'] ?? null,
            'department' => $record['department'] ?? null,
            'job_title' => $record['job_title'] ?? null,
            'manager_odoo_id' => ProductSync::idFrom($record['manager_external_id'] ?? null) ?: null,
            'manager_code' => $record['manager_code'] ?? null,
            'manager_name' => $record['manager_name'] ?? null,
            'company_code' => $record['company_code'] ?? null,
            'active' => filter_var($record['active'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'user_id' => $userId,
            'link_method' => $linkMethod,
            'odoo_created_at' => $this->toLocal($record['created_at'] ?? null),
            'odoo_updated_at' => $odooUpdatedAt,
            'last_correlation_id' => $correlationId,
            'raw_payload' => json_encode($record),
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('odoo_employees')->where('id', $existing->id)->update($row);
            return ['status' => 'updated'];
        }

        DB::table('odoo_employees')->insert($row + ['employee_odoo_id' => $odooId, 'created_at' => now()]);

        return ['status' => 'created'];
    }

    /** Pull sends employee_odoo_id, push sends external_id "hr.employee:<id>" */
    private function odooId(array $record): int
    {
        return ProductSync::idFrom($record['employee_odoo_id'] ?? $record['external_id'] ?? null);
    }

    /**
     * @return array{0: ?int, 1: ?string} [users.id, how it matched]
     */
    private function findUser(int $odooId, ?string $code, ?string $email): array
    {
        $users = fn () => DB::table('users')->whereNull('deleted_at');
        // Not linked yet, or already linked to this same Odoo employee
        $free = fn ($q) => $q->where(fn ($w) => $w->whereNull('odoo_employee_id')->orWhere('odoo_employee_id', $odooId));

        if ($id = $users()->where('odoo_employee_id', $odooId)->orderBy('id')->value('id')) {
            return [(int) $id, 'odoo_id'];
        }

        if ($code) {
            $id = $free($users())->where('odoo_employee_code', $code)->orderBy('id')->value('id')
                ?? $free($users())->where('employee_codes', $code)->orderBy('id')->value('id');
            if ($id) {
                return [(int) $id, 'employee_code'];
            }
        }

        if ($email && ($id = $free($users())->whereRaw('LOWER(TRIM(email)) = ?', [$email])->orderBy('id')->value('id'))) {
            return [(int) $id, 'email'];
        }

        return [null, null];
    }
}
