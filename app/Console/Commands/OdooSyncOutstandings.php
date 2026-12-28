<?php

namespace App\Console\Commands;

use App\Services\Odoo\CustomerOutstandingSync;
use Illuminate\Console\Command;

/*
| Pull the open customer invoices / credit notes snapshot into odoo_customer_outstandings.
| Scheduled twice a day in app/Console/Kernel.php. See odoo-integration-docs/README.md
|
|   php artisan odoo:sync-outstandings
*/
class OdooSyncOutstandings extends Command
{
    protected $signature = 'odoo:sync-outstandings';

    protected $description = 'Pull customer outstanding from Odoo (Customer Outstanding Odoo)';

    public function handle(CustomerOutstandingSync $sync)
    {
        $result = $sync->run();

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
