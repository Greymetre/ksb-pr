<?php

namespace App\Console\Commands;

use App\Services\Odoo\ProductSync;
use Illuminate\Console\Command;

/*
| Pull products from Odoo into odoo_products.
| Scheduled twice a day in app/Console/Kernel.php. See odoo-integration-docs/README.md
|
|   php artisan odoo:sync-products
|   php artisan odoo:sync-products --id=123 --id=456   (fetch / add these Odoo ids)
*/
class OdooSyncProducts extends Command
{
    protected $signature = 'odoo:sync-products {--id=* : Only these Odoo ids (default: every product FieldKonnect already has)}';

    protected $description = 'Pull products from Odoo (Product Master Odoo)';

    public function handle(ProductSync $sync)
    {
        $result = ($this->option('id') ? $sync->withIds($this->option('id')) : $sync)->run();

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
