<?php

namespace App\Services\Odoo;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Odoo order status and dispatches into odoo_order_dispatches.
|--------------------------------------------------------------------------
| Odoo: sale.order / get_fieldkonnect_order_dispatches, only orders that carry a
| FieldKonnect order no (only_fieldkonnect_orders), delta by updated_since (the newest
| odoo_updated_at already stored, minus 10 minutes). `php artisan odoo:sync-dispatches`
| (cron twice a day) or `--full` to read everything again.
| Each record: external_id, fieldkonnect_order_id, fieldkonnect_order_no, odoo_order_no,
| order_status_code/name, status_reason, total_order_qty, total_dispatched_qty, pending_qty,
| fully_dispatched, cancelled_at, company_code, created_at, updated_at, dispatches[] (lines[]).
|
| - One row per Odoo sale order; upsert key is its id. Nothing is deleted.
| - order_id links the FieldKonnect order by fieldkonnect_order_id, else orders.orderno.
|   FieldKonnect `orders` is never changed.
*/
class OrderDispatchSync extends OdooPullSync
{
    public const ENTITY = 'order_dispatches';

    private bool $full = false;

    public function entity(): string
    {
        return self::ENTITY;
    }

    protected function source(): array
    {
        return ['sale.order', 'get_fieldkonnect_order_dispatches'];
    }

    protected function pageSize(): int
    {
        return 500;
    }

    /** Read every FieldKonnect order again, not only the ones changed since the last pull */
    public function full(): self
    {
        $this->full = true;

        return $this;
    }

    protected function requests(): array
    {
        $args = ['only_fieldkonnect_orders' => true];

        $last = $this->full ? null : DB::table('odoo_order_dispatches')->max('odoo_updated_at');
        if ($last) {
            $args['updated_since'] = Carbon::parse($last, config('app.timezone'))->subMinutes(10)->utc()->format('Y-m-d\TH:i:s\Z');
        }

        return [$args];
    }

    protected function mergeRequestIntoRecords(): bool
    {
        return false;
    }

    protected function upsert(array $record, string $correlationId): array
    {
        $odooId = ProductSync::idFrom($record['external_id'] ?? null);
        if (!$odooId) {
            return ['status' => 'failed', 'errors' => ['record' => ['external_id (sale order id) is required.']]];
        }

        $fkOrderNo = trim((string) ($record['fieldkonnect_order_no'] ?? '')) ?: null;
        $orderId = $this->findOrder($record['fieldkonnect_order_id'] ?? null, $fkOrderNo);
        $odooUpdatedAt = $this->toLocal($record['updated_at'] ?? null);

        $existing = DB::table('odoo_order_dispatches')->where('sale_order_odoo_id', $odooId)->first(['id', 'odoo_updated_at', 'order_id']);
        if ($existing && $this->isUnchanged($existing, $odooUpdatedAt) && (int) $existing->order_id === (int) $orderId) {
            return ['status' => 'skipped'];
        }

        $dispatches = is_array($record['dispatches'] ?? null) ? $record['dispatches'] : [];
        $last = collect($dispatches)->sortBy(fn ($d) => (string) ($d['dispatch_date'] ?? ''))->last();

        $row = [
            'fieldkonnect_order_no' => $fkOrderNo,
            'odoo_order_no' => $record['odoo_order_no'] ?? null,
            'order_status_code' => $record['order_status_code'] ?? null,
            'order_status_name' => $record['order_status_name'] ?? null,
            'status_reason' => isset($record['status_reason']) ? mb_substr((string) $record['status_reason'], 0, 500) : null,
            'total_order_qty' => $record['total_order_qty'] ?? null,
            'total_dispatched_qty' => $record['total_dispatched_qty'] ?? null,
            'pending_qty' => $record['pending_qty'] ?? null,
            'fully_dispatched' => filter_var($record['fully_dispatched'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'dispatch_count' => count($dispatches),
            'last_dispatch_no' => $last['dispatch_no'] ?? null,
            'last_dispatch_date' => $this->toLocal($last['dispatch_date'] ?? null),
            'last_invoice_no' => $last['invoice_no'] ?? null,
            'dispatches' => json_encode($dispatches),
            'cancelled_at' => $this->toLocal($record['cancelled_at'] ?? null),
            'company_code' => isset($record['company_code']) ? (string) $record['company_code'] : null,
            'order_id' => $orderId,
            'odoo_created_at' => $this->toLocal($record['created_at'] ?? null),
            'odoo_updated_at' => $odooUpdatedAt,
            'last_correlation_id' => $correlationId,
            'raw_payload' => json_encode($record),
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('odoo_order_dispatches')->where('id', $existing->id)->update($row);
            return ['status' => 'updated'];
        }

        DB::table('odoo_order_dispatches')->insert($row + ['sale_order_odoo_id' => $odooId, 'created_at' => now()]);

        return ['status' => 'created'];
    }

    private function findOrder($fkOrderId, ?string $fkOrderNo): ?int
    {
        if ($fkOrderId && ($id = DB::table('orders')->whereNull('deleted_at')->where('id', (int) $fkOrderId)->value('id'))) {
            return (int) $id;
        }
        if ($fkOrderNo && ($id = DB::table('orders')->whereNull('deleted_at')->where('orderno', $fkOrderNo)->value('id'))) {
            return (int) $id;
        }

        return null;
    }
}
