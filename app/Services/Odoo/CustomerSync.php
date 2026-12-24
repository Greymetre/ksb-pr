<?php

namespace App\Services\Odoo;

use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Pulls primary customers / dealers from Odoo into odoo_customers.
|--------------------------------------------------------------------------
| Odoo: res.partner / get_fieldkonnect_customer_list, ID-based: party_odoo_ids of the
| customers FieldKonnect already knows, 500 per call (Odoo returns nothing without IDs).
| Each record: odoo_parent_id, firm_name, contact_person_name, mobile, phone, email,
| street, street2, city, district, state, pin_code, country, gstin, salesperson,
| customer_type, customer_type_id, active, is_deleted, created_at, updated_at.
| Run by `php artisan odoo:sync-customers` (cron, twice a day) and by
| "Sync now" on Odoo Sync -> Primary Customer Odoo.
|
| - Upsert key is odoo_parent_id (stored as customer_odoo_id); re-syncing never duplicates.
| - A record whose updated_at is not newer than the stored one is skipped.
| - Nothing is removed (an ID-based answer is never the full list).
| - New customers come from Odoo's push (POST /api/v1/fieldkonnect/parties) or
|   `php artisan odoo:sync-customers --id=80 --id=82`.
| - customer_id links to FieldKonnect `customers` by Odoo ID first (customers.sap_code,
|   "Odoo Code" on the customer form = odoo_parent_id), else by GSTIN
|   (customer_details.gstin_no), else by 10-digit mobile. `customers` is never changed.
*/
class CustomerSync extends OdooPullSync
{
    public const ENTITY = 'customers';

    /** FieldKonnect customers.sap_code (Odoo ID) => customers.id */
    private array $odooCodes = [];
    private array $gstinCache = [];
    private array $mobileCache = [];
    private ?array $onlyIds = null;

    private const IDS_PER_REQUEST = 500;

    public function entity(): string
    {
        return self::ENTITY;
    }

    protected function source(): array
    {
        return ['res.partner', 'get_fieldkonnect_customer_list'];
    }

    /**
     * Odoo returns customers only for the IDs asked for (ID-based pull, 24 Dec 2026):
     * every customer FieldKonnect already knows (odoo_customers, or a numeric Odoo code on
     * customers.sap_code), or only those given to withIds(). New customers arrive by
     * Odoo's push (POST /api/v1/fieldkonnect/parties) or by `odoo:sync-customers --id=`.
     */
    protected function requests(): array
    {
        $ids = $this->onlyIds ?? DB::table('odoo_customers')->pluck('customer_odoo_id')
            ->merge(DB::table('customers')->whereNull('deleted_at')->where('sap_code', 'REGEXP', '^[0-9]+$')->pluck('sap_code'))
            ->map(fn ($id) => (int) $id)->filter()->unique()->sort()->values()->all();

        return array_map(fn ($chunk) => ['party_odoo_ids' => $chunk], array_chunk($ids, self::IDS_PER_REQUEST));
    }

    protected function mergeRequestIntoRecords(): bool
    {
        return false;
    }

    protected function pageSize(): int
    {
        return 500;
    }

    /** Pull only these Odoo partner ids (e.g. a new customer) */
    public function withIds(array $ids): self
    {
        $this->onlyIds = array_values(array_unique(array_filter(array_map([ProductSync::class, 'idFrom'], $ids))));

        return $this;
    }

    /**
     * Nothing is deleted: Odoo now returns only the IDs asked for, so a customer missing
     * from the answer is not proof it is gone.
     */
    protected function prepare(array $records): void
    {
        $this->loadOdooCodes();
    }

    /** Oldest customer wins when two share an Odoo code */
    private function loadOdooCodes(): void
    {
        $this->odooCodes = [];
        DB::table('customers')->whereNull('deleted_at')
            ->whereNotNull('sap_code')->where('sap_code', '!=', '')
            ->orderBy('id')
            ->get(['id', 'sap_code'])
            ->each(function ($c) {
                $this->odooCodes[trim((string) $c->sap_code)] ??= (int) $c->id;
            });
    }

    /**
     * One party PUSHED by Odoo ("Sync to FieldKonnect", POST /api/v1/fieldkonnect/parties).
     * Odoo's push payload is mapped to the pull record and saved by the same upsert();
     * nothing is removed (that is only done by the full pull). A party can be pushed again
     * to update it.
     *
     * @return array{status: string, customer_id: ?int, errors?: array}
     */
    public function receive(array $payload, string $correlationId): array
    {
        $odooId = ProductSync::idFrom($payload['external_id'] ?? null);
        $billing = is_array($payload['billing_address'] ?? null) ? $payload['billing_address'] : [];
        $join = fn (...$parts) => implode(', ', array_filter(array_map(fn ($p) => trim((string) $p), $parts))) ?: null;

        $this->odooCodes = [];
        if ($odooId) {
            $id = DB::table('customers')->whereNull('deleted_at')->where('sap_code', (string) $odooId)->orderBy('id')->value('id');
            if ($id) {
                $this->odooCodes[(string) $odooId] = (int) $id;
            }
        }

        $record = [
            'odoo_parent_id' => $odooId,
            'firm_name' => trim((string) ($payload['legal_name'] ?? '')) ?: trim((string) ($payload['trade_name'] ?? '')),
            'contact_person_name' => $payload['contact_person'] ?? null,
            'mobile' => $payload['mobile'] ?? null,
            'phone' => $payload['alternate_mobile'] ?? null,
            'email' => $payload['email'] ?? null,
            'street' => $billing['address_line_1'] ?? null,
            'street2' => $join($billing['address_line_2'] ?? null, $billing['landmark'] ?? null),
            'city' => $billing['city_name'] ?? $payload['area_territory_name'] ?? null,
            'district' => $billing['district_name'] ?? null,
            'state' => $billing['state_name'] ?? $payload['sales_zone_name'] ?? null,
            'pin_code' => $billing['pincode'] ?? null,
            'country' => $billing['country_name'] ?? null,
            'gstin' => $payload['gst_number'] ?? null,
            'salesperson' => $payload['sales_employee_code'] ?? null,
            'customer_type' => $payload['party_type'] ?? null,
            'active' => $payload['active'] ?? true,
            'is_deleted' => $payload['is_deleted'] ?? false,
            'created_at' => $payload['created_at'] ?? null,
            'updated_at' => $payload['updated_at'] ?? null,
            'push_payload' => $payload,
        ];

        $result = $this->upsert($record, $correlationId);
        $customerId = $odooId ? DB::table('odoo_customers')->where('customer_odoo_id', $odooId)->value('customer_id') : null;

        return $result + ['customer_id' => $customerId ? (int) $customerId : null];
    }

    protected function upsert(array $record, string $correlationId): array
    {
        $odooId = $this->odooId($record);
        $firmName = trim((string) ($record['firm_name'] ?? ''));

        if (!$odooId || $firmName === '') {
            return ['status' => 'failed', 'errors' => ['record' => ['odoo_parent_id and firm_name are required.']]];
        }

        $gstin = strtoupper(trim((string) ($record['gstin'] ?? ''))) ?: null;
        $customerId = $this->odooCodes[(string) $odooId] ?? $this->resolveCustomerId($gstin, $record['mobile'] ?? null);
        $odooUpdatedAt = $this->toLocal($record['updated_at'] ?? null);

        $existing = DB::table('odoo_customers')
            ->where('customer_odoo_id', $odooId)
            ->first(['id', 'odoo_updated_at', 'customer_id']);

        // Unchanged in Odoo: nothing to do, unless the FieldKonnect link changed
        if ($existing && $this->isUnchanged($existing, $odooUpdatedAt) && (int) $existing->customer_id === (int) $customerId) {
            return ['status' => 'skipped'];
        }

        $row = [
            'firm_name' => $firmName,
            'contact_person_name' => $record['contact_person_name'] ?? null,
            'mobile' => $record['mobile'] ?? null,
            'phone' => $record['phone'] ?? null,
            'email' => $record['email'] ?? null,
            'street' => isset($record['street']) ? trim($record['street'], " ,") : null,
            'street2' => $record['street2'] ?? null,
            'city' => $record['city'] ?? null,
            'district' => $record['district'] ?? null,
            'state' => $record['state'] ?? null,
            'pin_code' => $record['pin_code'] ?? null,
            'country' => $record['country'] ?? null,
            'gstin' => $gstin,
            'salesperson' => is_scalar($record['salesperson'] ?? null) ? $record['salesperson'] : null,
            'customer_type' => $record['customer_type'] ?? null,
            'customer_type_id' => !empty($record['customer_type_id']) ? (int) $record['customer_type_id'] : null,
            'active' => filter_var($record['active'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'is_deleted' => filter_var($record['is_deleted'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'customer_id' => $customerId,
            'odoo_created_at' => $this->toLocal($record['created_at'] ?? null),
            'odoo_updated_at' => $odooUpdatedAt,
            'last_correlation_id' => $correlationId,
            'raw_payload' => json_encode($record),
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('odoo_customers')->where('id', $existing->id)->update($row);
            return ['status' => 'updated'];
        }

        DB::table('odoo_customers')->insert($row + [
            'customer_odoo_id' => $odooId,
            'created_at' => now(),
        ]);

        return ['status' => 'created'];
    }

    /** Odoo sends the partner id as odoo_parent_id (party_odoo_id in Scenario B) */
    private function odooId(array $record): int
    {
        return (int) ($record['odoo_parent_id'] ?? $record['party_odoo_id'] ?? 0);
    }

    /**
     * GSTIN against customer_details.gstin_no, then the last 10 digits of mobile
     * against customers.mobile (only when Odoo's mobile is a real 10-digit number).
     */
    private function resolveCustomerId(?string $gstin, $mobile): ?int
    {
        if ($gstin) {
            if (!array_key_exists($gstin, $this->gstinCache)) {
                $id = DB::table('customer_details as cd')
                    ->join('customers as c', 'c.id', '=', 'cd.customer_id')
                    ->whereNull('c.deleted_at')
                    ->where('cd.gstin_no', $gstin)
                    ->value('c.id');
                $this->gstinCache[$gstin] = $id ? (int) $id : null;
            }
            if ($this->gstinCache[$gstin]) {
                return $this->gstinCache[$gstin];
            }
        }

        $digits = preg_replace('/\D/', '', (string) $mobile);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        }
        if (strlen($digits) !== 10) {
            return null;
        }

        if (!array_key_exists($digits, $this->mobileCache)) {
            $id = DB::table('customers')->whereNull('deleted_at')->where('mobile', $digits)->value('id');
            $this->mobileCache[$digits] = $id ? (int) $id : null;
        }

        return $this->mobileCache[$digits];
    }
}
