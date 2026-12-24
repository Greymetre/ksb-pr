<?php

namespace App\Services\Odoo;

use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Pulls products from Odoo into odoo_products.
|--------------------------------------------------------------------------
| Odoo: product.product / get_fieldkonnect_product_list, ID-based: product_odoo_ids of
| the products FieldKonnect already knows, 500 per call (Odoo returns nothing without IDs).
| Each record: product_odoo_id, product_name, category_odoo_id, subcategory_odoo_id,
| subcategory_name, uom_id, uom_name, mrp, standard_price, gst_percent, active,
| is_deleted, created_at, updated_at.
| Run by `php artisan odoo:sync-products` (cron, twice a day, after the
| category and sub-category syncs) and by "Sync now" on Product Management ->
| Product List and Odoo Sync -> Product Master Odoo.
|
| - Products of every Odoo category are stored (listed on Odoo Sync -> Product
|   Master Odoo), but only those whose category AND sub-category are both synced
|   (odoo_categories / odoo_subcategories) get a FieldKonnect product
|   (product_id); the rest keep it null. A product with no sub-category goes under its
|   category's placeholder sub-category (subcategory_odoo_id = category_odoo_id,
|   see SubcategorySync), when there is one.
| - Upsert key is product_odoo_id; re-syncing never duplicates. Nothing is removed
|   (an ID-based answer is never the full list). New products come from Odoo's push
|   (POST /api/v1/fieldkonnect/products) or `php artisan odoo:sync-products --id=8432`.
| - A record whose updated_at is not newer than the stored one is skipped.
| - Odoo is the master for FieldKonnect `products`: the matching product (by
|   odoo_product_id, else by name) gets odoo_product_id, Odoo's name, category,
|   sub-category, UOM (unit_measures, created when missing) and active flag; a
|   missing one is created. Its primary product_details row gets MRP and GST.
|   Product List shows only these.
*/
class ProductSync extends OdooPullSync
{
    public const ENTITY = 'products';

    /** Synced categories' category_odoo_id */
    private array $categoryOdooIds = [];
    /** Synced sub-categories: subcategory_odoo_id => category_odoo_id */
    private array $subcategories = [];
    /** FieldKonnect ids: category_odoo_id => categories.id, subcategory_odoo_id => subcategories.id */
    private array $fkCategories = [];
    private array $fkSubcategories = [];
    private array $unitCache = [];
    private ?array $onlyIds = null;

    private const IDS_PER_REQUEST = 500;

    public function entity(): string
    {
        return self::ENTITY;
    }

    protected function source(): array
    {
        return ['product.product', 'get_fieldkonnect_product_list'];
    }

    protected function pageSize(): int
    {
        return 500;
    }

    /**
     * Odoo returns products only for the IDs asked for (ID-based pull, 24 Dec 2026):
     * every product FieldKonnect already knows (odoo_products / products.odoo_product_id),
     * or only those given to withIds(). New products arrive by Odoo's push
     * (POST /api/v1/fieldkonnect/products) or by `odoo:sync-products --id=`.
     */
    protected function requests(): array
    {
        $this->loadMasters();

        $ids = $this->onlyIds ?? DB::table('odoo_products')->whereNotNull('product_odoo_id')->pluck('product_odoo_id')
            ->merge(DB::table('products')->whereNotNull('odoo_product_id')->pluck('odoo_product_id'))
            ->map(fn ($id) => (int) $id)->filter()->unique()->sort()->values()->all();

        return array_map(fn ($chunk) => ['product_odoo_ids' => $chunk], array_chunk($ids, self::IDS_PER_REQUEST));
    }

    protected function mergeRequestIntoRecords(): bool
    {
        return false;
    }

    /** Pull only these Odoo product ids (e.g. a new product) */
    public function withIds(array $ids): self
    {
        $this->onlyIds = array_values(array_unique(array_filter(array_map([self::class, 'idFrom'], $ids))));

        return $this;
    }

    /**
     * One product PUSHED by Odoo ("Sync to FieldKonnect", POST /api/v1/fieldkonnect/products).
     * Odoo's push payload is mapped to the pull record and saved by the same upsert();
     * nothing is removed (that is only done by the full pull).
     *
     * @return array{status: string, linked: bool, errors?: array}
     */
    public function receive(array $payload, string $correlationId): array
    {
        $this->loadMasters();

        $record = [
            'product_odoo_id' => self::idFrom($payload['external_id'] ?? null),
            'product_name' => trim((string) ($payload['product_name'] ?? '')) ?: trim((string) ($payload['display_name'] ?? '')),
            'category_odoo_id' => self::idFrom($payload['category_external_id'] ?? null) ?: null,
            'subcategory_odoo_id' => self::idFrom($payload['subcategory_external_id'] ?? null) ?: null,
            'subcategory_name' => $payload['subcategory_code'] ?? null,
            'uom_name' => $payload['uom_name'] ?? $payload['uom_code'] ?? null,
            'mrp' => $payload['mrp'] ?? null,
            'standard_price' => $payload['standard_price'] ?? null,
            'gst_percent' => $payload['gst_percent'] ?? null,
            'active' => $payload['active'] ?? true,
            'is_deleted' => $payload['is_deleted'] ?? false,
            'created_at' => $payload['created_at'] ?? null,
            'updated_at' => $payload['updated_at'] ?? null,
            'push_payload' => $payload,
        ];
        $record = $this->transform([$record])[0];

        return $this->upsert($record, $correlationId) + ['linked' => $this->isSynced($record)];
    }

    /** "product.category:14" / "product.product:9707" / 14 => 14 */
    public static function idFrom($value): int
    {
        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return (int) $value;
        }

        return preg_match('/:(\d+)$/', (string) $value, $m) ? (int) $m[1] : 0;
    }

    /** Synced categories / sub-categories and their FieldKonnect ids */
    private function loadMasters(): void
    {
        $this->categoryOdooIds = DB::table('odoo_categories')
            ->whereNotNull('category_odoo_id')
            ->whereNotNull('category_id')
            ->pluck('category_odoo_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->subcategories = DB::table('odoo_subcategories')
            ->whereNotNull('subcategory_odoo_id')
            ->pluck('category_odoo_id', 'subcategory_odoo_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->fkCategories = DB::table('categories')->whereNotNull('odoo_category_id')->pluck('id', 'odoo_category_id')->all();
        $this->fkSubcategories = DB::table('subcategories')->whereNotNull('odoo_subcategory_id')->pluck('id', 'odoo_subcategory_id')->all();
    }

    /**
     * A product with no sub-category is put under its category's placeholder
     * sub-category (same Odoo id as the category), when SubcategorySync made one.
     */
    protected function transform(array $records): array
    {
        $records = array_map(function ($record) {
            $categoryOdooId = (int) ($record['category_odoo_id'] ?? 0);
            if (empty($record['subcategory_odoo_id']) && ($this->subcategories[$categoryOdooId] ?? null) === $categoryOdooId) {
                $record['subcategory_odoo_id'] = $categoryOdooId;
            }
            return $record;
        }, $records);

        // A product returned under more than one category is kept once, preferring a synced one
        $unique = [];
        foreach ($records as $record) {
            $key = (int) ($record['product_odoo_id'] ?? 0);
            if (!$key || !isset($unique[$key]) || (!$this->isSynced($unique[$key]) && $this->isSynced($record))) {
                $unique[$key ?: 'invalid_' . count($unique)] = $record;
            }
        }

        return array_values($unique);
    }

    /**
     * Nothing is deleted: Odoo now returns only the IDs asked for, so a product missing
     * from the answer is not proof it is gone. A returned product whose category /
     * sub-category is no longer synced drops off Product List.
     */
    protected function prepare(array $records): void
    {
        $unsyncedIds = array_values(array_filter(array_map(
            fn ($r) => $this->isSynced($r) ? 0 : (int) ($r['product_odoo_id'] ?? 0),
            $records
        )));

        if ($unsyncedIds) {
            DB::table('products')
                ->whereIn('odoo_product_id', $unsyncedIds)
                ->update(['odoo_product_id' => null, 'updated_at' => now()]);
        }
    }

    protected function upsert(array $record, string $correlationId): array
    {
        $odooId = (int) ($record['product_odoo_id'] ?? 0);
        $name = trim((string) ($record['product_name'] ?? ''));

        if (!$odooId || $name === '') {
            return ['status' => 'failed', 'errors' => ['record' => ['product_odoo_id and product_name are required.']]];
        }

        // Category or sub-category not synced in FieldKonnect: stored for Odoo Sync only, no FieldKonnect product
        $synced = $this->isSynced($record);
        $odooUpdatedAt = $this->toLocal($record['updated_at'] ?? null);

        $existing = DB::table('odoo_products')->where('product_odoo_id', $odooId)
            ->first(['id', 'odoo_updated_at', 'product_id'])
            ?? DB::table('odoo_products')->whereNull('product_odoo_id')->where('product_name', $name)
                ->first(['id', 'odoo_updated_at', 'product_id']);
        $linkedId = $synced ? DB::table('products')->where('odoo_product_id', $odooId)->value('id') : null;

        // Unchanged in Odoo and its FieldKonnect link is as it should be: nothing to do
        if ($existing && $this->isUnchanged($existing, $odooUpdatedAt)
            && ($synced ? $linkedId && (int) $existing->product_id === (int) $linkedId : !$existing->product_id)) {
            return ['status' => 'skipped'];
        }

        $productId = $synced ? $this->syncFieldKonnectProduct($odooId, $name, $record, $linkedId ? (int) $linkedId : null) : null;

        $row = [
            'product_odoo_id' => $odooId,
            'product_name' => $name,
            'category_odoo_id' => !empty($record['category_odoo_id']) ? (int) $record['category_odoo_id'] : null,
            'subcategory_odoo_id' => !empty($record['subcategory_odoo_id']) ? (int) $record['subcategory_odoo_id'] : null,
            'uom_id' => !empty($record['uom_id']) ? (int) $record['uom_id'] : null,
            'uom_name' => $record['uom_name'] ?? null,
            'mrp' => $record['mrp'] ?? null,
            'standard_price' => $record['standard_price'] ?? null,
            'gst_percent' => $record['gst_percent'] ?? null,
            'active' => filter_var($record['active'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'is_deleted' => filter_var($record['is_deleted'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'product_id' => $productId,
            'odoo_created_at' => $this->toLocal($record['created_at'] ?? null),
            'odoo_updated_at' => $odooUpdatedAt,
            'last_correlation_id' => $correlationId,
            'raw_payload' => json_encode($record),
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('odoo_products')->where('id', $existing->id)->update($row);
            return ['status' => 'updated'];
        }

        DB::table('odoo_products')->insert($row + ['created_at' => now()]);

        return ['status' => 'created'];
    }

    /**
     * Category is synced and the sub-category is a synced one of that category.
     */
    private function isSynced(array $record): bool
    {
        $categoryOdooId = (int) ($record['category_odoo_id'] ?? 0);
        $subcategoryOdooId = (int) ($record['subcategory_odoo_id'] ?? 0);

        return in_array($categoryOdooId, $this->categoryOdooIds, true)
            && ($this->subcategories[$subcategoryOdooId] ?? null) === $categoryOdooId;
    }

    /**
     * FieldKonnect product for this Odoo product: by odoo_product_id, else by name (not
     * deleted, not yet linked), else created. Name, category, sub-category, UOM and active
     * flag follow Odoo; the primary product_details row gets MRP (also price / selling
     * price) and GST.
     */
    private function syncFieldKonnectProduct(int $odooId, string $name, array $record, ?int $productId): int
    {
        $productId ??= DB::table('products')->whereNull('deleted_at')->whereNull('odoo_product_id')
            ->where(fn ($q) => $q->where('product_name', $name)->orWhere('display_name', $name))
            ->value('id');

        $row = [
            'odoo_product_id' => $odooId,
            'product_name' => $name,
            'display_name' => $name,
            'category_id' => $this->fkCategories[(int) $record['category_odoo_id']] ?? null,
            'subcategory_id' => $this->fkSubcategories[(int) $record['subcategory_odoo_id']] ?? null,
            'unit_id' => $this->resolveUnitId($record['uom_name'] ?? null),
            'active' => filter_var($record['active'] ?? true, FILTER_VALIDATE_BOOLEAN)
                && !filter_var($record['is_deleted'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'Y' : 'N',
            'updated_at' => now(),
        ];

        if ($productId) {
            DB::table('products')->where('id', $productId)->update($row);
        } else {
            $productId = (int) DB::table('products')->insertGetId($row + ['created_at' => now()]);
        }

        $mrp = isset($record['mrp']) ? (float) $record['mrp'] : null;
        $detail = [
            'mrp' => $mrp,
            'price' => $mrp,
            'selling_price' => $mrp,
            'gst' => isset($record['gst_percent']) ? (float) $record['gst_percent'] : null,
            'updated_at' => now(),
        ];
        $detailId = DB::table('product_details')->where('product_id', $productId)->whereNull('deleted_at')
            ->orderByDesc('isprimary')->orderBy('id')->value('id');

        if ($detailId) {
            DB::table('product_details')->where('id', $detailId)->update($detail);
        } else {
            DB::table('product_details')->insert($detail + [
                'product_id' => $productId,
                'active' => 'Y',
                'isprimary' => 1,
                'created_at' => now(),
            ]);
        }

        return (int) $productId;
    }

    /**
     * Odoo uom_name against unit_measures.unit_name / unit_code (case-insensitive); created when missing.
     */
    private function resolveUnitId(?string $uomName): ?int
    {
        $uomName = trim((string) $uomName);
        if ($uomName === '') {
            return null;
        }

        $key = mb_strtolower($uomName);
        if (!array_key_exists($key, $this->unitCache)) {
            $id = DB::table('unit_measures')->whereNull('deleted_at')
                ->where(fn ($q) => $q->whereRaw('LOWER(unit_name) = ?', [$key])->orWhereRaw('LOWER(unit_code) = ?', [$key]))
                ->value('id')
                ?? DB::table('unit_measures')->insertGetId([
                    'active' => 'Y',
                    'unit_name' => $uomName,
                    'unit_code' => $uomName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            $this->unitCache[$key] = (int) $id;
        }

        return $this->unitCache[$key];
    }
}
