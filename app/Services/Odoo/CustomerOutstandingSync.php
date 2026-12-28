<?php

namespace App\Services\Odoo;

use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Odoo customer outstanding (open invoices / credit notes) into odoo_customer_outstandings.
|--------------------------------------------------------------------------
| Odoo: account.move / get_fieldkonnect_customer_outstandings, full snapshot (no
| updated_since, so Odoo returns every open item as of today). `php artisan
| odoo:sync-outstandings` (cron twice a day).
| Each record: external_id, party_external_id, party_code, party_name, company_code,
| invoice_no, invoice_date, due_date, currency_code, original_amount, paid_amount,
| credit_note_amount, outstanding_amount, overdue_amount, days_overdue, ageing_bucket,
| credit_limit, available_credit, as_of_date, updated_at. Credit notes come negative.
|
| - It is a snapshot: after a complete read, items Odoo no longer returns (paid / settled)
|   are removed. A failed read changes nothing.
| - customer_id links the FieldKonnect customer through odoo_customers (party id), else
|   customers.sap_code. FieldKonnect `customers` is never changed.
*/
class CustomerOutstandingSync extends OdooPullSync
{
    public const ENTITY = 'customer_outstandings';

    /** Odoo party id => FieldKonnect customers.id */
    private array $customers = [];

    public function entity(): string
    {
        return self::ENTITY;
    }

    protected function source(): array
    {
        return ['account.move', 'get_fieldkonnect_customer_outstandings'];
    }

    protected function pageSize(): int
    {
        return 500;
    }

    protected function requests(): array
    {
        return [['include_settled' => false]];
    }

    protected function mergeRequestIntoRecords(): bool
    {
        return false;
    }

    /** Snapshot: drop items no longer open; load the party -> customer links */
    protected function prepare(array $records): void
    {
        $ids = array_values(array_filter(array_map(fn ($r) => ProductSync::idFrom($r['external_id'] ?? null), $records)));
        DB::table('odoo_customer_outstandings')->whereNotIn('move_odoo_id', $ids ?: [0])->delete();

        $this->customers = DB::table('customers')->whereNull('deleted_at')->where('sap_code', 'REGEXP', '^[0-9]+$')
            ->orderByDesc('id')->pluck('id', 'sap_code')->mapWithKeys(fn ($id, $code) => [(int) $code => (int) $id])->all();
        foreach (DB::table('odoo_customers')->whereNotNull('customer_id')->pluck('customer_id', 'customer_odoo_id') as $odooId => $customerId) {
            $this->customers[(int) $odooId] = (int) $customerId;
        }
    }

    protected function upsert(array $record, string $correlationId): array
    {
        $moveId = ProductSync::idFrom($record['external_id'] ?? $record['invoice_external_id'] ?? null);
        if (!$moveId) {
            return ['status' => 'failed', 'errors' => ['record' => ['external_id (account.move id) is required.']]];
        }

        $partyId = ProductSync::idFrom($record['party_external_id'] ?? null) ?: null;
        $customerId = $partyId ? ($this->customers[$partyId] ?? null) : null;
        $odooUpdatedAt = $this->toLocal($record['updated_at'] ?? null);
        $asOf = $record['as_of_date'] ?? null;

        $existing = DB::table('odoo_customer_outstandings')->where('move_odoo_id', $moveId)
            ->first(['id', 'odoo_updated_at', 'customer_id', 'as_of_date']);
        // Same invoice state, same day (ageing depends on the day) and same link: nothing to do
        if ($existing && $this->isUnchanged($existing, $odooUpdatedAt) && (string) $existing->as_of_date === (string) $asOf
            && (int) $existing->customer_id === (int) $customerId) {
            return ['status' => 'skipped'];
        }

        $original = (float) ($record['original_amount'] ?? 0);
        $row = [
            'party_odoo_id' => $partyId,
            'party_code' => $record['party_code'] ?? null,
            'party_name' => $record['party_name'] ?? null,
            'invoice_no' => $record['invoice_no'] ?? null,
            'invoice_type' => $original < 0 ? 'credit_note' : 'invoice', // credit notes come negative
            'invoice_date' => $record['invoice_date'] ?? null,
            'due_date' => $record['due_date'] ?? null,
            'currency_code' => $record['currency_code'] ?? null,
            'original_amount' => $original,
            'paid_amount' => (float) ($record['paid_amount'] ?? 0),
            'credit_note_amount' => (float) ($record['credit_note_amount'] ?? 0),
            'outstanding_amount' => (float) ($record['outstanding_amount'] ?? 0),
            'overdue_amount' => (float) ($record['overdue_amount'] ?? 0),
            'days_overdue' => (int) ($record['days_overdue'] ?? 0),
            'ageing_bucket' => $record['ageing_bucket'] ?? null,
            'credit_limit' => $record['credit_limit'] ?? null,
            'available_credit' => $record['available_credit'] ?? null,
            'as_of_date' => $asOf,
            'company_code' => isset($record['company_code']) ? (string) $record['company_code'] : null,
            'customer_id' => $customerId,
            'odoo_updated_at' => $odooUpdatedAt,
            'last_correlation_id' => $correlationId,
            'raw_payload' => json_encode($record),
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('odoo_customer_outstandings')->where('id', $existing->id)->update($row);
            return ['status' => 'updated'];
        }

        DB::table('odoo_customer_outstandings')->insert($row + ['move_odoo_id' => $moveId, 'created_at' => now()]);

        return ['status' => 'created'];
    }
}
