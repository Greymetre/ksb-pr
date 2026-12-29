<?php

namespace App\Console\Commands;

use App\Services\Odoo\OrderPush;
use Illuminate\Console\Command;

/*
| Push approved primary orders to Odoo (sale.order / upsert_fieldkonnect_sale_order).
| Scheduled every 5 minutes in app/Console/Kernel.php; does nothing until
| ODOO_ORDER_PUSH=true (start date ODOO_ORDER_PUSH_FROM, default 2027-01-01). See odoo-integration-docs/README.md
|
|   php artisan odoo:push-orders                     approved primary orders new or changed since the last push
|   php artisan odoo:push-orders --id=158            only this order, if approved (works even while the push is switched off)
|   php artisan odoo:push-orders --id=158 --dry-run  show what would be sent, call nothing
*/
class OdooPushOrders extends Command
{
    protected $signature = 'odoo:push-orders
                            {--id=* : Only these order IDs}
                            {--from= : Order date from (YYYY-MM-DD), overrides ODOO_ORDER_PUSH_FROM}
                            {--limit=100 : Max orders per run}
                            {--dry-run : Print the payloads, send nothing}';

    protected $description = 'Push approved primary orders to Odoo (Sale Order Push to Odoo)';

    public function handle(OrderPush $push)
    {
        $ids = array_values(array_filter(array_map('intval', (array) $this->option('id'))));
        $from = $this->option('from') ?: config('services.odoo.order_push_from');
        $dryRun = (bool) $this->option('dry-run');

        if ($from && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $this->error('--from / ODOO_ORDER_PUSH_FROM must be YYYY-MM-DD');
            return self::FAILURE;
        }

        // The scheduler only pushes once switched on and a start date is set
        if (!$ids && !$dryRun) {
            if (!config('services.odoo.order_push')) {
                $this->info('Order push is off (ODOO_ORDER_PUSH=false). Use --id=... to push single orders.');
                return self::SUCCESS;
            }
            if (!$from) {
                $this->warn('ODOO_ORDER_PUSH_FROM is not set, nothing pushed.');
                return self::SUCCESS;
            }
        }

        // Checked before sending: afterwards a just-sent record would read as "already sent"
        $notSent = $ids ? $push->explain($ids) : [];

        $result = $push->run(max((int) $this->option('limit'), 1), $ids ?: null, $from, $dryRun);

        if ($dryRun) {
            foreach ($result['payloads'] as $payload) {
                $this->line(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            }
        }

        foreach ($notSent as $id => $reason) {
            $this->warn("Order {$id} not sent: {$reason}");
        }

        $this->table(['Picked', 'Created', 'Updated', 'Skipped', 'Failed', 'HTTP'], [[
            $result['received'], $result['created'], $result['updated'], $result['skipped'], $result['failed'], $result['status_code'],
        ]]);
        $this->line('Correlation ID: ' . $result['correlation_id']);

        foreach (array_slice($result['errors'], 0, 10) as $error) {
            $this->warn('Order ' . $error['external_id'] . ' (' . $error['status'] . '): ' . json_encode($error['errors']));
        }

        return $result['status_code'] === 502 ? self::FAILURE : self::SUCCESS;
    }
}
