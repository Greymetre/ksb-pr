<?php

namespace App\Console\Commands;

use App\Services\Odoo\ExpensePush;
use Illuminate\Console\Command;

/*
| Push checked expenses to Odoo (hr.expense / upsert_fieldkonnect_expense).
| Scheduled every 5 minutes in app/Console/Kernel.php; does nothing until
| ODOO_EXPENSE_PUSH=true and ODOO_EXPENSE_PUSH_FROM are set. See odoo-integration-docs/README.md
|
|   php artisan odoo:push-expenses                  new / changed checked expenses since ODOO_EXPENSE_PUSH_FROM
|   php artisan odoo:push-expenses --id=470 --id=471 only these expenses (works even while the push is switched off)
|   php artisan odoo:push-expenses --id=470 --dry-run   show what would be sent, call nothing
*/
class OdooPushExpenses extends Command
{
    protected $signature = 'odoo:push-expenses
                            {--id=* : Only these expense IDs}
                            {--from= : Expense date from (YYYY-MM-DD), overrides ODOO_EXPENSE_PUSH_FROM}
                            {--limit=200 : Max expenses per run}
                            {--dry-run : Print the payloads, send nothing}';

    protected $description = 'Push checked expenses to Odoo (Expense Push to Odoo)';

    public function handle(ExpensePush $push)
    {
        $ids = array_values(array_filter(array_map('intval', (array) $this->option('id'))));
        $from = $this->option('from') ?: config('services.odoo.expense_push_from');
        $dryRun = (bool) $this->option('dry-run');

        if ($from && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $this->error('--from / ODOO_EXPENSE_PUSH_FROM must be YYYY-MM-DD');
            return self::FAILURE;
        }

        // The scheduler only pushes once Odoo is ready and a start date is agreed
        if (!$ids && !$dryRun) {
            if (!config('services.odoo.expense_push')) {
                $this->info('Expense push is off (ODOO_EXPENSE_PUSH=false). Use --id=... to push single expenses.');
                return self::SUCCESS;
            }
            if (!$from) {
                $this->warn('ODOO_EXPENSE_PUSH_FROM is not set, nothing pushed.');
                return self::SUCCESS;
            }
        }

        $result = $push->run(max((int) $this->option('limit'), 1), $ids ?: null, $from, $dryRun);

        if ($dryRun) {
            foreach ($result['payloads'] as $payload) {
                if ($payload['expense_category_code'] === '') {
                    $this->warn('Expense ' . $payload['fieldkonnect_expense_id'] . ': no Odoo Category Code on its type yet, it will not be sent until one is filled in.');
                }
                $this->line(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            }
        }

        foreach ($ids ? $push->explain($ids) : [] as $id => $reason) {
            if (!$dryRun || !str_contains($reason, 'Odoo Category Code')) {
                $this->warn("Expense {$id} not sent: {$reason}");
            }
        }

        $this->table(['Picked', 'Created', 'Updated', 'Skipped', 'Failed', 'No category code', 'HTTP'], [[
            $result['received'], $result['created'], $result['updated'], $result['skipped'], $result['failed'], $result['unmapped'], $result['status_code'],
        ]]);
        $this->line('Correlation ID: ' . $result['correlation_id']);

        foreach (array_slice($result['errors'], 0, 10) as $error) {
            $this->warn(($error['external_id'] ? 'Expense ' . $error['external_id'] : 'Run') . ': ' . json_encode($error['errors']));
        }

        return $result['status_code'] === 502 ? self::FAILURE : self::SUCCESS;
    }
}
