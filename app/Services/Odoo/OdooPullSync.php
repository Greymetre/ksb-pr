<?php

namespace App\Services\Odoo;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/*
|--------------------------------------------------------------------------
| Base for modules PULLED from Odoo (categories, sub-categories...).
|--------------------------------------------------------------------------
| run() pages through an Odoo method, hands each record to upsert(), and
| writes one odoo_sync_logs row per run (method = PULL).
|
| - One bad record never blocks the others.
| - Odoo unreachable / auth failed: nothing is changed, run logged as HTTP 502.
*/
abstract class OdooPullSync
{
    // Stops a broken has_next from looping forever
    private const MAX_PAGES = 500;

    public function __construct(protected OdooRpcClient $odoo)
    {
    }

    /** odoo_sync_logs.entity */
    abstract public function entity(): string;

    /** [Odoo model, Odoo method] */
    abstract protected function source(): array;

    /** Records asked from Odoo per call; override for big masters */
    protected function pageSize(): int
    {
        return 100;
    }

    /**
     * Extra args per Odoo request; one paginated read per entry (e.g. one per parent
     * category). Each entry is also merged into the records it returned.
     */
    protected function requests(): array
    {
        return [[]];
    }

    /**
     * Whether each request's extra args are merged into the records it returned
     * (off for ID-based reads, where the args are just the list of IDs asked for).
     */
    protected function mergeRequestIntoRecords(): bool
    {
        return true;
    }

    /**
     * Called once with every record read from Odoo, before prepare(); a module may
     * add or adjust records here (e.g. a placeholder sub-category).
     */
    protected function transform(array $records): array
    {
        return $records;
    }

    /**
     * Called once with every record of the run, before the first upsert().
     */
    protected function prepare(array $records): void
    {
    }

    /**
     * @return array{status: string, errors?: array}  status: created | updated | skipped | failed
     */
    abstract protected function upsert(array $record, string $correlationId): array;

    /**
     * @return array{received: int, created: int, updated: int, skipped: int, failed: int, status_code: int, errors: array, correlation_id: string}
     */
    public function run(): array
    {
        [$model, $method] = $this->source();
        $correlationId = (string) Str::uuid();
        $summary = ['received' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0];
        $errors = [];
        $statusCode = 200;

        try {
            // All pages are read first, so a module can look across records (e.g. the
            // sub-category tree) and nothing is written or removed on a half-read run.
            $records = [];
            foreach ($this->requests() as $extra) {
                $page = 1;
                do {
                    $result = $this->odoo->call($model, $method, [
                        $extra + ['page' => $page, 'page_size' => $this->pageSize()],
                    ]);
                    foreach ($result['data'] ?? [] as $record) {
                        $records[] = $this->mergeRequestIntoRecords() ? $record + $extra : $record;
                    }

                    $hasNext = !empty($result['pagination']['has_next']);
                    $page++;
                } while ($hasNext && $page <= self::MAX_PAGES);
            }

            $records = $this->transform($records);
            $this->prepare($records);

            foreach ($records as $record) {
                $index = $summary['received']++;
                try {
                    $outcome = $this->upsert($record, $correlationId);
                    $summary[$outcome['status']]++;
                    if (!empty($outcome['errors'])) {
                        $errors[] = ['index' => $index, 'external_id' => $record['external_id'] ?? $record['odoo_parent_id'] ?? $record['product_odoo_id'] ?? $record['subcategory_odoo_id'] ?? $record['category_odoo_id'] ?? null, 'status' => $outcome['status'], 'errors' => $outcome['errors']];
                    }
                } catch (Throwable $e) {
                    $summary['failed']++;
                    $errors[] = ['index' => $index, 'external_id' => $record['external_id'] ?? $record['odoo_parent_id'] ?? $record['product_odoo_id'] ?? $record['subcategory_odoo_id'] ?? $record['category_odoo_id'] ?? null, 'status' => 'failed', 'errors' => ['record' => [$e->getMessage()]]];
                }
            }
        } catch (Throwable $e) {
            $statusCode = 502;
            $errors[] = ['index' => null, 'external_id' => null, 'status' => 'failed', 'errors' => ['odoo' => [$e->getMessage()]]];
            Log::error("Odoo {$this->entity()} sync failed", ['correlation_id' => $correlationId, 'error' => $e->getMessage()]);
        }

        if ($statusCode === 200 && $summary['failed'] > 0) {
            $statusCode = 207;
        }

        $this->writeLog($correlationId, $summary, $statusCode, $errors);

        return $summary + ['status_code' => $statusCode, 'errors' => $errors, 'correlation_id' => $correlationId];
    }

    /**
     * True when the stored row is at least as new as Odoo's updated_at.
     */
    protected function isUnchanged(?object $existing, ?Carbon $odooUpdatedAt): bool
    {
        return $existing && $odooUpdatedAt && $existing->odoo_updated_at
            && !Carbon::parse($existing->odoo_updated_at)->lt($odooUpdatedAt);
    }

    protected function toLocal(?string $value): ?Carbon
    {
        return $value ? Carbon::parse($value)->setTimezone(config('app.timezone')) : null;
    }

    private function writeLog(string $correlationId, array $summary, int $statusCode, array $errors): void
    {
        try {
            DB::table('odoo_sync_logs')->insert([
                'correlation_id' => $correlationId,
                'client_id' => null,
                'mode' => config('services.odoo.mode') === 'live' ? 'live' : 'test',
                'entity' => $this->entity(),
                'method' => 'PULL',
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
