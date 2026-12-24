<?php

namespace App\Console\Commands;

use App\Services\Odoo\EmployeeSync;
use Illuminate\Console\Command;

/*
| Pull employees from Odoo (by ID) into odoo_employees, linked to FieldKonnect users.
| See odoo-integration-docs/README.md
|
|   php artisan odoo:sync-employees
|   php artisan odoo:sync-employees --id=123 --id=456   (fetch / add these Odoo ids)
*/
class OdooSyncEmployees extends Command
{
    protected $signature = 'odoo:sync-employees {--id=* : Only these Odoo ids (default: every employee FieldKonnect already has)}';

    protected $description = 'Pull employees from Odoo by ID (Employee Master Odoo)';

    public function handle(EmployeeSync $sync)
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
