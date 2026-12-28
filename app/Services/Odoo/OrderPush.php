<?php

namespace App\Services\Odoo;

use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/*
|--------------------------------------------------------------------------
| PUSH approved primary orders to Odoo (sale.order / upsert_fieldkonnect_sale_order).
|--------------------------------------------------------------------------
| Agreed with Odoo (28 Dec 2026), spec FIELDKONNECT_TO_ODOO_SALE_ORDER_API_SPEC.pdf:
| - Only approved orders (orders.approved_at, the Approve button on the order screen).
| - Only primary orders: a Distributor / Dealer buying for itself (seller = buyer). Retailer
|   (secondary) orders never go.
| - Orders dated from 1 Jan 2027 (ODOO_ORDER_PUSH_FROM).
| - Party = the buyer's Odoo res.partner ID (odoo_customers.customer_odoo_id, else the numeric
|   "Odoo Code" customers.sap_code); GSTIN and mobile go along as Odoo's fallbacks.
| - Product = products.odoo_product_id, product code as fallback.
| - client_order_ref = orders.orderno, fieldkonnect_order_id = orders.id,
|   fieldkonnect_order_line_id = order_details.id (Order Dispatch returns these).
| - An approved order that changes is pushed again: Odoo updates its quotation while it is
|   still draft / sent. Once confirmed there Odoo answers ORDER_LOCKED; the order is then
|   marked locked and never sent again. Cancelled orders are not sent (handled by phone).
|
| odoo:push-orders (every 5 minutes) does the work; a failed order is retried after an
| hour, or as soon as it changes. See odoo-integration-docs/README.md
*/
class OrderPush
{
    public const ENTITY = 'order_push';

    private const MODEL = 'sale.order';
    private const METHOD = 'upsert_fieldkonnect_sale_order';

    private const CANCELLED_STATUS = 4;
    private const PRIMARY_TYPES = ['distributor', 'dealer'];
    private const RETRY_AFTER_MINUTES = 60;

    // Odoo error codes that mean Odoo itself cannot take orders now: stop the run
    private const STOP_CODES = ['INTEGRATION_DISABLED'];

    // An order counts as changed when the order row or any of its lines changed
    private const LAST_MODIFIED = 'GREATEST(COALESCE(o.updated_at, o.created_at), COALESCE(ld.lines_updated_at, o.updated_at, o.created_at))';

    public function __construct(private OdooRpcClient $odoo)
    {
    }

    /**
     * @param  int[]|null  $ids  push only these orders (still only approved primary ones), ignoring the date and retry rules
     * @return array{received: int, created: int, updated: int, skipped: int, failed: int, status_code: int, errors: array, correlation_id: string, payloads?: array}
     */
    public function run(int $limit = 100, ?array $ids = null, ?string $from = null, bool $dryRun = false): array
    {
        $correlationId = (string) Str::uuid();
        $summary = ['received' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0];
        $errors = [];
        $payloads = [];
        $statusCode = 200;

        foreach ($this->candidates($limit, $ids, $from) as $order) {
            $summary['received']++;
            try {
                $payload = $this->payload($order);
                // updated_at moves on every touch; compare what Odoo actually keeps
                $hash = sha1(json_encode(array_diff_key($payload, ['updated_at' => true])));

                if ($dryRun) {
                    $payloads[] = $payload;
                    $summary['skipped']++;
                    continue;
                }

                // Touched (e.g. approved, a dispatch saved) but nothing Odoo gets has changed
                if ($order->odoo_sync_status === 'synced' && $order->odoo_payload_hash === $hash) {
                    $this->mark($order->id, ['odoo_synced_at' => now(), 'odoo_sync_attempted_at' => now()]);
                    $summary['skipped']++;
                    continue;
                }

                $result = $this->odoo->call(self::MODEL, self::METHOD, [$payload]);
                $data = $result['data'] ?? [];

                $this->mark($order->id, [
                    'odoo_sale_order_id' => $data['external_id'] ?? (isset($data['id']) ? self::MODEL . ':' . $data['id'] : $order->odoo_sale_order_id),
                    'odoo_order_name' => $data['name'] ?? $order->odoo_order_name,
                    'odoo_state' => $data['state'] ?? null,
                    'odoo_sync_status' => 'synced',
                    'odoo_sync_error' => null,
                    'odoo_payload_hash' => $hash,
                    'odoo_synced_at' => now(),
                    'odoo_sync_attempted_at' => now(),
                ]);
                ($result['action'] ?? '') === 'updated' ? $summary['updated']++ : $summary['created']++;
            } catch (Throwable $e) {
                $code = $e instanceof OdooRpcException ? $e->errorCode : null;

                if ($code === 'ORDER_LOCKED') {
                    // Confirmed / locked / cancelled in Odoo: changes from here on are handled by hand
                    $summary['skipped']++;
                    $errors[] = ['index' => $summary['received'] - 1, 'external_id' => $order->id, 'status' => 'locked', 'errors' => ['order' => [$e->getMessage()]]];
                    $this->mark($order->id, [
                        'odoo_sync_status' => 'locked',
                        'odoo_sync_error' => Str::limit($e->getMessage(), 1000),
                        'odoo_synced_at' => now(),
                        'odoo_sync_attempted_at' => now(),
                    ]);
                    continue;
                }

                $summary['failed']++;
                $errors[] = ['index' => $summary['received'] - 1, 'external_id' => $order->id, 'status' => 'failed', 'errors' => ['order' => [$e->getMessage()]]];
                $this->mark($order->id, [
                    'odoo_sync_status' => 'failed',
                    'odoo_sync_error' => Str::limit($e->getMessage(), 1000),
                    'odoo_sync_attempted_at' => now(),
                ]);

                // Odoo down, wrong URL/credentials, integration switched off: stop instead of failing every order in turn
                if ($this->isConnectionProblem($e)) {
                    $statusCode = 502;
                    Log::error('Odoo order push stopped', ['correlation_id' => $correlationId, 'error' => $e->getMessage()]);
                    break;
                }
            }
        }

        if ($statusCode === 200 && $summary['failed'] > 0) {
            $statusCode = 207;
        }
        if (!$dryRun && ($summary['received'] > 0 || $statusCode !== 200)) {
            $this->writeLog($correlationId, $summary, $statusCode, $errors);
        }

        $out = $summary + ['status_code' => $statusCode, 'errors' => $errors, 'correlation_id' => $correlationId];
        if ($dryRun) {
            $out['payloads'] = $payloads;
        }

        return $out;
    }

    /**
     * Is this order one that goes to Odoo once approved? (primary Distributor / Dealer order, not cancelled)
     */
    public static function isPrimary(object $order, ?string $buyerTypeName): bool
    {
        return $order->buyer_id && (int) $order->buyer_id === (int) $order->seller_id
            && in_array(strtolower(trim((string) $buyerTypeName)), self::PRIMARY_TYPES, true);
    }

    private function payload(object $o): array
    {
        $lines = DB::table('order_details as d')
            ->leftJoin('products as p', 'p.id', '=', 'd.product_id')
            ->where('d.order_id', $o->id)
            ->orderBy('d.id')
            ->get(['d.id', 'd.quantity', 'd.price', 'd.discount', 'p.product_code', 'p.product_name', 'p.odoo_product_id']);

        if ($lines->isEmpty()) {
            throw new RuntimeException('Order has no product lines');
        }

        $partnerId = $o->party_odoo_id ?: (preg_match('/^\d+$/', trim((string) $o->sap_code)) ? trim($o->sap_code) : null);
        $vat = strtoupper(trim((string) ($o->party_gstin ?: $o->gstin_no)));
        $mobile = $this->mobile($o->buyer_mobile);
        if (!$partnerId && $vat === '' && !$mobile) {
            throw new RuntimeException('Customer "' . $o->buyer_name . '" has no Odoo ID (Odoo Code), GSTIN or mobile');
        }

        $orderLines = [];
        foreach ($lines as $l) {
            if ((float) $l->quantity <= 0) {
                continue;
            }
            $productCode = trim((string) $l->product_code);
            if (!$l->odoo_product_id && $productCode === '') {
                throw new RuntimeException('Product "' . $l->product_name . '" has no Odoo product ID or product code');
            }
            $line = ['fieldkonnect_order_line_id' => (int) $l->id];
            $line += $l->odoo_product_id ? ['product_id' => (int) $l->odoo_product_id] : [];
            $line += $productCode !== '' ? ['product_code' => $productCode] : [];
            $line += [
                'product_uom_qty' => (float) $l->quantity,
                'price_unit' => round((float) $l->price, 2),
                // order_details.discount is a percentage
                'discount' => (float) $l->discount > 0 && (float) $l->discount < 100 ? round((float) $l->discount, 2) : 0.0,
            ];
            $orderLines[] = $line;
        }
        if (!$orderLines) {
            throw new RuntimeException('Order has no line with quantity above 0');
        }

        $payload = [
            'client_order_ref' => $o->orderno,
            'fieldkonnect_order_id' => (int) $o->id,
        ];
        $payload += $partnerId ? ['partner_id' => (int) $partnerId] : [];
        $payload += $vat !== '' ? ['partner_vat' => $vat] : [];
        $payload += $mobile ? ['partner_mobile' => $mobile] : [];
        $payload += array_filter([
            'date_order' => Carbon::parse($o->created_at ?: $o->order_date)->utc()->format('Y-m-d\TH:i:s\Z'),
            'sales_person_code' => trim((string) ($o->odoo_employee_code ?: $o->employee_codes)) ?: null,
            'status' => 'Approved',
            'note' => $this->note($o),
        ], fn ($v) => $v !== null);
        $payload['order_line'] = $orderLines;
        $payload['updated_at'] = Carbon::parse($o->last_modified)->utc()->format('Y-m-d\TH:i:s\Z');

        return $payload;
    }

    private function note(object $o): ?string
    {
        $remark = trim((string) $o->order_remark);
        $lines = ['FieldKonnect order ' . $o->orderno . ($o->order_date ? ' dated ' . substr($o->order_date, 0, 10) : '')];
        if ($remark !== '' && strtoupper($remark) !== 'NA') {
            $lines[] = 'Remark: ' . $remark;
        }
        if ($o->employee_name) {
            $lines[] = 'Booked by: ' . $o->employee_name;
        }
        if ($o->approver_name) {
            $lines[] = 'Approved by: ' . $o->approver_name . ' on ' . Carbon::parse($o->approved_at)->format('d-m-Y H:i');
        }

        return implode("\n", $lines);
    }

    private function candidates(int $limit, ?array $ids, ?string $from)
    {
        $query = $this->baseQuery($ids, $from)
            ->where(fn ($q) => $q->whereNull('o.odoo_sync_status')->orWhere('o.odoo_sync_status', '!=', 'locked'))
            // New, or changed since Odoo last accepted it
            ->where(fn ($q) => $q->whereNull('o.odoo_synced_at')->orWhereRaw(self::LAST_MODIFIED . ' > o.odoo_synced_at'));

        if ($ids === null) {
            // Not a recent failure that has not changed since
            $query->where(fn ($q) => $q->whereNull('o.odoo_sync_status')->orWhere('o.odoo_sync_status', '!=', 'failed')
                ->orWhereRaw(self::LAST_MODIFIED . ' > o.odoo_sync_attempted_at')
                ->orWhere('o.odoo_sync_attempted_at', '<=', now()->subMinutes(self::RETRY_AFTER_MINUTES)));
        }

        return $query->selectRaw('o.*, ' . self::LAST_MODIFIED . ' as last_modified, '
                . 'b.name as buyer_name, b.mobile as buyer_mobile, b.sap_code, cd.gstin_no, oc.customer_odoo_id as party_odoo_id, oc.gstin as party_gstin, '
                . 'u.name as employee_name, u.employee_codes, u.odoo_employee_code, ap.name as approver_name')
            ->orderBy('o.approved_at')->orderBy('o.id')
            ->limit($limit)
            ->get();
    }

    /**
     * Why each of these orders would not be sent (order id => reason); sendable ones are left out.
     */
    public function explain(array $ids): array
    {
        $rows = DB::table('orders as o')
            ->leftJoin('customers as b', 'b.id', '=', 'o.buyer_id')
            ->leftJoin('customer_types as ct', 'ct.id', '=', 'b.customertype')
            ->whereIn('o.id', $ids)
            ->get(['o.id', 'o.buyer_id', 'o.seller_id', 'o.status_id', 'o.deleted_at', 'o.approved_at', 'o.odoo_sync_status', 'o.odoo_synced_at', 'o.odoo_order_name', 'ct.type_name'])
            ->keyBy('id');

        $reasons = [];
        foreach ($ids as $id) {
            $row = $rows->get($id);
            if (!$row || $row->deleted_at) {
                $reasons[$id] = 'not found';
            } elseif (!self::isPrimary($row, $row->type_name)) {
                $reasons[$id] = 'not a primary Distributor / Dealer order; only primary orders go to Odoo';
            } elseif ((int) $row->status_id === self::CANCELLED_STATUS) {
                $reasons[$id] = 'order is cancelled';
            } elseif (!$row->approved_at) {
                $reasons[$id] = 'order is not approved yet (Approve button on the order screen)';
            } elseif ($row->odoo_sync_status === 'locked') {
                $reasons[$id] = 'already confirmed in Odoo' . ($row->odoo_order_name ? ' (' . $row->odoo_order_name . ')' : '') . '; changes are handled by hand';
            }
        }

        return $reasons;
    }

    private function baseQuery(?array $ids, ?string $from)
    {
        $lines = DB::table('order_details')->selectRaw('order_id, MAX(updated_at) as lines_updated_at')->groupBy('order_id');
        // Odoo partner linked to the customer by the Primary Customer pull
        $parties = DB::table('odoo_customers')->where('is_deleted', 0)->whereNotNull('customer_id')
            ->selectRaw('customer_id, MAX(customer_odoo_id) as customer_odoo_id, MAX(gstin) as gstin')->groupBy('customer_id');

        $query = DB::table('orders as o')
            ->leftJoinSub($lines, 'ld', 'ld.order_id', '=', 'o.id')
            ->join('customers as b', 'b.id', '=', 'o.buyer_id')
            ->join('customer_types as ct', 'ct.id', '=', 'b.customertype')
            ->leftJoin('customer_details as cd', 'cd.customer_id', '=', 'b.id')
            ->leftJoinSub($parties, 'oc', 'oc.customer_id', '=', 'b.id')
            ->leftJoin('users as u', 'u.id', '=', DB::raw('COALESCE(o.executive_id, o.created_by)'))
            ->leftJoin('users as ap', 'ap.id', '=', 'o.approved_by')
            ->whereNull('o.deleted_at')
            ->whereNotNull('o.approved_at')
            ->whereColumn('o.seller_id', 'o.buyer_id')
            ->whereIn(DB::raw('LOWER(TRIM(ct.type_name))'), self::PRIMARY_TYPES)
            ->where(fn ($q) => $q->whereNull('o.status_id')->orWhere('o.status_id', '!=', self::CANCELLED_STATUS));

        if ($ids !== null) {
            $query->whereIn('o.id', $ids);
        } elseif ($from) {
            $query->whereDate('o.order_date', '>=', $from);
        }

        return $query;
    }

    private function mobile($value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        }

        return strlen($digits) === 10 ? $digits : null;
    }

    // Query builder update: does not touch orders.updated_at, so a push never looks like a change
    private function mark(int $id, array $values): void
    {
        DB::table('orders')->where('id', $id)->update($values);
    }

    private function isConnectionProblem(Throwable $e): bool
    {
        if ($e instanceof ConnectionException || str_contains($e->getMessage(), 'not configured')) {
            return true;
        }
        if ($e instanceof OdooRpcException) {
            if ($e->errorCode) {
                return in_array($e->errorCode, self::STOP_CODES, true);
            }
            // HTTP error with no Odoo error code: Odoo down / wrong URL / auth
            return str_contains($e->getMessage(), 'returned HTTP');
        }

        return false;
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
