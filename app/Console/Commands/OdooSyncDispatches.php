<?php

namespace App\Console\Commands;

use App\Services\Odoo\OrderDispatchSync;
use Illuminate\Console\Command;

/*
| Pull Odoo order status and dispatches into odoo_order_dispatches.
| Scheduled twice a day in app/Console/Kernel.php. See odoo-integration-docs/README.md
|
|   php artisan odoo:sync-dispatches
|   php artisan odoo:sync-dispatches --full
*/
class OdooSyncDispatches extends Command
{
    protected $signature = 'odoo:sync-dispatches {--full : Read every FieldKonnect order again, not only those changed since the last pull}';

    protected $description = 'Pull order status and dispatches from Odoo (Order Dispatch Odoo)';

    public function handle(OrderDispatchSync $sync)
    {
        $result = ($this->option('full') ? $sync->full() : $sync)->run();

        $this->table(['Received', 'Created', 'Updated', 'Skipped', 'Failed', 'HTTP'], [[
            $result['received'], $result['created'], $result['updated'], $result['skipped'], $result['failed'], $result['status_code'],
        ]]);
        $this->line('Correlation ID: ' . $result['correlation_id']);

        foreach (array_slice($result['errors'], 0, 10) as $error) {
            $this->warn(($error['external_id'] ?? 'request') . ': ' . json_encode($error['errors']));
        }

        return $result['status_code'] === 502 ? self::FAILURE : self::SUCCESS;
    }
}
