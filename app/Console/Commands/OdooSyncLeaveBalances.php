<?php

namespace App\Console\Commands;

use App\Services\Odoo\LeaveBalanceSync;
use Illuminate\Console\Command;

/*
| Pull employee leave balances into odoo_leave_balances (FieldKonnect balances are not changed).
| Scheduled twice a day in app/Console/Kernel.php. See odoo-integration-docs/README.md
|
|   php artisan odoo:sync-leave-balances
*/
class OdooSyncLeaveBalances extends Command
{
    protected $signature = 'odoo:sync-leave-balances';

    protected $description = 'Pull employee leave balances from Odoo (Leave Balance Odoo)';

    public function handle(LeaveBalanceSync $sync)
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
