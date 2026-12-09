<?php

namespace App\Http\Controllers\Concerns;

use Carbon\Carbon;
use App\Support\TaskStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Data endpoints of the Duke dashboard (Sales / Product / Employees tabs).
 *
 * Duke data model used here:
 *  - zone      = divisions (users.division_id, primary_sales.division, branchwise_targets.div_id / division_name)
 *  - secondary = orders + order_details.line_total, buyers = secondary_customers
 *  - primary   = primary_sales (net_amount, invoice_date, dealer / bp_code, emp_code / sales_person)
 *  - targets   = sales_targets, salestargetusers, branchwise_targets (amounts in lakh)
 *
 * Every column that is not guaranteed by the migrations is checked first. Whatever Duke does not
 * have is returned as 0 / an empty list, so the page shows 0 or its "No data" state instead of an error.
 */
trait DukeDashboard
{
    private bool $dukeScopeResolved = false;
    private ?array $dukeScopeIds = null;
    private ?array $dukeScopeUserRows = null;

    /** @var array<string, array{exists: bool, columns: array<string, bool>}> */
    private array $dukeSchema = [];

    /** @var array<string, array>|null per-request memo of the types found in Duke's data */
    private ?array $dukeTypesMemo = null;

    /**
     * Secondary customer types that really exist in Duke (secondary_customers.type), upper-case,
     * in Duke's menu order first (Retailer, Mechanic, Garage, Workshop), any other type after them.
     */
    private function dukeCustomerTypes(): array
    {
        return $this->dukeTypesFound()['secondary'];
    }

    /**
     * Visit (check-in) types as key => label, all taken from Duke's own data:
     *  - every active Duke customer type (customer_types, e.g. Dealer, Plumber, Contractor): key "CT<id>";
     *    visits to `customers` (entity_type customer / legacy customer_id rows) are split by customers.customertype
     *  - DISTRIBUTOR when check_in has distributor (master_distributors) visits
     *  - the secondary customer types found in secondary_customers (RETAILER, MECHANIC, ...)
     * A label already used by an earlier type gets its source appended, so no two chips read the same.
     */
    private function dukeVisitTypes(): array
    {
        $found = $this->dukeTypesFound();
        $types = [];
        if ($this->dukeHasTable('customers') && $this->dukeHasColumn('customers', 'customertype') && $found['customerTypes']) {
            foreach ($found['customerTypes'] as $ct) {
                $types['CT' . $ct['id']] = $ct['name'];
            }
        } elseif (in_array('customer', $found['entities'], true)) {
            $types['CUSTOMER'] = 'Customer';
        }
        $extra = [];
        if (in_array('distributor', $found['entities'], true)) {
            $extra['DISTRIBUTOR'] = ['Distributor', 'Master'];
        }
        foreach ($found['secondary'] as $t) {
            $extra[$t] = [ucwords(strtolower(str_replace('_', ' ', $t))), 'Secondary'];
        }
        $used = array_map('strtolower', array_values($types));
        foreach ($extra as $key => [$label, $source]) {
            if (in_array(strtolower($label), $used, true)) {
                $label .= ' (' . $source . ')';
            }
            $types[$key] = $label;
            $used[] = strtolower($label);
        }

        return $types;
    }

    /** Distinct types read from Duke's tables (cached 10 min); secondary labels are filtered, they go into SQL. */
    private function dukeTypesFound(): array
    {
        if ($this->dukeTypesMemo !== null) {
            return $this->dukeTypesMemo;
        }
        $build = function () {
            $secondary = [];
            if ($this->dukeHasTable('secondary_customers') && $this->dukeHasColumn('secondary_customers', 'type')) {
                $secondary = DB::table('secondary_customers')
                    ->when($this->dukeHasColumn('secondary_customers', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                    ->whereNotNull('type')
                    ->selectRaw('DISTINCT UPPER(TRIM(type)) as t')
                    ->pluck('t')
                    ->all();
            }
            $entities = [];
            if ($this->dukeHasTable('check_in')) {
                if ($this->dukeHasColumn('check_in', 'entity_type')) {
                    $entities = DB::table('check_in')
                        ->when($this->dukeHasColumn('check_in', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                        ->selectRaw("DISTINCT COALESCE(NULLIF(TRIM(entity_type), ''), 'customer') as t")
                        ->pluck('t')
                        ->all();
                } elseif ($this->dukeHasColumn('check_in', 'customer_id')) {
                    $entities = ['customer'];
                }
            }
            $customerTypes = [];
            if ($this->dukeHasTable('customer_types') && $this->dukeHasColumn('customer_types', 'customertype_name')) {
                $customerTypes = DB::table('customer_types')
                    ->when($this->dukeHasColumn('customer_types', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                    ->when($this->dukeHasColumn('customer_types', 'active'), fn ($q) => $q->where(fn ($w) => $w->where('active', 'Y')->orWhereNull('active')))
                    ->orderBy('id')
                    ->get(['id', 'customertype_name'])
                    ->map(fn ($r) => ['id' => (int) $r->id, 'name' => trim((string) $r->customertype_name)])
                    ->filter(fn ($r) => $r['id'] > 0 && $r['name'] !== '')
                    ->values()
                    ->all();
            }

            return ['secondary' => array_values($secondary), 'entities' => array_values($entities), 'customerTypes' => $customerTypes];
        };
        try {
            $found = Cache::remember('duke_dash:types:v2', 600, $build);
        } catch (\Throwable $e) {
            report($e);
            $found = ['secondary' => [], 'entities' => [], 'customerTypes' => []];
        }

        $order = ['RETAILER', 'MECHANIC', 'GARAGE', 'WORKSHOP'];
        $secondary = collect($found['secondary'] ?? [])
            ->map(fn ($t) => strtoupper(trim((string) $t)))
            ->filter(fn ($t) => $t !== '' && !in_array($t, ['ALL', 'OTHER', 'CUSTOMER', 'DISTRIBUTOR'], true) && preg_match('/^[A-Z0-9 _\/&.-]{1,40}$/', $t))
            ->unique()
            ->sortBy(fn ($t) => [($i = array_search($t, $order, true)) === false ? 99 : $i, $t])
            ->values()
            ->all();
        $entities = collect($found['entities'] ?? [])->map(fn ($t) => strtolower(trim((string) $t)))->unique()->values()->all();
        $customerTypes = array_values($found['customerTypes'] ?? []);

        return $this->dukeTypesMemo = compact('secondary', 'entities', 'customerTypes');
    }

    /** SQL giving a Duke `customers` row (alias cu) its visit type key: CT<customer type id>, else OTHER. */
    private function dukeCustomerTypeSql(): string
    {
        if (!$this->dukeHasColumn('customers', 'customertype')) {
            return "'CUSTOMER'";
        }
        $ids = array_map(fn ($ct) => (int) $ct['id'], $this->dukeTypesFound()['customerTypes']);
        if (!$ids) {
            return "'CUSTOMER'";
        }

        return "CASE WHEN cu.customertype IN (" . implode(',', $ids) . ") THEN CONCAT('CT', cu.customertype) ELSE 'OTHER' END";
    }

    /** SQL CASE turning sc.type into one of the Duke secondary types, else OTHER. */
    private function dukeSecondaryTypeSql(): string
    {
        $types = $this->dukeCustomerTypes();
        if (!$types) {
            return "'OTHER'";
        }

        return "CASE WHEN UPPER(TRIM(sc.type)) IN ('" . implode("','", $types) . "') THEN UPPER(TRIM(sc.type)) ELSE 'OTHER' END";
    }

    /** "RETAILER" -> "Retailers", "TWO WHEELER MECHANIC" -> "Two Wheeler Mechanics". */
    private function dukeTypePlural(string $type): string
    {
        $label = ucwords(strtolower(str_replace('_', ' ', $type)));

        return preg_match('/s$/i', $label) ? $label : $label . 's';
    }

    /* ------------------------------------------------------------------ */
    /*  Endpoints                                                          */
    /* ------------------------------------------------------------------ */

    public function dukeSecondarySalesDashboard(Request $request)
    {
        return $this->dukeCachedJson($request, 'secondary', 300, fn () => $this->dukeSecondarySalesData($request), fn () => $this->dukeEmptySecondary($request));
    }

    public function dukePrimarySalesDashboard(Request $request)
    {
        return $this->dukeCachedJson($request, 'primary', 300, fn () => $this->dukePrimarySalesData($request), fn () => $this->dukeEmptyPrimary($request));
    }

    /** Product tab on secondary orders (orders / order_details). */
    public function dukeProductDashboard(Request $request)
    {
        return $this->dukeCachedJson($request, 'product', 300, fn () => $this->dukeProductData($request, 'secondary'), fn () => $this->dukeEmptyProduct($request, 'secondary'));
    }

    /** "Primary Product" tab: same analytics on primary_sales. */
    public function dukePrimaryProductDashboard(Request $request)
    {
        return $this->dukeCachedJson($request, 'product-primary', 300, fn () => $this->dukeProductData($request, 'primary'), fn () => $this->dukeEmptyProduct($request, 'primary'));
    }

    public function dukeEmployeesDashboard(Request $request)
    {
        return $this->dukeCachedJson($request, 'employees', 120, fn () => $this->dukeEmployeesData($request), fn () => $this->dukeEmptyEmployees($request));
    }

    public function dukeEmployeeVisits(Request $request)
    {
        return $this->dukeCachedJson($request, 'employee-visits', 120, fn () => $this->dukeEmployeeVisitsData($request), fn () => $this->dukeEmptyEmployeeVisits($request));
    }

    /** Complaints tab (Duke complaint module). Params: filterType, fy, fromDate, toDate, zoneId. */
    public function dukeComplaintsDashboard(Request $request)
    {
        return $this->dukeCachedJson($request, 'complaints', 300, fn () => $this->dukeComplaintsData($request), fn () => $this->dukeEmptyComplaints($request));
    }

    /** Team tasks for the Employees tab. Params: filterType, fy, fromDate, toDate, zoneId. */
    public function dukeEmployeeTasks(Request $request)
    {
        return $this->dukeCachedJson($request, 'employee-tasks', 120, fn () => $this->dukeEmployeeTasksData($request), fn () => $this->dukeEmptyEmployeeTasks($request));
    }

    /* ------------------------------------------------------------------ */
    /*  Secondary sales                                                    */
    /* ------------------------------------------------------------------ */

    private function dukeSecondarySalesData(Request $request): array
    {
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zoneId = $this->dukeZoneId($request);
        $activeFrom = Carbon::parse($todate)->subMonths(12)->toDateString();
        $scopeIds = $this->dukeScopeUserIds();

        $secondaryMonthly = $this->dukeSecondaryMonthly($fromdate, $todate, $zoneId);
        $achievement = (float) array_sum($secondaryMonthly);
        $target = $this->dukeTargetTotal($fromdate, $todate, $zoneId);

        $hasCustomers = $this->dukeHasTable('secondary_customers');
        $hasCreatedBy = $this->dukeHasColumn('secondary_customers', 'created_by');

        $totalRegistrations = 0;
        $breakdown = collect();
        $activeBreakdown = collect();
        if ($hasCustomers) {
            $registrations = DB::table('secondary_customers as sc');
            if ($this->dukeHasColumn('secondary_customers', 'deleted_at')) {
                $registrations->whereNull('sc.deleted_at');
            }
            if ($zoneId) {
                if ($hasCreatedBy) {
                    $registrations->join('users as scu', 'scu.id', '=', 'sc.created_by')->where('scu.division_id', $zoneId);
                } else {
                    $registrations->whereRaw('1 = 0');
                }
            }
            if ($scopeIds !== null) {
                $hasCreatedBy ? $registrations->whereIn('sc.created_by', $scopeIds) : $registrations->whereRaw('1 = 0');
            }
            $totalRegistrations = (int) (clone $registrations)->count();
            $breakdown = (clone $registrations)
                ->selectRaw('UPPER(TRIM(sc.type)) as type, COUNT(*) as total')
                ->groupBy(DB::raw('UPPER(TRIM(sc.type))'))
                ->get()
                ->keyBy('type');

            $active = DB::table('secondary_customers as sc')
                ->join('orders as o', 'o.buyer_id', '=', 'sc.id')
                ->whereBetween('o.order_date', [$activeFrom, $todate])
                ->whereNull('o.deleted_at');
            if ($zoneId) {
                $active->join('users as zu', 'zu.id', '=', 'o.created_by')->where('zu.division_id', $zoneId);
            }
            if ($scopeIds !== null) {
                $active->whereIn('o.created_by', $scopeIds);
            }
            $activeBreakdown = $active
                ->selectRaw('UPPER(TRIM(sc.type)) as type, COUNT(DISTINCT sc.id) as active')
                ->groupBy(DB::raw('UPPER(TRIM(sc.type))'))
                ->pluck('active', 'type');
        }

        $customerBreakdown = $this->dukeCustomerBreakdown($breakdown, $activeBreakdown);
        $activeCustomers = (int) $customerBreakdown->sum('active');

        $topCustomers = collect();
        if ($hasCustomers) {
            $topCustomers = $this->dukeOrderDetailsBase($fromdate, $todate, $zoneId)
                ->leftJoin('secondary_customers as sc', 'sc.id', '=', 'o.buyer_id')
                ->leftJoin('states as st', 'st.id', '=', 'sc.state_id')
                ->leftJoin('cities as ct', 'ct.id', '=', 'sc.city_id')
                ->selectRaw("COALESCE(NULLIF(sc.shop_name, ''), NULLIF(sc.owner_name, ''), CONCAT('Customer #', o.buyer_id)) as label, COALESCE(NULLIF(st.state_name, ''), '-') as state, COALESCE(ct.city_name, '') as city, SUM(od.line_total) as value, COUNT(DISTINCT o.id) as orders")
                ->groupBy('o.buyer_id', 'sc.shop_name', 'sc.owner_name', 'st.state_name', 'ct.city_name')
                ->orderByDesc('value')
                ->limit(10)
                ->get();
        }

        $salesTrend = $this->dukeMonthlyBuckets($fromdate, $todate)->map(fn ($bucket) => [
            'label' => $bucket['label'],
            'value' => $secondaryMonthly[substr($bucket['from'], 0, 7)] ?? 0.0,
        ]);

        $yoyGrowth = $this->dukeYoySeries($todate, fn ($from, $to) => $this->dukeSecondaryMonthly($from, $to, $zoneId));

        $zoneSales = $this->dukeOrderDetailsBase($fromdate, $todate, $zoneId)
            ->leftJoin('users as u', 'u.id', '=', 'o.created_by')
            ->selectRaw('u.division_id as zone_id, SUM(od.line_total) as achievement')
            ->groupBy('u.division_id')
            ->get()
            ->keyBy('zone_id');

        $zoneWiseSales = $this->dukeZones($zoneId)->map(fn ($zone) => [
            'label' => $zone->division_name,
            'achievement' => (float) optional($zoneSales->get($zone->id))->achievement,
            'target' => $this->dukeTargetTotal($fromdate, $todate, (int) $zone->id),
        ])->values();

        [$prevFrom, $prevTo, $prevLabel] = $this->dukePreviousPeriod($request, $fromdate, $todate);
        $stateWiseSales = collect();
        if ($hasCustomers) {
            $secondaryStates = fn (string $f, string $t) => $this->dukeOrderDetailsBase($f, $t, $zoneId)
                ->leftJoin('secondary_customers as sc', 'sc.id', '=', 'o.buyer_id')
                ->leftJoin('states as st', 'st.id', '=', 'sc.state_id')
                ->groupBy('st.id', 'st.state_name')
                ->selectRaw('st.id, st.state_name, SUM(od.line_total) as value, COUNT(DISTINCT o.id) as orders, COUNT(DISTINCT o.buyer_id) as customers')
                ->get()
                ->keyBy(fn ($r) => (string) ($r->id ?? ''));
            $stateWiseSales = $this->dukeStateRows($secondaryStates($fromdate, $todate), $secondaryStates($prevFrom, $prevTo), $this->dukeStateUniverse('secondary'), 'secondary');
        } else {
            $stateWiseSales = $this->dukeStateRows(collect(), collect(), $this->dukeStateUniverse('secondary'), 'secondary');
        }
        $topState = $stateWiseSales->first(fn ($r) => $r['id'] !== null && $r['value'] > 0);

        return [
            'periodLabel' => $periodLabel,
            'source' => 'orders + order_details.line_total',
            'topState' => $topState ? ['id' => $topState['id'], 'label' => $topState['label'], 'code' => 'State'] : null,
            'filter' => compact('fromdate', 'todate', 'zoneId'),
            'kpis' => [
                'totalRegistrations' => $totalRegistrations,
                'activeCustomers' => $activeCustomers,
                'secondarySalesAchievement' => $achievement,
                'secondarySalesTarget' => $target,
                'overallAchievementPercent' => $target > 0 ? round(($achievement / $target) * 100, 2) : 0,
            ],
            'customerBreakdown' => $customerBreakdown,
            'charts' => [
                'topCustomers' => $topCustomers,
                'salesVsTarget' => $zoneWiseSales,
                'salesTrend' => $salesTrend,
                'yoyGrowth' => $yoyGrowth,
                'regionWiseSales' => $zoneWiseSales,
                'stateWiseSales' => $stateWiseSales,
                'stateWisePrevLabel' => $prevLabel,
            ],
        ];
    }

    private function dukeCustomerBreakdown($breakdown, $activeBreakdown)
    {
        // one card per secondary customer type that exists in Duke
        $labels = collect($this->dukeCustomerTypes())->mapWithKeys(fn ($t) => [$t => $this->dukeTypePlural($t)]);

        return $labels->map(function ($label, $key) use ($breakdown, $activeBreakdown) {
            $total = (int) optional($breakdown->get($key))->total;
            $active = (int) ($activeBreakdown[$key] ?? 0);
            return [
                'type' => $label,
                'total' => $total,
                'active' => $active,
                'inactive' => max($total - $active, 0),
                'activePercent' => $total > 0 ? round(($active / $total) * 100) : 0,
            ];
        })->values();
    }

    /**
     * All-states rows (current vs previous period). Every known state stays as a zero bar;
     * "Unmapped" only appears when it has a sale.
     */
    private function dukeStateRows($cur, $prev, $universe, string $source)
    {
        return $cur->keys()->merge($prev->keys())->merge($universe->keys())->map(fn ($k) => (string) $k)->unique()
            ->map(function ($key) use ($cur, $prev, $universe, $source) {
                $c = $cur->get($key);
                $p = $prev->get($key);
                if ($source === 'primary') {
                    $name = (string) (optional($c ?? $p)->state ?? $universe->get($key, ''));
                    $id = $name !== '' ? $name : null;
                } else {
                    $name = optional($c ?? $p)->state_name ?? $universe->get($key);
                    $id = $key !== '' ? (string) $key : null;
                }
                $row = [
                    'id' => $id,
                    'label' => $id !== null ? $this->dukeStateLabel($name) : 'Unmapped',
                    'value' => (float) optional($c)->value,
                    'prev' => (float) optional($p)->value,
                    'orders' => (int) optional($c)->orders,
                ];
                if ($source === 'primary') {
                    $row['distributors'] = (int) optional($c)->distributors;
                } else {
                    $row['customers'] = (int) optional($c)->customers;
                }
                return $row;
            })
            ->filter(fn ($r) => $r['id'] !== null || $r['value'] > 0 || $r['prev'] > 0)
            ->sortByDesc(fn ($r) => [$r['value'], $r['prev']])
            ->values();
    }

    /** Every primary_sales state name, cached for an hour. */
    private function dukePrimaryStateNames(): array
    {
        if (!$this->dukeHasColumn('primary_sales', 'state')) {
            return [];
        }

        return Cache::remember('duke_dash:primary_states', 3600, fn () => DB::table('primary_sales')
            ->whereNotNull('state')->whereRaw("TRIM(state) <> ''")
            ->selectRaw('DISTINCT TRIM(state) as state')
            ->orderBy('state')
            ->pluck('state')
            ->all());
    }

    /**
     * Every state for the all-states charts: [key => name].
     * secondary: key = states.id; primary: key = lower-cased primary_sales.state.
     */
    private function dukeStateUniverse(string $source)
    {
        if ($source === 'primary') {
            return collect($this->dukePrimaryStateNames())->mapWithKeys(fn ($n) => [mb_strtolower($n) => $n]);
        }
        if (!$this->dukeHasTable('states')) {
            return collect();
        }

        return DB::table('states')
            ->when($this->dukeHasColumn('states', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
            ->when($this->dukeHasColumn('states', 'active'), fn ($q) => $q->where('active', 'Y'))
            ->when($this->dukeHasColumn('states', 'country_id'), fn ($q) => $q->where(fn ($c) => $c->where('country_id', 1)->orWhereNull('country_id')))
            ->pluck('state_name', 'id')
            ->mapWithKeys(fn ($name, $id) => [(string) $id => $name]);
    }

    /** "MAHARASHTRA" / "Gujarat" -> "Maharashtra" / "Gujarat". */
    private function dukeStateLabel(?string $name): string
    {
        $label = mb_convert_case(mb_strtolower(trim((string) $name)), MB_CASE_TITLE, 'UTF-8');

        return preg_replace_callback('/(?<=\s)(And|Of|The)(?=\s)/u', fn ($m) => strtolower($m[1]), $label);
    }

    private function dukeSecondaryStateBase(string $fromdate, string $todate, ?int $zoneId = null)
    {
        return $this->dukeOrderDetailsBase($fromdate, $todate, $zoneId)
            ->join('secondary_customers as sc', 'sc.id', '=', 'o.buyer_id')
            ->join('states as st', 'st.id', '=', 'sc.state_id');
    }

    /** State picker for the state-wise secondary trend. */
    public function dukeSecondaryStateSearch(Request $request)
    {
        return $this->dukeSafeJson(function () use ($request) {
            $term = trim((string) $request->input('q', ''));
            $all = $request->boolean('all');
            if ((!$all && mb_strlen($term) < 2) || !$this->dukeHasTable('secondary_customers')) {
                return ['results' => []];
            }
            [$fromdate, $todate] = $this->dukePeriod($request);
            $zoneId = $this->dukeZoneId($request);
            $like = $this->dukeLike($term);

            $states = DB::table('states')
                ->when($this->dukeHasColumn('states', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->when(!$all, fn ($q) => $q->where('state_name', 'like', $like)
                    ->orderByRaw('CASE WHEN state_name LIKE ? THEN 0 ELSE 1 END', [$term . '%'])
                    ->limit(10))
                ->orderBy('state_name')
                ->get(['id', 'state_name']);
            if ($states->isEmpty()) {
                return ['results' => []];
            }

            $sales = $this->dukeSecondaryStateBase($fromdate, $todate, $zoneId)
                ->whereIn('st.id', $states->pluck('id')->all())
                ->groupBy('st.id')
                ->selectRaw('st.id, SUM(od.line_total) as value, COUNT(DISTINCT o.buyer_id) as customers')
                ->get()
                ->keyBy('id');

            return ['results' => $states->map(function ($st) use ($sales) {
                $row = $sales->get($st->id);
                $value = (float) optional($row)->value;
                return [
                    'id' => (string) $st->id,
                    'label' => $this->dukeStateLabel($st->state_name),
                    'code' => 'State',
                    'segment' => $value > 0
                        ? 'Rs. ' . number_format($value, 0) . ' · ' . (int) $row->customers . ' buying customers'
                        : 'No secondary sale in this period',
                    'value' => $value,
                ];
            })->sortByDesc('value')->values()];
        }, ['results' => []]);
    }

    /** Secondary sale trend of one state (buyer's state): day-wise up to 62 days, else month-wise. */
    public function dukeSecondaryStateTrend(Request $request)
    {
        $stateId = (int) $request->input('state_id');
        $stateName = $stateId ? DB::table('states')->where('id', $stateId)->value('state_name') : null;
        abort_if($stateName === null, 404, 'State not found');

        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zoneId = $this->dukeZoneId($request);
        $item = ['id' => (string) $stateId, 'label' => $this->dukeStateLabel($stateName), 'code' => 'Secondary sales (buyer state)'];

        return $this->dukeSafeJson(function () use ($stateId, $fromdate, $todate, $periodLabel, $zoneId, $item) {
            [$daily, $format] = $this->dukeGranularity($fromdate, $todate);
            $base = fn () => $this->dukeSecondaryStateBase($fromdate, $todate, $zoneId)->where('sc.state_id', $stateId);
            $rows = $base()
                ->selectRaw("DATE_FORMAT(o.order_date, '{$format}') as bucket, SUM(od.line_total) as value, SUM(od.quantity) as qty, COUNT(DISTINCT o.id) as orders, COUNT(DISTINCT o.buyer_id) as customers")
                ->groupBy('bucket')
                ->get()
                ->keyBy('bucket');
            $info = $base()->selectRaw('COUNT(DISTINCT o.buyer_id) as customers, COUNT(DISTINCT o.id) as orders')->first();
            $allSecondary = (float) $this->dukeOrderDetailsBase($fromdate, $todate, $zoneId)->sum('od.line_total');

            $points = $this->dukeTrendPoints($fromdate, $todate, $daily, function ($r) {
                return ['value' => (float) ($r->value ?? 0), 'qty' => (float) ($r->qty ?? 0), 'orders' => (int) ($r->orders ?? 0), 'customers' => (int) ($r->customers ?? 0)];
            }, $rows);
            $total = (float) $points->sum('value');

            return [
                'periodLabel' => $periodLabel,
                'granularity' => $daily ? 'day' : 'month',
                'item' => $item,
                'points' => $points->values(),
                'summary' => array_merge($this->dukeTrendSummary($points), [
                    'share' => $allSecondary > 0 ? round($total / $allSecondary * 100, 2) : 0,
                    'qty' => (float) $points->sum('qty'),
                    'orders' => (int) ($info->orders ?? 0),
                    'customers' => (int) ($info->customers ?? 0),
                ]),
            ];
        }, fn () => $this->dukeEmptyTrend($request, $item, ['share' => 0, 'qty' => 0, 'orders' => 0, 'customers' => 0]));
    }

    /* ------------------------------------------------------------------ */
    /*  Products                                                           */
    /* ------------------------------------------------------------------ */

    private function dukeProductSource(Request $request): string
    {
        return $request->input('source') === 'primary' ? 'primary' : 'secondary';
    }

    private function dukeHasNpd(): bool
    {
        return $this->dukeHasColumn('products', 'npd_excluded')
            && $this->dukeHasColumn('products', 'launch_date')
            && method_exists(\App\Models\Product::class, 'npdCutoff');
    }

    /** SQL expression for a product column (alias p) that may not exist in Duke: the column, or ''. */
    private function dukeProductColumn(string $column, string $alias = 'p'): string
    {
        return $this->dukeHasColumn('products', $column) ? "NULLIF({$alias}.{$column}, '')" : 'NULL';
    }

    /**
     * One row per sold line, same columns for both sources:
     *   pid, name, code, segment, ptype, value, qty, sale_date, doc, buyer, state, npd, launch_date
     * secondary: order_details x orders x products (value = line_total), state = buyer's states.id
     * primary:   primary_sales lines, product = primary_sales.product_id, else products.product_code / sap_code
     *            = item code; lines without a product still count (pid "sap:<item code>").
     */
    private function dukeProductLines(string $source, string $fromdate, string $todate, ?int $zoneId)
    {
        $hasNpd = $this->dukeHasNpd();
        $npdSql = $hasNpd ? 'CASE WHEN p.npd_excluded = 0 AND p.launch_date IS NOT NULL AND p.launch_date >= ? THEN 1 ELSE 0 END' : '0';
        $npdBindings = $hasNpd ? [\App\Models\Product::npdCutoff()->toDateTimeString()] : [];
        $launchSql = $hasNpd ? 'p.launch_date' : 'NULL';
        $codeParts = $this->dukeProductColumn('product_code') . ', ' . $this->dukeProductColumn('sap_code');
        $codeSql = "COALESCE({$codeParts}, '')";
        $groupSql = $this->dukeProductColumn('new_group');

        if ($source !== 'primary') {
            $lines = $this->dukeOrderDetailsBase($fromdate, $todate, $zoneId)
                ->join('products as p', 'p.id', '=', 'od.product_id')
                ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
                ->leftJoin('secondary_customers as sc_st', 'sc_st.id', '=', 'o.buyer_id')
                ->selectRaw("od.product_id as pid,
                    COALESCE(NULLIF(p.product_name, ''), CONCAT('Product #', od.product_id)) as name,
                    {$codeSql} as code,
                    COALESCE(NULLIF(c.category_name, ''), {$groupSql}, '') as segment, '' as ptype,
                    od.line_total as value, od.quantity as qty, o.order_date as sale_date,
                    o.id as doc, o.buyer_id as buyer, sc_st.state_id as state, {$npdSql} as npd, {$launchSql} as launch_date", $npdBindings);

            return DB::query()->fromSub($lines, 'x');
        }

        $byCode = fn (string $column) => DB::table('products')
            ->selectRaw("TRIM({$column}) as k, MIN(id) as id")
            ->whereNull('deleted_at')->whereNotNull($column)->where($column, '<>', '')
            ->groupByRaw("TRIM({$column})");

        $ps = DB::query()->fromSub(
            $this->dukePrimarySalesBase($fromdate, $todate, $this->dukeZoneName($zoneId))->select('primary_sales.*'),
            'ps'
        )->leftJoin('products as pp', 'pp.id', '=', 'ps.product_id');
        $pidParts = ['pp.id'];
        if ($this->dukeHasColumn('products', 'product_code')) {
            $ps->leftJoinSub($byCode('product_code'), 'pm', 'pm.k', '=', 'ps.item_code');
            $pidParts[] = 'pm.id';
        }
        if ($this->dukeHasColumn('products', 'sap_code')) {
            $ps->leftJoinSub($byCode('sap_code'), 'pm2', 'pm2.k', '=', 'ps.item_code');
            $pidParts[] = 'pm2.id';
        }
        $pidSql = count($pidParts) > 1 ? 'COALESCE(' . implode(', ', $pidParts) . ')' : $pidParts[0];

        $lines = $ps->leftJoin('products as p', 'p.id', '=', DB::raw($pidSql))
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->selectRaw("COALESCE(CAST(p.id AS CHAR), CONCAT('sap:', COALESCE(ps.item_code, ''))) as pid,
                COALESCE(NULLIF(p.product_name, ''), NULLIF(ps.item_description, ''), ps.item_code) as name,
                COALESCE({$codeParts}, ps.item_code, '') as code,
                COALESCE(NULLIF(ps.material_group_1, ''), NULLIF(c.category_name, ''), {$groupSql}, '') as segment,
                COALESCE(NULLIF(ps.material_group_desc, ''), '') as ptype,
                ps.net_amount as value, ps.quantity as qty, ps.invoice_date as sale_date,
                ps.invoiceno as doc, ps.dealer_code as buyer, TRIM(ps.state) as state, {$npdSql} as npd, {$launchSql} as launch_date", $npdBindings);

        return DB::query()->fromSub($lines, 'x');
    }

    private function dukeProductData(Request $request, string $source = 'secondary'): array
    {
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zoneId = $this->dukeZoneId($request);
        $base = fn () => $this->dukeProductLines($source, $fromdate, $todate, $zoneId);
        $hasNpd = $this->dukeHasNpd();

        $ranking = fn () => $base()
            ->selectRaw('pid, MAX(name) as label, MAX(code) as code, MAX(segment) as segment, SUM(value) as value, SUM(qty) as qty, MAX(npd) as is_npd, MAX(launch_date) as launch_date')
            ->groupBy('pid');

        $npdSummary = ['sales' => 0, 'qty' => 0, 'skusSold' => 0, 'catalog' => 0];
        $topNpdByValue = $topNpdByQty = $bottomNpdByValue = $bottomNpdByQty = collect();
        if ($hasNpd) {
            $npdRanking = fn () => $ranking()->where('npd', 1);
            $topNpdByValue = $npdRanking()->orderByDesc('value')->limit(10)->get();
            $topNpdByQty = $npdRanking()->orderByDesc('qty')->orderByDesc('value')->limit(10)->get();
            $bottomNpdByValue = $npdRanking()->havingRaw('SUM(value) > 0')->orderBy('value')->orderBy('qty')->limit(10)->get();
            $bottomNpdByQty = $npdRanking()->havingRaw('SUM(qty) > 0')->orderBy('qty')->orderBy('value')->limit(10)->get();
            $npdTotals = $base()->where('npd', 1)->selectRaw('SUM(value) as amount, SUM(qty) as qty, COUNT(DISTINCT pid) as skus')->first();
            $npdSummary = [
                'sales' => (float) ($npdTotals->amount ?? 0),
                'qty' => (float) ($npdTotals->qty ?? 0),
                'skusSold' => (int) ($npdTotals->skus ?? 0),
                'catalog' => (int) \App\Models\Product::npd()->where('active', 'Y')->whereNull('deleted_at')->count(),
            ];
        }

        $topProducts = $ranking()->orderByDesc('value')->limit(23)->get();
        $topProductsByQty = $ranking()->orderByDesc('qty')->orderByDesc('value')->limit(23)->get();
        $slowMoving = $ranking()->havingRaw('SUM(value) > 0')->orderBy('value')->limit(10)->get();

        $segmentWise = $base()
            ->selectRaw("COALESCE(NULLIF(segment, ''), 'Unassigned') as label, SUM(value) as value, SUM(qty) as qty, COUNT(DISTINCT pid) as skus")
            ->groupBy('label')
            ->orderByDesc('value')
            ->get();

        $typeWise = $source === 'primary'
            ? $base()
                ->selectRaw("COALESCE(NULLIF(ptype, ''), 'Unassigned') as label, SUM(value) as value, SUM(qty) as qty, COUNT(DISTINCT pid) as skus")
                ->groupBy('label')
                ->orderByDesc('value')
                ->get()
            : collect();

        $productTotals = $base()->selectRaw('SUM(value) as amount, SUM(qty) as qty, COUNT(DISTINCT pid) as skus')->first();

        $topSkuProducts = $topProducts->take(10);
        $buckets = $this->dukeMonthlyBuckets($fromdate, $todate);
        $skuMonthly = [];
        if ($topSkuProducts->isNotEmpty()) {
            $base()->whereIn('pid', $topSkuProducts->pluck('pid')->all())
                ->selectRaw("pid, DATE_FORMAT(sale_date, '%Y-%m') as ym, SUM(value) as total")
                ->groupBy('pid', 'ym')
                ->get()
                ->each(function ($row) use (&$skuMonthly) {
                    $skuMonthly[(string) $row->pid][$row->ym] = (float) $row->total;
                });
        }
        $topSkuTrend = $topSkuProducts->map(fn ($product) => [
            'label' => $product->label,
            'code' => (string) ($product->code ?? ''),
            'value' => (float) $product->value,
            'qty' => (float) $product->qty,
            'data' => $buckets->map(fn ($bucket) => [
                'label' => $bucket['label'],
                'value' => $skuMonthly[(string) $product->pid][substr($bucket['from'], 0, 7)] ?? 0.0,
            ])->values(),
        ])->values();

        return $this->dukeProductPayload($periodLabel, $source, compact('fromdate', 'todate', 'zoneId'), [
            'productSales' => (float) ($productTotals->amount ?? 0),
            'totalQuantity' => (float) ($productTotals->qty ?? 0),
            'productsSold' => (int) ($productTotals->skus ?? 0),
            'catalogProducts' => $this->dukeCatalogCount(),
            'segments' => $segmentWise->count(),
            'topSegment' => optional($segmentWise->first())->label,
            'npdSales' => $npdSummary['sales'],
            'npdQuantity' => $npdSummary['qty'],
            'npdSkusSold' => $npdSummary['skusSold'],
            'npdCatalog' => $npdSummary['catalog'],
        ], [
            'topProducts' => $topProducts,
            'topProductsByQty' => $topProductsByQty,
            'topNpdByValue' => $topNpdByValue,
            'topNpdByQty' => $topNpdByQty,
            'bottomNpdByValue' => $bottomNpdByValue,
            'bottomNpdByQty' => $bottomNpdByQty,
            'slowMovingProducts' => $slowMoving,
            'segmentWiseSales' => $segmentWise,
            'typeWiseSales' => $typeWise,
            'topSkuTrend' => $topSkuTrend,
            'topSkuLabels' => $topProducts->take(10)->pluck('label')->values(),
        ]);
    }

    private function dukeProductPayload(string $periodLabel, string $source, array $filter, array $kpis, array $charts): array
    {
        return [
            'periodLabel' => $periodLabel,
            'mode' => $source,
            'source' => $source === 'primary' ? 'primary_sales.net_amount (+ products)' : 'orders + order_details.line_total + products',
            'filter' => $filter,
            'kpis' => $kpis,
            'charts' => $charts,
        ];
    }

    private function dukeCatalogCount(): int
    {
        if (!$this->dukeHasTable('products')) {
            return 0;
        }
        $query = DB::table('products')->whereNull('deleted_at');
        if ($this->dukeHasColumn('products', 'active')) {
            $count = (int) (clone $query)->where('active', 'Y')->count();
            if ($count > 0) {
                return $count;
            }
        }

        return (int) $query->count();
    }

    /**
     * Product search for the "Top products" tile and the trend picker: any product by name / code / part no,
     * with its figures for the period. source=primary also finds primary_sales items without a product.
     */
    public function dukeProductSearch(Request $request)
    {
        return $this->dukeSafeJson(fn () => $this->dukeProductSearchData($request), ['results' => []]);
    }

    private function dukeProductSearchData(Request $request): array
    {
        $term = trim((string) $request->input('q', ''));
        $source = $this->dukeProductSource($request);
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zoneId = $this->dukeZoneId($request);

        if (mb_strlen($term) < 2) {
            if (!$request->boolean('all')) {
                return ['results' => []];
            }
            $top = $this->dukeProductLines($source, $fromdate, $todate, $zoneId)
                ->groupBy('pid')
                ->selectRaw('pid, MAX(name) as name, MAX(code) as code, MAX(segment) as segment, SUM(value) as value, SUM(qty) as qty')
                ->orderByDesc('value')
                ->limit(max(1, min((int) $request->input('limit', 50), 300)))
                ->get();

            return ['periodLabel' => $periodLabel, 'results' => $top->map(fn ($r) => [
                'id' => (string) $r->pid,
                'label' => (string) $r->name,
                'code' => (string) $r->code,
                'segment' => trim(implode(' · ', array_filter([(string) $r->segment, 'Rs. ' . number_format((float) $r->value, 0)]))),
                'seg' => (string) $r->segment,
                'value' => (float) $r->value,
                'qty' => (float) $r->qty,
            ])->values()];
        }

        $like = $this->dukeLike($term);
        $searchable = array_values(array_filter(['product_name', 'product_code', 'part_no', 'sap_code', 'display_name', 'model_no'],
            fn ($c) => $this->dukeHasColumn('products', $c)));
        $hasNpd = $this->dukeHasNpd();
        $hasCode = $this->dukeHasColumn('products', 'product_code');

        $products = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->whereNull('p.deleted_at')
            ->where(function ($q) use ($searchable, $like) {
                foreach ($searchable as $column) {
                    $q->orWhere('p.' . $column, 'like', $like);
                }
            })
            ->select(['p.id', 'p.product_name'])
            ->addSelect(DB::raw(($hasCode ? 'p.product_code' : "''") . ' as product_code'))
            ->addSelect(DB::raw("COALESCE(NULLIF(c.category_name, ''), " . $this->dukeProductColumn('new_group') . ", '') as segment"))
            ->when($this->dukeHasColumn('products', 'part_no'), fn ($q) => $q->addSelect('p.part_no'))
            ->when($this->dukeHasColumn('products', 'sap_code'), fn ($q) => $q->addSelect('p.sap_code'))
            ->when($hasNpd, fn ($q) => $q->addSelect(['p.launch_date', 'p.npd_excluded']))
            ->when($hasCode,
                fn ($q) => $q->orderByRaw('CASE WHEN p.product_code = ? THEN 0 WHEN p.product_name LIKE ? THEN 1 ELSE 2 END', [$term, $term . '%']),
                fn ($q) => $q->orderByRaw('CASE WHEN p.product_name LIKE ? THEN 0 ELSE 1 END', [$term . '%']))
            ->orderBy('p.product_name')
            ->limit(10)
            ->get();

        $npdCutoff = $hasNpd ? \App\Models\Product::npdCutoff()->toDateTimeString() : null;
        $items = $products->map(fn ($p) => [
            'pid' => (string) $p->id,
            'label' => $p->product_name ?: ('Product #' . $p->id),
            'code' => (string) ($p->product_code ?? ''),
            'partNo' => (string) ($p->part_no ?? ''),
            'sapCode' => (string) ($p->sap_code ?? ''),
            'segment' => (string) $p->segment,
            'is_npd' => $hasNpd && !$p->npd_excluded && $p->launch_date && $p->launch_date >= $npdCutoff ? 1 : 0,
        ]);

        // Primary: items in primary_sales that have no product in the master
        if ($source === 'primary' && $items->count() < 10 && $this->dukeHasTable('primary_sales')) {
            $primaryOnly = $this->dukePrimarySource()
                ->where(fn ($q) => $q->where('item_code', 'like', $like)->orWhere('item_description', 'like', $like))
                ->whereNull('product_id')
                ->whereNotNull('item_code')->where('item_code', '<>', '')
                ->groupBy('item_code')
                ->selectRaw("item_code, MAX(item_description) as name, COALESCE(MAX(NULLIF(material_group_1, '')), MAX(material_group_desc)) as segment")
                ->orderBy('item_code')
                ->limit(10 - $items->count())
                ->get();
            foreach ($primaryOnly as $row) {
                $items->push(['pid' => 'sap:' . $row->item_code, 'label' => $row->name ?: $row->item_code, 'code' => (string) $row->item_code,
                    'partNo' => '', 'sapCode' => '', 'segment' => (string) ($row->segment ?? ''), 'is_npd' => 0]);
            }
        }

        if ($items->isEmpty() || $request->boolean('lite')) {
            return ['periodLabel' => $periodLabel, 'results' => $items->map(fn ($i) => [
                'id' => $i['pid'], 'label' => $i['label'], 'code' => $i['code'], 'segment' => $i['segment'],
            ])->values()];
        }

        $ids = $items->pluck('pid')->all();
        $base = fn () => $this->dukeProductLines($source, $fromdate, $todate, $zoneId);

        $stats = $base()->whereIn('pid', $ids)
            ->groupBy('pid')
            ->selectRaw('pid, SUM(value) as value, SUM(qty) as qty, COUNT(DISTINCT doc) as orders, COUNT(DISTINCT buyer) as customers, MAX(sale_date) as last_order')
            ->get()->keyBy(fn ($r) => (string) $r->pid);

        $ranking = $base()->groupBy('pid')->selectRaw('pid, SUM(value) as value')->orderByDesc('value')->pluck('value', 'pid');
        $rankOf = array_flip(array_map('strval', $ranking->keys()->all()));
        $totalSales = (float) $ranking->sum();

        $monthly = $base()->whereIn('pid', $ids)
            ->groupBy('pid', 'ym')
            ->selectRaw("pid, DATE_FORMAT(sale_date, '%Y-%m') as ym, SUM(value) as value, SUM(qty) as qty")
            ->get()->groupBy(fn ($r) => (string) $r->pid);
        $buckets = $this->dukeMonthlyBuckets($fromdate, $todate);

        // Secondary view also shows the primary sale of the same product
        $primary = collect();
        if ($source !== 'primary' && $this->dukeHasTable('primary_sales')) {
            $primary = $this->dukeProductLines('primary', $fromdate, $todate, $zoneId)
                ->whereIn('pid', $ids)
                ->groupBy('pid')
                ->selectRaw('pid, SUM(value) as value, SUM(qty) as qty, COUNT(DISTINCT doc) as invoices')
                ->get()->keyBy(fn ($r) => (string) $r->pid);
        }

        $results = $items->map(function ($i) use ($stats, $rankOf, $totalSales, $monthly, $buckets, $primary, $source) {
            $st = $stats[$i['pid']] ?? null;
            $value = (float) ($st->value ?? 0);
            $qty = (float) ($st->qty ?? 0);
            $byMonth = collect($monthly[$i['pid']] ?? [])->keyBy('ym');
            $prim = null;
            if ($source !== 'primary') {
                $row = $primary[$i['pid']] ?? null;
                $prim = ['value' => (float) ($row->value ?? 0), 'qty' => (float) ($row->qty ?? 0), 'invoices' => (int) ($row->invoices ?? 0)];
            }

            return [
                'id' => $i['pid'],
                'label' => $i['label'],
                'code' => $i['code'],
                'partNo' => $i['partNo'],
                'segment' => $i['segment'],
                'is_npd' => $i['is_npd'],
                'value' => $value,
                'qty' => $qty,
                'orders' => (int) ($st->orders ?? 0),
                'customers' => (int) ($st->customers ?? 0),
                'avgRate' => $qty > 0 ? round($value / $qty, 2) : 0,
                'lastOrder' => $st && $st->last_order ? Carbon::parse($st->last_order)->format('d M Y') : null,
                'rank' => isset($rankOf[$i['pid']]) ? $rankOf[$i['pid']] + 1 : null,
                'rankOf' => count($rankOf),
                'share' => $totalSales > 0 ? round($value / $totalSales * 100, 2) : 0,
                'trend' => $buckets->map(fn ($b) => [
                    'label' => $b['label'],
                    'value' => (float) ($byMonth[substr($b['from'], 0, 7)]->value ?? 0),
                    'qty' => (float) ($byMonth[substr($b['from'], 0, 7)]->qty ?? 0),
                ])->values(),
                'primary' => $prim,
            ];
        })->values();

        return ['periodLabel' => $periodLabel, 'mode' => $source, 'results' => $results];
    }

    /** Product of a trend request: a products.id, or "sap:<item code>" for primary items without a product (primary only). */
    private function dukeTrendProduct(string $source, string $pid): array
    {
        if (str_starts_with($pid, 'sap:')) {
            abort_if($source !== 'primary', 404, 'Product not found');
            $code = substr($pid, 4);
            $row = $this->dukePrimarySource()->where('item_code', $code)->first(['item_code', 'item_description']);
            abort_if(!$row, 404, 'Product not found');

            return ['id' => $pid, 'label' => $row->item_description ?: $code, 'code' => $code];
        }
        $row = DB::table('products')->where('id', (int) $pid)->first();
        abort_if(!$row, 404, 'Product not found');

        return ['id' => (string) $row->id, 'label' => $row->product_name, 'code' => (string) ($row->product_code ?? $row->sap_code ?? '')];
    }

    /** One product's sale in every state, current vs previous comparable period. */
    public function dukeProductStates(Request $request)
    {
        $source = $this->dukeProductSource($request);
        $product = $this->dukeTrendProduct($source, trim((string) $request->input('product_id')));
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        [$prevFrom, $prevTo, $prevLabel] = $this->dukePreviousPeriod($request, $fromdate, $todate);
        $zoneId = $this->dukeZoneId($request);
        $payload = ['periodLabel' => $periodLabel, 'prevLabel' => $prevLabel, 'mode' => $source, 'product' => $product];

        return $this->dukeSafeJson(function () use ($source, $product, $fromdate, $todate, $prevFrom, $prevTo, $zoneId, $payload) {
            $pid = $product['id'];
            $byState = fn (string $f, string $t) => $this->dukeProductLines($source, $f, $t, $zoneId)
                ->where('pid', $pid)
                ->groupBy(DB::raw("COALESCE(NULLIF(TRIM(state), ''), '')"))
                ->selectRaw("COALESCE(NULLIF(TRIM(state), ''), '') as state, SUM(value) as value, SUM(qty) as qty, COUNT(DISTINCT doc) as orders, COUNT(DISTINCT buyer) as buyers")
                ->get()
                ->keyBy(fn ($r) => mb_strtolower((string) $r->state));
            $cur = $byState($fromdate, $todate);
            $prev = $byState($prevFrom, $prevTo);

            $names = $source === 'primary' ? collect() : DB::table('states')
                ->whereIn('id', $cur->keys()->merge($prev->keys())->filter(fn ($k) => $k !== '')->map(fn ($k) => (int) $k)->unique()->values()->all())
                ->pluck('state_name', 'id');

            $universe = $this->dukeStateUniverse($source);
            $states = $cur->keys()->merge($prev->keys())->merge($universe->keys())->map(fn ($k) => (string) $k)->unique()
                ->map(function ($key) use ($cur, $prev, $names, $source, $universe) {
                    $c = $cur->get($key);
                    $p = $prev->get($key);
                    $raw = (string) (optional($c ?? $p)->state ?? ($source === 'primary' ? $universe->get($key, '') : $key));
                    $name = $source === 'primary' ? $raw : (string) ($names[(int) $raw] ?? $universe->get($raw, ''));
                    return [
                        'id' => $raw !== '' && $name !== '' ? $raw : null,
                        'label' => $raw !== '' && $name !== '' ? $this->dukeStateLabel($name) : 'Unmapped',
                        'value' => (float) optional($c)->value,
                        'prev' => (float) optional($p)->value,
                        'qty' => (float) optional($c)->qty,
                        'orders' => (int) optional($c)->orders,
                        'buyers' => (int) optional($c)->buyers,
                    ];
                })
                ->filter(fn ($r) => $r['id'] !== null || $r['value'] > 0 || $r['prev'] > 0)
                ->sortByDesc(fn ($r) => [$r['value'], $r['prev']])
                ->values();

            return $payload + ['states' => $states];
        }, $payload + ['states' => []]);
    }

    public function dukeProductTrend(Request $request)
    {
        $source = $this->dukeProductSource($request);
        $product = $this->dukeTrendProduct($source, trim((string) $request->input('product_id')));
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zoneId = $this->dukeZoneId($request);

        return $this->dukeSafeJson(function () use ($source, $product, $fromdate, $todate, $periodLabel, $zoneId) {
            [$daily, $format] = $this->dukeGranularity($fromdate, $todate);
            $rows = $this->dukeProductLines($source, $fromdate, $todate, $zoneId)
                ->where('pid', $product['id'])
                ->groupBy('bucket')
                ->selectRaw("DATE_FORMAT(sale_date, '{$format}') as bucket, SUM(value) as value, SUM(qty) as qty, COUNT(DISTINCT doc) as orders")
                ->get()->keyBy('bucket');
            $points = $this->dukeTrendPoints($fromdate, $todate, $daily, fn ($r) => [
                'value' => (float) ($r->value ?? 0), 'qty' => (float) ($r->qty ?? 0), 'orders' => (int) ($r->orders ?? 0),
            ], $rows);

            return [
                'periodLabel' => $periodLabel,
                'mode' => $source,
                'granularity' => $daily ? 'day' : 'month',
                'product' => $product,
                'points' => $points->values(),
                'summary' => array_merge($this->dukeTrendSummary($points), [
                    'qty' => (float) $points->sum('qty'),
                    'orders' => (int) $points->sum('orders'),
                    'activeBuckets' => $points->where('value', '>', 0)->count(),
                ]),
            ];
        }, function () use ($request, $product, $source) {
            $empty = $this->dukeEmptyTrend($request, $product, ['qty' => 0, 'orders' => 0, 'activeBuckets' => 0]);
            $empty['product'] = $product;
            $empty['mode'] = $source;
            unset($empty['item']);
            return $empty;
        });
    }

    /** Segment / type picker (Primary Product): primary_sales group (segment) and item group (type). */
    public function dukeSegmentSearch(Request $request)
    {
        return $this->dukeSafeJson(function () use ($request) {
            $term = trim((string) $request->input('q', ''));
            $all = $request->boolean('all') && $term === '';
            if ((!$all && mb_strlen($term) < 1) || !$this->dukeHasTable('primary_sales')) {
                return ['results' => []];
            }
            $like = $this->dukeLike($term);
            $find = fn (string $column) => $this->dukeApplyPrimaryScope($this->dukePrimarySource())
                ->whereNotNull($column)->where($column, '<>', '')
                ->when(!$all, fn ($q) => $q->where($column, 'like', $like))
                ->groupBy($column)
                ->selectRaw("{$column} as label, SUM(net_amount) as value")
                ->orderByDesc('value')
                ->limit($all ? 25 : 8)
                ->get();

            $results = $find('material_group_1')->map(fn ($r) => ['id' => 'segment:' . $r->label, 'label' => (string) $r->label, 'code' => 'Segment', 'segment' => 'Product group'])
                ->concat($find('material_group_desc')->map(fn ($r) => ['id' => 'type:' . $r->label, 'label' => (string) $r->label, 'code' => 'Type', 'segment' => 'Item group']))
                ->values();

            return ['results' => $results];
        }, ['results' => []]);
    }

    /** Primary sale trend of one segment ("segment:<group>") or type ("type:<item group>"). */
    public function dukeSegmentTrend(Request $request)
    {
        $key = (string) $request->input('key');
        abort_unless(preg_match('/^(segment|type):(.+)$/s', $key, $m), 404, 'Segment not found');
        [$kind, $value] = [$m[1], $m[2]];
        $column = $kind === 'type' ? 'ptype' : 'segment';
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zoneId = $this->dukeZoneId($request);
        $item = ['id' => $key, 'label' => $value, 'code' => $kind === 'type' ? 'Type (item group)' : 'Segment (product group)'];

        return $this->dukeSafeJson(function () use ($column, $value, $fromdate, $todate, $periodLabel, $zoneId, $item) {
            [$daily, $format] = $this->dukeGranularity($fromdate, $todate);
            $base = fn () => $this->dukeProductLines('primary', $fromdate, $todate, $zoneId)->where($column, $value);
            $rows = $base()
                ->groupBy('bucket')
                ->selectRaw("DATE_FORMAT(sale_date, '{$format}') as bucket, SUM(value) as value, SUM(qty) as qty, COUNT(DISTINCT doc) as orders, COUNT(DISTINCT pid) as items")
                ->get()->keyBy('bucket');
            $info = $base()->selectRaw('COUNT(DISTINCT pid) as items, COUNT(DISTINCT buyer) as distributors')->first();
            $allPrimary = (float) $this->dukeProductLines('primary', $fromdate, $todate, $zoneId)->sum('value');
            $points = $this->dukeTrendPoints($fromdate, $todate, $daily, fn ($r) => [
                'value' => (float) ($r->value ?? 0), 'qty' => (float) ($r->qty ?? 0), 'orders' => (int) ($r->orders ?? 0), 'items' => (int) ($r->items ?? 0),
            ], $rows);
            $total = (float) $points->sum('value');

            return [
                'periodLabel' => $periodLabel,
                'granularity' => $daily ? 'day' : 'month',
                'item' => $item,
                'points' => $points->values(),
                'summary' => array_merge($this->dukeTrendSummary($points), [
                    'qty' => (float) $points->sum('qty'),
                    'orders' => (int) $points->sum('orders'),
                    'items' => (int) ($info->items ?? 0),
                    'distributors' => (int) ($info->distributors ?? 0),
                    'share' => $allPrimary > 0 ? round($total / $allPrimary * 100, 2) : 0,
                ]),
            ];
        }, fn () => $this->dukeEmptyTrend($request, $item, ['qty' => 0, 'orders' => 0, 'items' => 0, 'distributors' => 0, 'share' => 0]));
    }

    /* ------------------------------------------------------------------ */
    /*  Primary sales                                                      */
    /* ------------------------------------------------------------------ */

    /** Distributor picker for the distributor trend (Primary Sales tab). */
    public function dukeDistributorSearch(Request $request)
    {
        return $this->dukeSafeJson(function () use ($request) {
            $term = trim((string) $request->input('q', ''));
            if (!$this->dukeHasTable('primary_sales')) {
                return ['results' => []];
            }
            $place = fn ($r) => implode(', ', array_filter([$r->city, $r->state]));
            if (mb_strlen($term) < 2) {
                if (!$request->boolean('all')) {
                    return ['results' => []];
                }
                [$fromdate, $todate] = $this->dukePeriod($request);
                $rows = $this->dukePrimarySalesBase($fromdate, $todate, $this->dukeZoneName($this->dukeZoneId($request)))
                    ->whereNotNull('dealer_code')->where('dealer_code', '<>', '')
                    ->groupBy('dealer_code')
                    ->selectRaw("dealer_code, MAX(dealer) as dealer, MAX(NULLIF(city, '')) as city, MAX(NULLIF(state, '')) as state, SUM(net_amount) as value")
                    ->orderByDesc('value')
                    ->limit(50)
                    ->get();

                return ['results' => $rows->map(fn ($r) => [
                    'id' => (string) $r->dealer_code,
                    'label' => $r->dealer ?: (string) $r->dealer_code,
                    'code' => (string) $r->dealer_code,
                    'segment' => implode(' · ', array_filter([$place($r), 'Rs. ' . number_format((float) $r->value, 0)])),
                ])->values()];
            }
            $like = $this->dukeLike($term);
            $rows = $this->dukeApplyPrimaryScope($this->dukePrimarySource())
                ->whereNotNull('dealer_code')->where('dealer_code', '<>', '')
                ->where(fn ($q) => $q->where('dealer_code', 'like', $like)->orWhere('dealer', 'like', $like))
                ->groupBy('dealer_code')
                ->selectRaw("dealer_code, MAX(dealer) as dealer, MAX(NULLIF(city, '')) as city, MAX(NULLIF(state, '')) as state")
                ->orderByRaw('CASE WHEN dealer_code = ? THEN 0 WHEN MAX(dealer) LIKE ? THEN 1 ELSE 2 END', [$term, $term . '%'])
                ->orderByRaw('MAX(dealer)')
                ->limit(10)
                ->get();

            return ['results' => $rows->map(fn ($r) => [
                'id' => (string) $r->dealer_code,
                'label' => $r->dealer ?: (string) $r->dealer_code,
                'code' => (string) $r->dealer_code,
                'segment' => $place($r),
            ])->values()];
        }, ['results' => []]);
    }

    /** Primary sale trend of one distributor (dealer code): day-wise up to 62 days, else month-wise. */
    public function dukeDistributorTrend(Request $request)
    {
        $code = trim((string) $request->input('dealer_code'));
        abort_if($code === '' || !$this->dukeHasTable('primary_sales'), 404, 'Distributor not found');
        $found = $this->dukePrimarySource()->where('dealer_code', $code)->selectRaw('MAX(dealer) as dealer, COUNT(*) as n')->first();
        abort_if(!$found || (int) $found->n === 0, 404, 'Distributor not found');

        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zoneName = $this->dukeZoneName($this->dukeZoneId($request));
        $item = ['id' => $code, 'label' => $found->dealer ?: $code, 'code' => $code];

        return $this->dukeSafeJson(function () use ($code, $fromdate, $todate, $periodLabel, $zoneName, $item) {
            [$daily, $format] = $this->dukeGranularity($fromdate, $todate);
            $base = fn () => $this->dukePrimarySalesBase($fromdate, $todate, $zoneName)->where('dealer_code', $code);
            $rows = $base()
                ->groupBy('bucket')
                ->selectRaw("DATE_FORMAT(invoice_date, '{$format}') as bucket, SUM(net_amount) as value, SUM(quantity) as qty, COUNT(DISTINCT invoiceno) as orders, COUNT(DISTINCT item_code) as items")
                ->get()->keyBy('bucket');
            $info = $base()->selectRaw("COUNT(DISTINCT item_code) as items, MAX(NULLIF(city, '')) as city, MAX(NULLIF(state, '')) as state, MAX(invoice_date) as last_invoice")->first();
            $points = $this->dukeTrendPoints($fromdate, $todate, $daily, fn ($r) => [
                'value' => (float) ($r->value ?? 0), 'qty' => (float) ($r->qty ?? 0), 'orders' => (int) ($r->orders ?? 0), 'items' => (int) ($r->items ?? 0),
            ], $rows);

            return [
                'periodLabel' => $periodLabel,
                'granularity' => $daily ? 'day' : 'month',
                'item' => $item,
                'points' => $points->values(),
                'summary' => array_merge($this->dukeTrendSummary($points), [
                    'qty' => (float) $points->sum('qty'),
                    'orders' => (int) $points->sum('orders'),
                    'items' => (int) ($info->items ?? 0),
                    'place' => implode(', ', array_filter([$info->city ?? null, $info->state ?? null])),
                    'lastInvoice' => !empty($info->last_invoice) ? Carbon::parse($info->last_invoice)->format('d M Y') : null,
                ]),
            ];
        }, fn () => $this->dukeEmptyTrend($request, $item, ['qty' => 0, 'orders' => 0, 'items' => 0, 'place' => '', 'lastInvoice' => null]));
    }

    /** State picker for the state-wise primary trend (primary_sales.state). all=1 lists every state. */
    public function dukePrimaryStateSearch(Request $request)
    {
        return $this->dukeSafeJson(function () use ($request) {
            $term = trim((string) $request->input('q', ''));
            $all = $request->boolean('all');
            if (!$all && mb_strlen($term) < 2) {
                return ['results' => []];
            }
            $names = collect($this->dukePrimaryStateNames());
            if (!$all) {
                $names = $names->filter(fn ($n) => mb_stripos($n, $term) !== false)
                    ->sortBy(fn ($n) => (mb_stripos($n, $term) === 0 ? '0' : '1') . mb_strtolower($n))
                    ->take(10);
            }
            if ($names->isEmpty()) {
                return ['results' => []];
            }
            [$fromdate, $todate] = $this->dukePeriod($request);
            $sales = $this->dukePrimarySalesBase($fromdate, $todate, $this->dukeZoneName($this->dukeZoneId($request)))
                ->whereIn(DB::raw('TRIM(state)'), $names->values()->all())
                ->groupBy(DB::raw('TRIM(state)'))
                ->selectRaw('TRIM(state) as state, SUM(net_amount) as value, COUNT(DISTINCT dealer_code) as distributors')
                ->get()
                ->keyBy(fn ($r) => mb_strtolower($r->state));

            return ['results' => $names->map(function ($name) use ($sales) {
                $row = $sales->get(mb_strtolower($name));
                $value = (float) optional($row)->value;
                return [
                    'id' => (string) $name,
                    'label' => $this->dukeStateLabel($name),
                    'code' => 'State',
                    'segment' => $value > 0
                        ? 'Rs. ' . number_format($value, 0) . ' · ' . (int) $row->distributors . ' distributors'
                        : 'No primary sale in this period',
                    'value' => $value,
                ];
            })->sortByDesc('value')->values()];
        }, ['results' => []]);
    }

    /** Primary sale trend of one state (primary_sales.state). */
    public function dukePrimaryStateTrend(Request $request)
    {
        $state = trim((string) $request->input('state'));
        abort_if($state === '', 404, 'State not found');
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zoneName = $this->dukeZoneName($this->dukeZoneId($request));
        $item = ['id' => $state, 'label' => $this->dukeStateLabel($state), 'code' => 'Primary sales (dealer state)'];

        return $this->dukeSafeJson(function () use ($state, $fromdate, $todate, $periodLabel, $zoneName, $item) {
            [$daily, $format] = $this->dukeGranularity($fromdate, $todate);
            $base = fn () => $this->dukePrimarySalesBase($fromdate, $todate, $zoneName)->whereRaw('TRIM(state) = ?', [$state]);
            $rows = $base()
                ->groupBy('bucket')
                ->selectRaw("DATE_FORMAT(invoice_date, '{$format}') as bucket, SUM(net_amount) as value, SUM(quantity) as qty, COUNT(DISTINCT invoiceno) as orders, COUNT(DISTINCT dealer_code) as distributors")
                ->get()->keyBy('bucket');
            $info = $base()->selectRaw('COUNT(DISTINCT dealer_code) as distributors, COUNT(DISTINCT invoiceno) as orders, COUNT(DISTINCT item_code) as items')->first();
            $allPrimary = (float) $this->dukePrimarySalesBase($fromdate, $todate, $zoneName)->sum('net_amount');
            $points = $this->dukeTrendPoints($fromdate, $todate, $daily, fn ($r) => [
                'value' => (float) ($r->value ?? 0), 'qty' => (float) ($r->qty ?? 0), 'orders' => (int) ($r->orders ?? 0), 'distributors' => (int) ($r->distributors ?? 0),
            ], $rows);
            $total = (float) $points->sum('value');

            return [
                'periodLabel' => $periodLabel,
                'granularity' => $daily ? 'day' : 'month',
                'item' => $item,
                'points' => $points->values(),
                'summary' => array_merge($this->dukeTrendSummary($points), [
                    'share' => $allPrimary > 0 ? round($total / $allPrimary * 100, 2) : 0,
                    'qty' => (float) $points->sum('qty'),
                    'orders' => (int) ($info->orders ?? 0),
                    'distributors' => (int) ($info->distributors ?? 0),
                    'items' => (int) ($info->items ?? 0),
                ]),
            ];
        }, fn () => $this->dukeEmptyTrend($request, $item, ['share' => 0, 'qty' => 0, 'orders' => 0, 'distributors' => 0, 'items' => 0]));
    }

    private function dukePrimarySalesData(Request $request): array
    {
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zoneId = $this->dukeZoneId($request);
        $zoneName = $this->dukeZoneName($zoneId);
        $totalsOf = fn (string $f, string $t) => $this->dukePrimarySalesBase($f, $t, $zoneName)
            ->selectRaw('SUM(net_amount) as amount, SUM(quantity) as qty, COUNT(DISTINCT invoiceno) as invoices')
            ->first();

        $totals = $totalsOf($fromdate, $todate);
        $achievement = (float) ($totals->amount ?? 0);
        $target = $this->dukePrimaryTargetTotal($fromdate, $todate, $zoneId);

        // same period last year -> growth / degrowth on the hero
        $lyFrom = Carbon::parse($fromdate)->subYearNoOverflow();
        $lyTo = Carbon::parse($todate)->subYearNoOverflow();
        $lyTotals = $totalsOf($lyFrom->toDateString(), $lyTo->toDateString());
        $lastYearSales = (float) ($lyTotals->amount ?? 0);

        $primaryMonthly = $this->dukePrimaryMonthly($fromdate, $todate, $zoneName);
        $salesVsTarget = $this->dukeMonthlyBuckets($fromdate, $todate)->map(fn ($bucket) => [
            'label' => $bucket['label'],
            'achievement' => $primaryMonthly[substr($bucket['from'], 0, 7)] ?? 0.0,
            'target' => $this->dukePrimaryTargetTotal($bucket['from'], $bucket['to'], $zoneId),
        ]);
        $salesTrend = $salesVsTarget->map(fn ($item) => ['label' => $item['label'], 'value' => $item['achievement']]);

        $yoyGrowth = $this->dukeYoySeries($todate, fn ($from, $to) => $this->dukePrimaryMonthly($from, $to, $zoneName));

        // zone-wise = division of the primary sale line
        $zoneIds = $this->dukeZones(null)->pluck('id', 'division_name')->mapWithKeys(fn ($id, $name) => [mb_strtolower(trim($name)) => (int) $id]);
        $regionWise = $this->dukePrimarySalesBase($fromdate, $todate, $zoneName)
            ->selectRaw("COALESCE(NULLIF(TRIM(division), ''), 'Unassigned') as label, SUM(net_amount) as achievement")
            ->groupBy('label')
            ->orderByDesc('achievement')
            ->limit(8)
            ->get()
            ->map(fn ($row) => [
                'label' => $row->label,
                'achievement' => (float) $row->achievement,
                'target' => ($id = $zoneIds[mb_strtolower($row->label)] ?? null) ? $this->dukePrimaryTargetTotal($fromdate, $todate, $id) : 0.0,
            ]);

        $top = $this->dukePrimarySalesBase($fromdate, $todate, $zoneName)
            ->whereNotNull('dealer_code')->where('dealer_code', '<>', '')
            ->groupBy('dealer_code')
            ->selectRaw('dealer_code, MAX(dealer) as dealer, SUM(net_amount) as value')
            ->orderByDesc('value')
            ->first();
        $topDistributor = $top ? ['id' => (string) $top->dealer_code, 'label' => $top->dealer ?: (string) $top->dealer_code, 'code' => (string) $top->dealer_code] : null;

        [$prevFrom, $prevTo, $prevLabel] = $this->dukePreviousPeriod($request, $fromdate, $todate);
        $primaryStates = fn (string $f, string $t) => $this->dukePrimarySalesBase($f, $t, $zoneName)
            ->groupBy(DB::raw("COALESCE(NULLIF(TRIM(state), ''), '')"))
            ->selectRaw("COALESCE(NULLIF(TRIM(state), ''), '') as state, SUM(net_amount) as value, COUNT(DISTINCT invoiceno) as orders, COUNT(DISTINCT dealer_code) as distributors")
            ->get()
            ->keyBy(fn ($r) => mb_strtolower((string) $r->state));
        $primaryStateWise = $this->dukeStateRows($primaryStates($fromdate, $todate), $primaryStates($prevFrom, $prevTo), $this->dukeStateUniverse('primary'), 'primary');
        $topStateRow = $primaryStateWise->first(fn ($r) => $r['id'] !== null && $r['value'] > 0);

        $topDealers = $this->dukePrimarySalesBase($fromdate, $todate, $zoneName)
            ->selectRaw("COALESCE(NULLIF(dealer, ''), 'Unassigned') as label, COALESCE(MAX(NULLIF(state, '')), '-') as state, COALESCE(MAX(NULLIF(city, '')), '') as city, SUM(net_amount) as value, COUNT(DISTINCT invoiceno) as orders")
            ->groupBy('label')
            ->orderByDesc('value')
            ->limit(10)
            ->get();

        return [
            'periodLabel' => $periodLabel,
            'source' => 'primary_sales.net_amount',
            'filter' => compact('fromdate', 'todate', 'zoneId'),
            'topDistributor' => $topDistributor,
            'topState' => $topStateRow ? ['id' => $topStateRow['id'], 'label' => $topStateRow['label'], 'code' => 'State'] : null,
            'kpis' => [
                'primarySalesAchievement' => $achievement,
                'primarySalesTarget' => $target,
                'overallAchievementPercent' => $target > 0 ? round(($achievement / $target) * 100, 2) : 0,
                'totalQuantity' => (float) ($totals->qty ?? 0),
                'totalInvoices' => (int) ($totals->invoices ?? 0),
                'lastYearSales' => $lastYearSales,
                'lastYearQty' => (float) ($lyTotals->qty ?? 0),
                'lastYearInvoices' => (int) ($lyTotals->invoices ?? 0),
                'lastYearLabel' => $this->dukeRangeLabel($lyFrom, $lyTo),
                'growthPercent' => $lastYearSales > 0 ? round(($achievement - $lastYearSales) / $lastYearSales * 100, 1) : null,
            ],
            'charts' => [
                'stateWiseSales' => $primaryStateWise,
                'stateWisePrevLabel' => $prevLabel,
                'topDealers' => $topDealers,
                'salesVsTarget' => $salesVsTarget,
                'salesTrend' => $salesTrend,
                'yoyGrowth' => $yoyGrowth,
                'regionWiseSales' => $regionWise,
            ],
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Employees                                                          */
    /* ------------------------------------------------------------------ */

    private function dukeEmployeesData(Request $request): array
    {
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zoneId = $this->dukeZoneId($request);
        $zoneName = $this->dukeZoneName($zoneId);
        $today = Carbon::today()->toDateString();
        $users = $this->dukeEmployeeUsers($zoneId);
        $userIds = $users->pluck('id');

        $todayOnMarket = $todayOnLeave = 0;
        $punchedInUserIds = collect();
        if ($this->dukeHasTable('attendances') && $userIds->isNotEmpty()) {
            $todayAttendance = DB::table('attendances')
                ->whereDate('punchin_date', $today)
                ->whereIn('user_id', $userIds)
                ->when($this->dukeHasColumn('attendances', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'));
            $todayOnMarket = (int) (clone $todayAttendance)
                ->whereNotNull('punchin_time')
                ->where(fn ($q) => $q->whereNull('working_type')->orWhere('working_type', 'not like', '%leave%'))
                ->distinct('user_id')
                ->count('user_id');
            $todayOnLeave = (int) (clone $todayAttendance)
                ->whereNotNull('punchin_time')
                ->where('working_type', 'like', '%leave%')
                ->distinct('user_id')
                ->count('user_id');
            $punchedInUserIds = (clone $todayAttendance)->whereNotNull('punchin_time')->distinct()->pluck('user_id');
        }
        $misPunch = $userIds->diff($punchedInUserIds)->count();

        $secondaryOrders = DB::table('orders as o')
            ->leftJoin('order_details as od', 'od.order_id', '=', 'o.id')
            ->whereBetween('o.order_date', [$fromdate, $todate])
            ->whereNull('o.deleted_at')
            ->whereIn('o.created_by', $userIds);
        $orderTotals = (clone $secondaryOrders)
            ->selectRaw('SUM(od.quantity) as qty, SUM(od.line_total) as amount, COUNT(DISTINCT o.buyer_id) as customers')
            ->first();
        $totalOrderQty = (float) ($orderTotals->qty ?? 0);
        $totalOrderValue = (float) ($orderTotals->amount ?? 0);
        $uniqueActiveCustomers = (int) ($orderTotals->customers ?? 0);

        $primaryTotals = $this->dukePrimarySalesBase($fromdate, $todate, $zoneName)
            ->selectRaw("SUM(net_amount) as amount, SUM(quantity) as qty, COUNT(DISTINCT NULLIF(dealer_code, '')) as customers")
            ->first();
        $primaryValue = (float) ($primaryTotals->amount ?? 0);

        $secondaryByUser = (clone $secondaryOrders)
            ->groupBy('o.created_by')
            ->selectRaw('o.created_by as uid, SUM(od.line_total) as total')
            ->pluck('total', 'uid');
        $primaryByUser = $this->dukePrimaryAchievementByUser($fromdate, $todate, $users);

        $employeeRows = fn ($achievementByUser, array $targetsByUser) => $users->map(function ($user) use ($achievementByUser, $targetsByUser) {
            $achievement = (float) ($achievementByUser[$user->id] ?? 0);
            $target = (float) ($targetsByUser[$user->id] ?? 0);
            $name = trim((string) ($user->name ?? ''));
            return [
                'label' => $name !== '' ? $name : ('User #' . $user->id),
                'name' => $name !== '' ? $name : ('User #' . $user->id),
                'code' => trim((string) ($user->employee_codes ?? '')),
                'achievement' => $achievement,
                'target' => $target,
                'achievementPercent' => $target > 0 ? round(($achievement / $target) * 100, 2) : 0,
            ];
        });
        $secondaryTargetsByUser = $this->dukeEmployeeTargetsByUser($fromdate, $todate, $userIds->all(), 'secondary');
        $primaryTargetsByUser = $this->dukeEmployeeTargetsByUser($fromdate, $todate, $userIds->all(), 'primary');
        $employeeTargets = $employeeRows($secondaryByUser, $secondaryTargetsByUser)
            ->filter(fn ($row) => $row['achievement'] > 0 || $row['target'] > 0)
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->take(60);
        $employeePrimaryTargets = $employeeRows($primaryByUser, $primaryTargetsByUser)
            ->filter(fn ($row) => $row['target'] > 0)
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return [
            'periodLabel' => $periodLabel,
            'source' => 'users + attendances + orders/order_details + primary_sales + check_in',
            'filter' => compact('fromdate', 'todate', 'zoneId'),
            'kpis' => [
                'totalEmployees' => $users->count(),
                'todayOnMarket' => $todayOnMarket,
                'todayOnLeave' => $todayOnLeave,
                'misPunch' => $misPunch,
            ],
            'summary' => [
                'totalOrderQty' => $totalOrderQty,
                'totalOrderValue' => $totalOrderValue + $primaryValue,
                'secondaryValue' => $totalOrderValue,
                'secondaryTarget' => (float) array_sum($secondaryTargetsByUser),
                'primaryValue' => $primaryValue,
                'secondaryQty' => $totalOrderQty,
                'primaryQty' => (float) ($primaryTotals->qty ?? 0),
                'secondaryCustomers' => $uniqueActiveCustomers,
                'primaryCustomers' => (int) ($primaryTotals->customers ?? 0),
                'primaryTarget' => (float) array_sum($primaryTargetsByUser),
                'uniqueActiveCustomers' => $uniqueActiveCustomers,
            ],
            'charts' => [
                'employeeTargetVsAchievement' => $employeeTargets,
                'employeeTargetVsAchievementPrimary' => $employeePrimaryTargets,
                'visits' => $this->dukeVisitStats($fromdate, $todate, $userIds),
            ],
        ];
    }

    /**
     * Active employee users (users holding a customer role are not employees).
     * Limited to the Sales & Marketing department(s) when Duke has one, otherwise every employee;
     * $allDepartments keeps every department (tasks are assigned across departments).
     */
    private function dukeEmployeeUsers(?int $zoneId, bool $allDepartments = false)
    {
        $customerRoleIds = (array) config('constants.customer_roles', []);
        $departmentIds = $allDepartments ? [] : $this->dukeSalesDepartmentIds();

        return DB::table('users')
            ->where('active', 'Y')
            ->when($this->dukeHasColumn('users', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
            ->when(!empty($customerRoleIds), fn ($query) => $query->whereNotIn('id', function ($sub) use ($customerRoleIds) {
                $sub->select('model_id')
                    ->from(config('permission.table_names.model_has_roles', 'model_has_roles'))
                    ->where('model_type', (new \App\Models\User)->getMorphClass())
                    ->whereIn('role_id', $customerRoleIds);
            }))
            ->when(!empty($departmentIds), fn ($query) => $query->whereIn('department_id', $departmentIds))
            ->when($zoneId, fn ($query) => $query->where('division_id', $zoneId))
            ->when($this->dukeScopeUserIds() !== null, fn ($query) => $query->whereIn('id', $this->dukeScopeUserIds()))
            ->select('id', 'name', 'employee_codes')
            ->get();
    }

    private function dukeSalesDepartmentIds(): array
    {
        if (!$this->dukeHasTable('departments') || !$this->dukeHasColumn('users', 'department_id')) {
            return [];
        }

        return Cache::remember('duke_dash:sales_departments', 3600, function () {
            $base = fn () => DB::table('departments')
                ->when($this->dukeHasColumn('departments', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->whereRaw('LOWER(name) LIKE ?', ['%sales%']);
            $ids = $base()->whereRaw('LOWER(name) LIKE ?', ['%marketing%'])->pluck('id')->all();

            return $ids ?: $base()->pluck('id')->all();
        });
    }

    /** Employee picker for the employee trend chart. */
    public function dukeEmployeeSearch(Request $request)
    {
        return $this->dukeSafeJson(function () use ($request) {
            $term = trim((string) $request->input('q', ''));
            $all = $request->boolean('all') && mb_strlen($term) < 2;
            if (!$all && mb_strlen($term) < 2) {
                return ['results' => []];
            }
            $like = $this->dukeLike($term);
            $ids = $this->dukeEmployeeUsers(null)->pluck('id');

            $rows = DB::table('users as u')
                ->leftJoin('divisions as d', 'd.id', '=', 'u.division_id')
                ->whereIn('u.id', $ids)
                ->when(!$all, fn ($query) => $query->where(function ($q) use ($like) {
                    $q->where('u.name', 'like', $like)
                        ->orWhere('u.employee_codes', 'like', $like)
                        ->orWhere('u.mobile', 'like', $like);
                })->orderByRaw('CASE WHEN u.employee_codes = ? THEN 0 WHEN u.name LIKE ? THEN 1 ELSE 2 END', [$term, $term . '%']))
                ->orderBy('u.name')
                ->limit($all ? 300 : 10)
                ->get(['u.id', 'u.name', 'u.employee_codes', 'd.division_name']);

            return ['results' => $rows->map(fn ($u) => [
                'id' => $u->id,
                'label' => $u->name ?: ('User #' . $u->id),
                'code' => trim((string) $u->employee_codes),
                'segment' => (string) ($u->division_name ?? ''),
            ])->values()];
        }, ['results' => []]);
    }

    /** Sales trend of one employee: secondary = orders created by the employee, primary = primary_sales of the employee. */
    public function dukeEmployeeTrend(Request $request)
    {
        $userId = (int) $request->input('user_id');
        $scope = $this->dukeScopeUserIds();
        abort_if($scope !== null && !in_array($userId, $scope, true), 403, 'Not allowed');
        $user = DB::table('users')->where('id', $userId)->first(['id', 'name', 'employee_codes']);
        abort_if(!$user, 404, 'Employee not found');

        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $code = trim((string) $user->employee_codes);
        $item = ['id' => $user->id, 'label' => $user->name, 'code' => $code];

        return $this->dukeSafeJson(function () use ($user, $userId, $code, $fromdate, $todate, $periodLabel, $item) {
            [$daily, $format] = $this->dukeGranularity($fromdate, $todate);
            $secondary = DB::table('orders as o')
                ->leftJoin('order_details as od', 'od.order_id', '=', 'o.id')
                ->whereBetween('o.order_date', [$fromdate, $todate])
                ->whereNull('o.deleted_at')
                ->where('o.created_by', $userId)
                ->groupBy('bucket')
                ->selectRaw("DATE_FORMAT(o.order_date, '{$format}') as bucket, SUM(od.line_total) as value, SUM(od.quantity) as qty, COUNT(DISTINCT o.id) as orders")
                ->get()->keyBy('bucket');

            $primary = $this->dukePrimarySalesBase($fromdate, $todate)
                ->when($code !== '', fn ($q) => $q->where('emp_code', $code), fn ($q) => $q->where('sales_person', $user->name))
                ->groupBy('bucket')
                ->selectRaw("DATE_FORMAT(invoice_date, '{$format}') as bucket, SUM(net_amount) as value, SUM(quantity) as qty, COUNT(DISTINCT invoiceno) as orders")
                ->get()->keyBy('bucket');

            $point = function (string $key, string $label) use ($secondary, $primary) {
                $s = $secondary[$key] ?? null;
                $p = $primary[$key] ?? null;
                return [
                    'label' => $label,
                    'secondary' => (float) ($s->value ?? 0),
                    'primary' => (float) ($p->value ?? 0),
                    'value' => (float) ($s->value ?? 0) + (float) ($p->value ?? 0),
                    'qty' => (float) ($s->qty ?? 0) + (float) ($p->qty ?? 0),
                    'orders' => (int) ($s->orders ?? 0),
                    'invoices' => (int) ($p->orders ?? 0),
                ];
            };
            $points = $this->dukeBucketKeys($fromdate, $todate, $daily)->map(fn ($label, $key) => $point($key, $label))->values();

            return [
                'periodLabel' => $periodLabel,
                'granularity' => $daily ? 'day' : 'month',
                'item' => $item,
                'points' => $points,
                'summary' => array_merge($this->dukeTrendSummary($points), [
                    'secondary' => (float) $points->sum('secondary'),
                    'primary' => (float) $points->sum('primary'),
                    'qty' => (float) $points->sum('qty'),
                    'orders' => (int) $points->sum('orders'),
                    'invoices' => (int) $points->sum('invoices'),
                ]),
            ];
        }, fn () => $this->dukeEmptyTrend($request, $item, ['secondary' => 0, 'primary' => 0, 'qty' => 0, 'orders' => 0, 'invoices' => 0], ['secondary' => 0, 'primary' => 0, 'invoices' => 0]));
    }

    /**
     * Employee-wise visits for its own date range. Params: fromDate, toDate (default today), zoneId.
     * Per employee and customer type: visits, unique customers, new customers registered in range.
     */
    private function dukeEmployeeVisitsData(Request $request): array
    {
        [$fromdate, $todate, $label] = $this->dukeVisitRange($request);
        $typeLabels = $this->dukeVisitTypes();
        $types = array_keys($typeLabels);
        $users = $this->dukeEmployeeUsers($this->dukeZoneId($request));
        $zero = fn () => ['visits' => 0, 'unique' => 0, 'existing' => 0, 'new' => 0];
        $rows = [];
        foreach ($users as $user) {
            $rows[$user->id] = [
                'id' => $user->id,
                'name' => trim((string) $user->name) !== '' ? $user->name : ('User #' . $user->id),
                'code' => trim((string) ($user->employee_codes ?? '')),
                'ALL' => $zero(),
                'repeats' => [],
            ];
            foreach (array_merge($types, ['OTHER']) as $t) {
                $rows[$user->id][$t] = $zero();
            }
        }

        $visit = !empty($rows) ? $this->dukeVisitBase($fromdate, $todate, array_keys($rows)) : null;
        if ($visit) {
            ['type' => $vType, 'key' => $vKey, 'name' => $vName, 'new' => $vNew, 'bindings' => $vBind] = $visit;

            $stats = ($visit['query'])()
                ->selectRaw("ci.user_id, {$vType} as ctype, COUNT(*) as visits, COUNT(DISTINCT {$vKey}) as uniq, COUNT(DISTINCT CASE WHEN {$vNew} THEN NULL ELSE {$vKey} END) as existing", $vBind)
                ->groupBy('ci.user_id', 'ctype')
                ->get();
            foreach ($stats as $r) {
                if (!isset($rows[$r->user_id], $rows[$r->user_id][$r->ctype])) {
                    continue;
                }
                foreach (['visits' => (int) $r->visits, 'unique' => (int) $r->uniq, 'existing' => (int) $r->existing] as $k => $v) {
                    $rows[$r->user_id][$r->ctype][$k] = $v;
                    $rows[$r->user_id]['ALL'][$k] += $v;
                }
            }

            $repeats = ($visit['query'])()
                ->selectRaw("ci.user_id, {$vKey} as ekey, MAX({$vName}) as ename, MAX({$vType}) as ctype, COUNT(*) as visits, MAX(CASE WHEN {$vNew} THEN 1 ELSE 0 END) as is_new", $vBind)
                ->groupBy('ci.user_id', 'ekey')
                ->havingRaw('COUNT(*) > 1')
                ->orderByDesc('visits')
                ->get();
            foreach ($repeats as $r) {
                if (!isset($rows[$r->user_id])) {
                    continue;
                }
                $rows[$r->user_id]['repeats'][] = [
                    'name' => trim((string) $r->ename) ?: ('Customer #' . substr(strrchr((string) $r->ekey, ':') ?: '', 1)),
                    'type' => $r->ctype,
                    'visits' => (int) $r->visits,
                    'isNew' => (bool) $r->is_new,
                ];
            }
        }

        foreach ($this->dukeRegisteredRows($fromdate, $todate, array_keys($rows), null) as $r) {
            if (!isset($rows[$r->uid], $rows[$r->uid][$r->ctype])) {
                continue;
            }
            $rows[$r->uid][$r->ctype]['new'] += (int) $r->n;
            $rows[$r->uid]['ALL']['new'] += (int) $r->n;
        }

        return [
            'periodLabel' => $label,
            'filter' => compact('fromdate', 'todate'),
            'types' => array_keys($typeLabels),
            'typeLabels' => $typeLabels,
            'employees' => collect($rows)->sortByDesc(fn ($r) => $r['ALL']['visits'])->values(),
        ];
    }

    private function dukeVisitRange(Request $request): array
    {
        try {
            $from = Carbon::parse($request->input('fromDate') ?: Carbon::today()->toDateString());
            $to = Carbon::parse($request->input('toDate') ?: $from->toDateString());
        } catch (\Throwable $e) {
            $from = $to = Carbon::today();
        }
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        $label = $from->isSameDay($to) ? $from->format('d M Y') : $from->format('d M Y') . ' - ' . $to->format('d M Y');

        return [$from->toDateString(), $to->toDateString(), $label];
    }

    /**
     * check_in rows of the given employees between the dates, for every visited entity:
     * entity_type 'distributor' / 'secondary_customer' / 'customer' (legacy rows: entity_type empty + customer_id).
     * Returns null when there is no check_in table, else
     * ['query' => fn () => Builder, 'type' => SQL, 'key' => SQL, 'name' => SQL, 'new' => SQL, 'bindings' => [...]].
     */
    private function dukeVisitBase(string $fromdate, string $todate, $userIds): ?array
    {
        if (!$this->dukeHasTable('check_in') || collect($userIds)->isEmpty()) {
            return null;
        }
        $hasEntity = $this->dukeHasColumn('check_in', 'entity_type') && $this->dukeHasColumn('check_in', 'entity_id');
        $hasCustId = $this->dukeHasColumn('check_in', 'customer_id');
        if (!$hasEntity && !$hasCustId) {
            return null;
        }
        $etype = $hasEntity ? "COALESCE(NULLIF(ci.entity_type, ''), 'customer')" : "'customer'";
        $eid = $hasEntity && $hasCustId ? 'COALESCE(ci.entity_id, ci.customer_id)' : ($hasEntity ? 'ci.entity_id' : 'ci.customer_id');
        $custId = $hasCustId ? ($hasEntity ? 'COALESCE(ci.customer_id, ci.entity_id)' : 'ci.customer_id') : 'ci.entity_id';

        $joinSc = $hasEntity && $this->dukeHasTable('secondary_customers');
        $joinMd = $hasEntity && $this->dukeHasTable('master_distributors');
        $joinCu = $this->dukeHasTable('customers');

        $names = [];
        if ($joinSc) {
            foreach (['shop_name', 'owner_name'] as $c) {
                if ($this->dukeHasColumn('secondary_customers', $c)) {
                    $names[] = "NULLIF(TRIM(sc.{$c}), '')";
                }
            }
        }
        if ($joinMd) {
            foreach (['trade_name', 'legal_name'] as $c) {
                if ($this->dukeHasColumn('master_distributors', $c)) {
                    $names[] = "NULLIF(TRIM(md.{$c}), '')";
                }
            }
        }
        if ($joinCu) {
            if ($this->dukeHasColumn('customers', 'name')) {
                $names[] = "NULLIF(TRIM(cu.name), '')";
            }
            if ($this->dukeHasColumn('customers', 'first_name') && $this->dukeHasColumn('customers', 'last_name')) {
                $names[] = "NULLIF(TRIM(CONCAT_WS(' ', cu.first_name, cu.last_name)), '')";
            }
        }
        $name = $names ? 'COALESCE(' . implode(', ', $names) . ')' : 'NULL';

        $secType = $joinSc && $this->dukeHasColumn('secondary_customers', 'type')
            ? $this->dukeSecondaryTypeSql()
            : "'OTHER'";
        $custType = $joinCu ? $this->dukeCustomerTypeSql() : "'CUSTOMER'";
        $type = "CASE {$etype} WHEN 'distributor' THEN 'DISTRIBUTOR' WHEN 'customer' THEN {$custType} WHEN 'secondary_customer' THEN {$secType} ELSE 'OTHER' END";
        $key = "CONCAT({$etype}, ':', {$eid})";

        // "new" = a customer / secondary customer registered in the range by the visiting employee
        $range = [$fromdate . ' 00:00:00', $todate . ' 23:59:59'];
        $newParts = [];
        $bindings = [];
        foreach ([['customers', 'cu', 'customer', $joinCu], ['secondary_customers', 'sc', 'secondary_customer', $joinSc]] as [$table, $alias, $entity, $joined]) {
            if ($joined && $this->dukeHasColumn($table, 'created_at') && $this->dukeHasColumn($table, 'created_by')) {
                $newParts[] = "({$etype} = '{$entity}' AND {$alias}.created_at BETWEEN ? AND ? AND {$alias}.created_by = ci.user_id)";
                array_push($bindings, ...$range);
            }
        }
        $new = $newParts ? '(' . implode(' OR ', $newParts) . ')' : '1 = 0';

        $userIds = collect($userIds)->values()->all();
        $query = function () use ($fromdate, $todate, $userIds, $eid, $etype, $custId, $joinSc, $joinMd, $joinCu) {
            return DB::table('check_in as ci')
                ->when($joinSc, fn ($q) => $q->leftJoin('secondary_customers as sc', function ($j) {
                    $j->on('sc.id', '=', 'ci.entity_id')->where('ci.entity_type', '=', 'secondary_customer');
                }))
                ->when($joinMd, fn ($q) => $q->leftJoin('master_distributors as md', function ($j) {
                    $j->on('md.id', '=', 'ci.entity_id')->where('ci.entity_type', '=', 'distributor');
                }))
                ->when($joinCu, fn ($q) => $q->leftJoin('customers as cu', function ($j) use ($custId, $etype) {
                    $j->on('cu.id', '=', DB::raw($custId))->whereRaw("{$etype} = 'customer'");
                }))
                ->whereBetween('ci.checkin_date', [$fromdate, $todate])
                ->whereIn('ci.user_id', $userIds)
                ->whereRaw("{$eid} IS NOT NULL")
                ->when($this->dukeHasColumn('check_in', 'deleted_at'), fn ($q) => $q->whereNull('ci.deleted_at'));
        };

        return compact('query', 'type', 'key', 'name', 'new', 'bindings');
    }

    /**
     * Customers registered between the dates by the given employees (created_by), from Duke's `customers`
     * (type CT<id>) and `secondary_customers` (RETAILER, ...). Rows: uid, bkt (day / month / ''), ctype, n.
     */
    private function dukeRegisteredRows(string $fromdate, string $todate, $userIds, ?bool $daily)
    {
        $ids = collect($userIds)->values()->all();
        $out = collect();
        if (!$ids) {
            return $out;
        }
        $range = [$fromdate . ' 00:00:00', $todate . ' 23:59:59'];
        $sources = [
            ['customers', 'cu', fn () => $this->dukeCustomerTypeSql()],
            ['secondary_customers', 'sc', fn () => $this->dukeSecondaryTypeSql()],
        ];
        foreach ($sources as [$table, $alias, $typeSql]) {
            if (!$this->dukeHasTable($table) || !$this->dukeHasColumn($table, 'created_by') || !$this->dukeHasColumn($table, 'created_at')) {
                continue;
            }
            $ctype = $typeSql();
            $bucket = $daily === null ? "''" : ($daily ? "DATE_FORMAT({$alias}.created_at, '%Y-%m-%d')" : "DATE_FORMAT({$alias}.created_at, '%Y-%m')");
            $out = $out->concat(DB::table("{$table} as {$alias}")
                ->whereBetween("{$alias}.created_at", $range)
                ->whereIn("{$alias}.created_by", $ids)
                ->when($this->dukeHasColumn($table, 'deleted_at'), fn ($q) => $q->whereNull("{$alias}.deleted_at"))
                ->selectRaw("{$alias}.created_by as uid, {$bucket} as bkt, {$ctype} as ctype, COUNT(*) as n")
                ->groupBy('uid', 'bkt', 'ctype')
                ->get());
        }

        return $out;
    }

    /** Visits by employees (all check-ins), split by Duke visit type, daily up to 62 days else monthly. */
    private function dukeVisitStats(string $fromdate, string $todate, $userIds): array
    {
        $typeLabels = $this->dukeVisitTypes();
        $types = array_keys($typeLabels);
        $daily = Carbon::parse($fromdate)->diffInDays(Carbon::parse($todate)) <= 62;
        $buckets = [];
        if ($daily) {
            for ($d = Carbon::parse($fromdate); $d->lte(Carbon::parse($todate)); $d->addDay()) {
                $buckets[$d->format('Y-m-d')] = $d->format('d M');
            }
        } else {
            for ($d = Carbon::parse($fromdate)->startOfMonth(); $d->lte(Carbon::parse($todate)); $d->addMonth()) {
                $buckets[$d->format('Y-m')] = $d->format('M y');
            }
        }

        $zero = fn () => ['visits' => 0, 'unique' => 0, 'new' => 0];
        $rows = [];
        foreach ($buckets as $key => $label) {
            $rows[$key] = ['label' => $label, 'ALL' => $zero()];
            foreach (array_merge($types, ['OTHER']) as $t) {
                $rows[$key][$t] = $zero();
            }
        }
        $totals = ['ALL' => $zero()];
        foreach (array_merge($types, ['OTHER']) as $t) {
            $totals[$t] = $zero();
        }

        $visit = $this->dukeVisitBase($fromdate, $todate, $userIds);
        if (!$visit) {
            return ['granularity' => $daily ? 'day' : 'month', 'types' => $types, 'typeLabels' => $typeLabels, 'buckets' => array_values($rows), 'totals' => $totals];
        }

        $metrics = "COUNT(*) as visits, COUNT(DISTINCT {$visit['key']}) as uniq";
        $bucketExpr = $daily ? "DATE_FORMAT(ci.checkin_date, '%Y-%m-%d')" : "DATE_FORMAT(ci.checkin_date, '%Y-%m')";
        $byBucket = ($visit['query'])()->selectRaw("{$bucketExpr} as bucket, {$visit['type']} as ctype, {$metrics}")->groupBy('bucket', 'ctype')->get();
        $byType = ($visit['query'])()->selectRaw("{$visit['type']} as ctype, {$metrics}")->groupBy('ctype')->get()->keyBy('ctype');
        $registered = $this->dukeRegisteredRows($fromdate, $todate, $userIds, $daily);

        foreach ($byBucket as $r) {
            if (!isset($rows[$r->bucket], $rows[$r->bucket][$r->ctype])) {
                continue;
            }
            foreach (['visits' => (int) $r->visits, 'unique' => (int) $r->uniq] as $k => $v) {
                $rows[$r->bucket][$r->ctype][$k] = $v;
                $rows[$r->bucket]['ALL'][$k] += $v;
            }
        }
        foreach (array_merge($types, ['OTHER']) as $t) {
            $row = $byType->get($t);
            $totals[$t] = $row ? ['visits' => (int) $row->visits, 'unique' => (int) $row->uniq, 'new' => 0] : $zero();
            foreach ($totals[$t] as $k => $v) {
                $totals['ALL'][$k] += $v;
            }
        }
        foreach ($registered as $r) {
            if (!isset($totals[$r->ctype])) {
                continue;
            }
            $n = (int) $r->n;
            if (isset($rows[$r->bkt])) {
                $rows[$r->bkt][$r->ctype]['new'] += $n;
                $rows[$r->bkt]['ALL']['new'] += $n;
            }
            $totals[$r->ctype]['new'] += $n;
            $totals['ALL']['new'] += $n;
        }

        return ['granularity' => $daily ? 'day' : 'month', 'types' => $types, 'typeLabels' => $typeLabels, 'buckets' => array_values($rows), 'totals' => $totals];
    }

    /* ------------------------------------------------------------------ */
    /*  Employees tab: tasks (Duke task module)                            */
    /* ------------------------------------------------------------------ */

    /**
     * Task summary of the team, from Duke's own task module (tasks + task_assignments) and its status
     * flow (App\Support\TaskStatus): open / overdue / due today right now, and assigned / completed in
     * the selected period. Tasks of employees in the viewer's scope and zone, any department.
     */
    private function dukeEmployeeTasksData(Request $request): array
    {
        [$fromdate, $todate] = $this->dukePeriod($request);
        $out = $this->dukeEmptyEmployeeTasks($request);
        if (!$this->dukeHasTable('tasks') || !$this->dukeHasTable('task_assignments') || !$this->dukeHasColumn('tasks', 'task_status')) {
            return $out;
        }
        $users = $this->dukeEmployeeUsers($this->dukeZoneId($request), true)->keyBy('id');
        if ($users->isEmpty()) {
            return $out;
        }

        $sql = fn (string $v) => "'" . str_replace("'", "''", $v) . "'";
        $activeIn = implode(',', array_map($sql, TaskStatus::ACTIVE));
        $due = $this->dukeHasColumn('tasks', 'due_datetime') ? 't.due_datetime' : 'NULL';
        $done = $this->dukeHasColumn('tasks', 'completed_at') ? 't.completed_at' : 'NULL';
        $assignedAt = $this->dukeHasColumn('task_assignments', 'created_at') ? 'ta.created_at' : 't.created_at';
        $completed = $sql(TaskStatus::COMPLETED);
        $inProgress = $sql(TaskStatus::IN_PROGRESS);
        $onHold = $sql(TaskStatus::ON_HOLD);
        $pendingApproval = $sql(TaskStatus::PENDING_APPROVAL);
        $now = Carbon::now()->toDateTimeString();
        $from = $fromdate . ' 00:00:00';
        $to = $todate . ' 23:59:59';

        $base = fn () => DB::table('task_assignments as ta')
            ->join('tasks as t', 't.id', '=', 'ta.task_id')
            ->whereIn('ta.user_id', $users->keys()->all())
            ->when($this->dukeHasColumn('tasks', 'deleted_at'), fn ($q) => $q->whereNull('t.deleted_at'))
            ->when($this->dukeHasColumn('task_assignments', 'deleted_at'), fn ($q) => $q->whereNull('ta.deleted_at'));

        // a task with several assignees counts once in the team totals, once for each assignee per employee
        $sums = "COUNT(DISTINCT CASE WHEN t.task_status IN ({$activeIn}) THEN t.id END) AS open,
            COUNT(DISTINCT CASE WHEN t.task_status IN ({$activeIn}) AND {$due} < ? THEN t.id END) AS overdue,
            COUNT(DISTINCT CASE WHEN t.task_status IN ({$activeIn}) AND DATE({$due}) = ? THEN t.id END) AS due_today,
            COUNT(DISTINCT CASE WHEN t.task_status = {$inProgress} THEN t.id END) AS in_progress,
            COUNT(DISTINCT CASE WHEN t.task_status = {$onHold} THEN t.id END) AS on_hold,
            COUNT(DISTINCT CASE WHEN t.task_status = {$pendingApproval} THEN t.id END) AS pending_approval,
            COUNT(DISTINCT CASE WHEN {$assignedAt} BETWEEN ? AND ? THEN t.id END) AS assigned,
            COUNT(DISTINCT CASE WHEN t.task_status = {$completed} AND {$done} BETWEEN ? AND ? THEN t.id END) AS completed,
            COUNT(DISTINCT CASE WHEN t.task_status = {$completed} AND {$done} BETWEEN ? AND ? AND {$due} IS NOT NULL THEN t.id END) AS completed_with_due,
            COUNT(DISTINCT CASE WHEN t.task_status = {$completed} AND {$done} BETWEEN ? AND ? AND {$due} IS NOT NULL AND {$done} <= {$due} THEN t.id END) AS on_time";
        $bindings = [$now, substr($now, 0, 10), $from, $to, $from, $to, $from, $to, $from, $to];
        $ints = fn ($row) => array_map('intval', (array) $row);

        $out['totals'] = array_merge($out['totals'], $ints($base()->selectRaw($sums, $bindings)->first()));

        // per employee
        $out['employees'] = $base()
            ->selectRaw('ta.user_id as uid, ' . $sums, $bindings)
            ->groupBy('ta.user_id')
            ->get()
            ->map(function ($r) use ($users, $ints) {
                $user = $users->get($r->uid);
                $row = $ints($r);
                unset($row['uid']);
                $name = trim((string) ($user->name ?? ''));
                return ['id' => (int) $r->uid, 'name' => $name !== '' ? $name : ('User #' . $r->uid), 'code' => trim((string) ($user->employee_codes ?? ''))] + $row;
            })
            ->filter(fn ($r) => $r['open'] + $r['pending_approval'] + $r['assigned'] + $r['completed'] > 0)
            ->sortBy([['overdue', 'desc'], ['open', 'desc'], ['completed', 'desc']])
            ->values();
        $out['totals']['employees_with_tasks'] = $out['employees']->count();
        $out['totals']['employees_overdue'] = $out['employees']->where('overdue', '>', 0)->count();

        return $out;
    }

    private function dukeEmptyEmployeeTasks(Request $request): array
    {
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zero = array_fill_keys(['open', 'overdue', 'due_today', 'in_progress', 'on_hold', 'pending_approval', 'assigned', 'completed', 'completed_with_due', 'on_time', 'employees_with_tasks', 'employees_overdue'], 0);

        return [
            'periodLabel' => $periodLabel,
            'filter' => compact('fromdate', 'todate'),
            'totals' => $zero,
            'employees' => [],
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Complaints tab (Duke complaint module)                             */
    /* ------------------------------------------------------------------ */

    /** Duke complaint statuses (complaints.complaint_status), as the Complaints page names them. */
    private function dukeComplaintStatuses(): array
    {
        return [0 => 'Open', 1 => 'Pending', 2 => 'Work Done', 6 => 'In Review', 3 => 'Completed', 4 => 'Closed', 5 => 'Rejected'];
    }

    /**
     * Complaints the viewer may see, same rule as the Complaints page: all-data users and CRM_Support see
     * every complaint, others the ones created by / assigned to their team. Zone = division of the creator.
     */
    private function dukeComplaintBase(?int $zoneId)
    {
        $q = DB::table('complaints as c')
            ->when($this->dukeHasColumn('complaints', 'deleted_at'), fn ($w) => $w->whereNull('c.deleted_at'));
        $viewer = Auth::user();
        $allData = $viewer && ((function_exists('userHasAllDataAccess') && userHasAllDataAccess($viewer)) || $viewer->hasRole('CRM_Support'));
        if ($viewer && !$allData) {
            $ids = array_values(array_unique(array_map('intval', array_merge(
                function_exists('getUsersReportingToAuth') ? (array) getUsersReportingToAuth($viewer->id) : [],
                [$viewer->id]
            ))));
            $hasCreator = $this->dukeHasColumn('complaints', 'created_by');
            $hasAssignee = $this->dukeHasColumn('complaints', 'assign_user');
            if (!$hasCreator && !$hasAssignee) {
                $q->whereRaw('1 = 0');
            } else {
                $q->where(function ($w) use ($ids, $hasCreator, $hasAssignee) {
                    if ($hasAssignee) {
                        $w->orWhereIn('c.assign_user', $ids);
                    }
                    if ($hasCreator) {
                        $w->orWhereIn('c.created_by', $ids);
                    }
                });
            }
        }
        if ($zoneId) {
            $this->dukeHasColumn('complaints', 'created_by') && $this->dukeHasColumn('users', 'division_id')
                ? $q->whereIn('c.created_by', fn ($s) => $s->select('id')->from('users')->where('division_id', $zoneId))
                : $q->whereRaw('1 = 0');
        }

        return $q;
    }

    /**
     * Complaints received in the period (complaint date): status split, resolution, trend, product category,
     * received through, dealers, employees who raised them, office actions and the oldest pending complaints.
     */
    private function dukeComplaintsData(Request $request): array
    {
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $out = $this->dukeEmptyComplaints($request);
        if (!$this->dukeHasTable('complaints')) {
            return $out;
        }
        $zoneId = $this->dukeZoneId($request);
        $col = fn (string $c) => $this->dukeHasColumn('complaints', $c);
        $st = $col('complaint_status') ? 'CAST(COALESCE(c.complaint_status, 0) AS SIGNED)' : '0';
        $day = $col('complaint_date') ? 'COALESCE(c.complaint_date, DATE(c.created_at))' : 'DATE(c.created_at)';
        $pending = "{$st} IN (0, 1, 2, 6)";
        $resolved = "{$st} IN (3, 4)";
        $rejected = "{$st} = 5";
        $splitSql = "SUM({$resolved}) as resolved, SUM({$pending}) as pending, SUM({$rejected}) as rejected";
        $base = fn () => $this->dukeComplaintBase($zoneId);
        $period = fn (?string $from = null, ?string $to = null) => $base()->whereRaw("{$day} BETWEEN ? AND ?", [$from ?? $fromdate, $to ?? $todate]);
        $ints = fn ($row) => array_map('intval', (array) $row);

        // summary of the period
        $sum = $ints($period()->selectRaw("COUNT(*) as received, SUM({$st} = 0) as open, SUM({$st} = 6) as in_review,
            SUM({$st} IN (1, 2)) as in_progress, {$splitSql}")->first());
        [$pFrom, $pTo, $pLabel] = $this->dukePreviousPeriod($request, $fromdate, $todate);
        $sum['previous'] = (int) $period($pFrom, $pTo)->count();
        $sum['previousLabel'] = $pLabel;

        // average days from registration to Completed / Closed (latest such timeline entry, else last update)
        $resolvedAt = 'c.updated_at';
        $avgQuery = $period()->whereRaw($resolved);
        if ($this->dukeHasTable('complaint_timelines')) {
            $avgQuery->leftJoinSub(
                DB::table('complaint_timelines')->whereIn('status', ['3', '4'])->groupBy('complaint_id')->selectRaw('complaint_id, MAX(created_at) as resolved_at'),
                'rt', 'rt.complaint_id', '=', 'c.id'
            );
            $resolvedAt = 'COALESCE(rt.resolved_at, c.updated_at)';
        }
        $hours = $avgQuery->selectRaw("AVG(GREATEST(TIMESTAMPDIFF(HOUR, c.created_at, {$resolvedAt}), 0)) as h")->value('h');
        $sum['avgResolutionDays'] = $hours !== null ? round((float) $hours / 24, 1) : null;

        // pending right now, whatever the complaint date
        $today = Carbon::today();
        $now = $base()->whereRaw($pending)
            ->selectRaw("COUNT(*) as n, MIN({$day}) as oldest, SUM({$day} < ?) as over7", [$today->copy()->subDays(7)->toDateString()])
            ->first();
        $sum['pendingNow'] = (int) ($now->n ?? 0);
        $sum['pendingOver7'] = (int) ($now->over7 ?? 0);
        $sum['oldestPendingDays'] = !empty($now->oldest) ? (int) Carbon::parse($now->oldest)->diffInDays($today) : 0;
        $out['summary'] = array_merge($out['summary'], $sum);

        $out['statusMix'] = collect([
            ['label' => 'Open', 'value' => $sum['open']],
            ['label' => 'In Review', 'value' => $sum['in_review']],
            ['label' => 'Pending / Work Done', 'value' => $sum['in_progress']],
            ['label' => 'Completed / Closed', 'value' => $sum['resolved']],
            ['label' => 'Rejected', 'value' => $sum['rejected']],
        ])->values();

        // trend: complaints received per day (up to ~2 months) or month, split by current status
        [$daily, $fmt] = $this->dukeGranularity($fromdate, $todate);
        $byBucket = $period()
            ->selectRaw("DATE_FORMAT({$day}, '{$fmt}') as b, COUNT(*) as received, {$splitSql}")
            ->groupBy('b')
            ->get()
            ->keyBy('b');
        $out['trend'] = $this->dukeBucketKeys($fromdate, $todate, $daily)->map(function ($label, $key) use ($byBucket, $ints) {
            $r = $byBucket->get($key);
            return ['label' => $label] + ($r ? array_diff_key($ints($r), ['b' => 1]) : ['received' => 0, 'resolved' => 0, 'pending' => 0, 'rejected' => 0]);
        })->values();
        $out['granularity'] = $daily ? 'day' : 'month';

        $groupRows = function (string $labelSql, int $limit) use ($period, $splitSql, $ints) {
            return $period()
                ->selectRaw("{$labelSql} as label, COUNT(*) as value, {$splitSql}")
                ->groupBy('label')
                ->orderByDesc('value')
                ->limit($limit)
                ->get()
                ->map(fn ($r) => ['label' => (string) $r->label] + array_diff_key($ints($r), ['label' => 1]))
                ->values();
        };
        if ($col('category')) {
            $out['categories'] = $groupRows("COALESCE(NULLIF(TRIM(c.category), ''), 'Not set')", 10);
        }
        if ($col('complaint_recieve_via')) {
            $out['receivedVia'] = $groupRows("COALESCE(NULLIF(TRIM(c.complaint_recieve_via), ''), 'Not set')", 8);
        }

        // dealers (party) and the employees who raised the complaints
        $hasCustomers = $this->dukeHasTable('customers');
        $dealerName = $hasCustomers
            ? "COALESCE(NULLIF(TRIM(MAX(cu.name)), ''), NULLIF(TRIM(CONCAT_WS(' ', MAX(cu.first_name), MAX(cu.last_name))), ''), CONCAT('Customer #', c.party_name))"
            : "CONCAT('Customer #', c.party_name)";
        if ($col('party_name')) {
            $out['dealers'] = $period()
                ->when($hasCustomers, fn ($q) => $q->leftJoin('customers as cu', 'cu.id', '=', 'c.party_name'))
                ->whereNotNull('c.party_name')
                ->selectRaw("c.party_name as id, {$dealerName} as name, COUNT(*) as value, {$splitSql}")
                ->groupBy('c.party_name')
                ->orderByDesc('value')
                ->limit(10)
                ->get()
                ->map(fn ($r) => ['name' => (string) $r->name] + array_diff_key($ints($r), ['name' => 1]))
                ->values();
        }
        if ($col('created_by')) {
            $out['employees'] = $period()
                ->leftJoin('users as u', 'u.id', '=', 'c.created_by')
                ->whereNotNull('c.created_by')
                ->selectRaw("c.created_by as id, MAX(u.name) as name, MAX(u.employee_codes) as code, COUNT(*) as value, {$splitSql}")
                ->groupBy('c.created_by')
                ->orderByDesc('value')
                ->limit(10)
                ->get()
                ->map(fn ($r) => ['name' => trim((string) $r->name) ?: ('User #' . $r->id), 'code' => trim((string) $r->code)] + array_diff_key($ints($r), ['name' => 1, 'code' => 1]))
                ->values();
        }

        // office action taken on the period's complaints
        if ($this->dukeHasTable('complaint_office_actions')) {
            $oaCol = fn (string $c) => $this->dukeHasColumn('complaint_office_actions', $c) ? "SUM(oa.{$c} = 'Yes')" : '0';
            $oaReplacement = $oaCol('replacement');
            $oaMaterial = $oaCol('material_provided');
            $oaEngineer = $oaCol('service_engineer_provided');
            $out['officeActions'] = array_merge($out['officeActions'], $ints($period()
                ->join('complaint_office_actions as oa', 'oa.complaint_id', '=', 'c.id')
                ->selectRaw("COUNT(DISTINCT c.id) as withAction, {$oaReplacement} as replacement, {$oaMaterial} as material, {$oaEngineer} as engineer")
                ->first()));
        }

        // oldest pending complaints first
        $names = $this->dukeComplaintStatuses();
        $hasShow = \Illuminate\Support\Facades\Route::has('complaints.show');
        $out['oldestPending'] = $base()
            ->whereRaw($pending)
            ->when($hasCustomers && $col('party_name'), fn ($q) => $q->leftJoin('customers as cu', 'cu.id', '=', 'c.party_name'))
            ->when($col('created_by'), fn ($q) => $q->leftJoin('users as u', 'u.id', '=', 'c.created_by'))
            ->selectRaw("c.id, {$day} as d, {$st} as st, "
                . ($col('complaint_number') ? 'c.complaint_number' : 'NULL') . ' as num, '
                . ($col('category') ? 'c.category' : 'NULL') . ' as category, '
                . ($hasCustomers && $col('party_name') ? "COALESCE(NULLIF(TRIM(cu.name), ''), NULLIF(TRIM(CONCAT_WS(' ', cu.first_name, cu.last_name)), ''))" : 'NULL') . ' as dealer, '
                . ($col('created_by') ? 'u.name' : 'NULL') . ' as raised_by')
            ->orderByRaw("{$day} asc")
            ->orderBy('c.id')
            ->limit(8)
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'number' => trim((string) $r->num) ?: ('#' . $r->id),
                'date' => $r->d ? Carbon::parse($r->d)->format('d M Y') : '',
                'ageDays' => $r->d ? (int) Carbon::parse($r->d)->diffInDays($today) : 0,
                'status' => $names[(int) $r->st] ?? 'Open',
                'category' => trim((string) $r->category),
                'dealer' => trim((string) $r->dealer),
                'raisedBy' => trim((string) $r->raised_by),
                'url' => $hasShow ? route('complaints.show', $r->id) : null,
            ])
            ->values();

        return $out;
    }

    private function dukeEmptyComplaints(Request $request): array
    {
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        [$daily] = $this->dukeGranularity($fromdate, $todate);

        return [
            'periodLabel' => $periodLabel,
            'filter' => compact('fromdate', 'todate'),
            'granularity' => $daily ? 'day' : 'month',
            'summary' => [
                'received' => 0, 'open' => 0, 'in_review' => 0, 'in_progress' => 0, 'resolved' => 0, 'pending' => 0, 'rejected' => 0,
                'previous' => 0, 'previousLabel' => '', 'avgResolutionDays' => null, 'pendingNow' => 0, 'pendingOver7' => 0, 'oldestPendingDays' => 0,
            ],
            'statusMix' => [],
            'trend' => $this->dukeBucketKeys($fromdate, $todate, $daily)
                ->map(fn ($label) => ['label' => $label, 'received' => 0, 'resolved' => 0, 'pending' => 0, 'rejected' => 0])->values(),
            'categories' => [],
            'receivedVia' => [],
            'dealers' => [],
            'employees' => [],
            'officeActions' => ['withAction' => 0, 'replacement' => 0, 'material' => 0, 'engineer' => 0],
            'oldestPending' => [],
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Period / zone / scope                                              */
    /* ------------------------------------------------------------------ */

    private function dukePeriod(Request $request): array
    {
        $type = strtoupper((string) $request->input('filterType', 'MTD'));
        $today = Carbon::today();

        if ($type === 'YTD') {
            $currentFy = $today->month >= 4 ? $today->year : $today->year - 1;
            $fyStartYear = (int) $request->input('fy', $currentFy);
            if ($fyStartYear < 2000 || $fyStartYear > $currentFy) {
                $fyStartYear = $currentFy;
            }
            $fyName = 'FY ' . substr((string) $fyStartYear, -2) . '-' . substr((string) ($fyStartYear + 1), -2);
            $from = Carbon::create($fyStartYear, 4, 1);
            if ($fyStartYear < $currentFy) {
                $to = Carbon::create($fyStartYear + 1, 3, 31);
                return [$from->toDateString(), $to->toDateString(), $fyName . ' (Apr ' . $fyStartYear . ' - Mar ' . ($fyStartYear + 1) . ')'];
            }
            return [$from->toDateString(), $today->toDateString(), $fyName . ' YTD (Apr ' . $fyStartYear . ' - ' . $today->format('M Y') . ')'];
        }

        if ($type === 'CUSTOM' && $request->filled('fromDate') && $request->filled('toDate')) {
            try {
                $from = Carbon::parse($request->input('fromDate'));
                $to = Carbon::parse($request->input('toDate'));
                if ($from->gt($to)) {
                    [$from, $to] = [$to, $from];
                }
                return [$from->toDateString(), $to->toDateString(), $from->format('d M Y') . ' - ' . $to->format('d M Y')];
            } catch (\Throwable $e) {
                // falls back to MTD
            }
        }

        return [$today->copy()->startOfMonth()->toDateString(), $today->toDateString(), 'MTD ' . $today->format('M Y')];
    }

    /** Comparable earlier period: MTD -> same dates last month, YTD -> last FY, custom -> same-length range before. */
    private function dukePreviousPeriod(Request $request, string $fromdate, string $todate): array
    {
        $type = strtoupper((string) $request->input('filterType', 'MTD'));
        $from = Carbon::parse($fromdate);
        $to = Carbon::parse($todate);

        if ($type === 'YTD') {
            [$pFrom, $pTo] = [$from->copy()->subYearNoOverflow(), $to->copy()->subYearNoOverflow()];
        } elseif ($type !== 'CUSTOM' || ($from->day === 1 && $to->isSameDay($to->copy()->endOfMonth()))) {
            $months = $type !== 'CUSTOM' ? 1 : max(1, (int) round(abs($from->diffInMonths($to->copy()->addDay()))));
            $pFrom = $from->copy()->subMonthsNoOverflow($months);
            $pTo = $type !== 'CUSTOM' ? $to->copy()->subMonthsNoOverflow($months) : $from->copy()->subDay();
        } else {
            $days = $from->diffInDays($to) + 1;
            $pTo = $from->copy()->subDay();
            $pFrom = $pTo->copy()->subDays($days - 1);
        }

        return [$pFrom->toDateString(), $pTo->toDateString(), $this->dukeRangeLabel($pFrom, $pTo)];
    }

    private function dukeRangeLabel(Carbon $from, Carbon $to): string
    {
        return $from->isSameDay($to)
            ? $from->format('d M Y')
            : $from->format($from->year === $to->year ? 'd M' : 'd M Y') . ' - ' . $to->format('d M Y');
    }

    private function dukeZoneId(Request $request): ?int
    {
        $zoneId = $request->input('zoneId');

        return is_numeric($zoneId) && (int) $zoneId > 0 ? (int) $zoneId : null;
    }

    private function dukeZoneName(?int $zoneId): ?string
    {
        return $zoneId ? DB::table('divisions')->where('id', $zoneId)->value('division_name') : null;
    }

    /** Active zones (divisions) the viewer may see, optionally only one. */
    private function dukeZones(?int $zoneId)
    {
        $scopeZoneIds = $this->dukeScopeZoneIds();

        return DB::table('divisions')
            ->where('active', 'Y')
            ->when($this->dukeHasColumn('divisions', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
            ->when($zoneId, fn ($query) => $query->where('id', $zoneId))
            ->when($scopeZoneIds !== null, fn ($query) => $query->whereIn('id', $scopeZoneIds))
            ->orderBy('division_name')
            ->get(['id', 'division_name']);
    }

    /** Roles that see the whole company; everyone else only sees their reporting hierarchy. */
    private function dukeFullAccessRoles(): array
    {
        return [
            'superadmin', 'Admin', 'subAdmin', 'CRM', 'HR_Admin', 'HO_Account', 'Sub_Support',
            'Service Admin', 'All Customers', 'Sub billing', 'Sales Admin', 'Marketing_Admin',
            'MIS_ADMIN', 'Data_Crm',
        ];
    }

    /** null = no restriction; otherwise the user ids (self + reporting hierarchy) the viewer may see. */
    private function dukeScopeUserIds(): ?array
    {
        if (!$this->dukeScopeResolved) {
            $this->dukeScopeResolved = true;
            $user = Auth::user();
            if ($user && !$user->hasAnyRole($this->dukeFullAccessRoles())) {
                $ids = function_exists('getUsersReportingToAuth') ? (array) getUsersReportingToAuth($user->id) : [];
                $this->dukeScopeIds = array_values(array_unique(array_map('intval', $ids))) ?: [(int) $user->id];
            }
        }

        return $this->dukeScopeIds;
    }

    private function dukeScopeUsers()
    {
        $ids = $this->dukeScopeUserIds();
        if ($ids === null) {
            return null;
        }
        if ($this->dukeScopeUserRows === null) {
            $this->dukeScopeUserRows = DB::table('users')->whereIn('id', $ids)->get(['id', 'name', 'employee_codes', 'division_id'])->all();
        }

        return collect($this->dukeScopeUserRows);
    }

    /** Zones (divisions) of the scoped users. */
    private function dukeScopeZoneIds(): ?array
    {
        $users = $this->dukeScopeUsers();

        return $users === null ? null : $users->pluck('division_id')->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
    }

    /* ------------------------------------------------------------------ */
    /*  Bases                                                              */
    /* ------------------------------------------------------------------ */

    private function dukeOrderDetailsBase(string $fromdate, string $todate, ?int $zoneId = null)
    {
        $query = DB::table('order_details as od')
            ->join('orders as o', 'o.id', '=', 'od.order_id')
            ->whereBetween('o.order_date', [$fromdate, $todate])
            ->whereNull('o.deleted_at');
        if ($zoneId) {
            $query->join('users as zu', 'zu.id', '=', 'o.created_by')->where('zu.division_id', $zoneId);
        }
        if (($scopeIds = $this->dukeScopeUserIds()) !== null) {
            $query->whereIn('o.created_by', $scopeIds);
        }

        return $query;
    }

    /**
     * primary_sales with the column names the dashboard works with:
     * id, invoiceno, invoice_date, net_amount, quantity, dealer_code, dealer, state, city, branch, final_branch,
     * division, item_code, item_description, product_id, material_group_1 (segment), material_group_desc (type),
     * emp_code, sales_person. Columns Duke does not have come back as NULL / ''.
     */
    private function dukePrimarySource(?string $from = null, ?string $to = null)
    {
        if (!$this->dukeHasTable('primary_sales')) {
            // no primary sales table: an empty result with the same columns
            return DB::query()->fromSub(DB::query()->selectRaw("NULL as id, '' as invoiceno, NULL as invoice_date, 0 as net_amount, 0 as quantity, '' as dealer_code, '' as dealer, '' as state, '' as city, '' as branch, '' as final_branch, '' as division, '' as item_code, '' as item_description, NULL as product_id, '' as material_group_1, '' as material_group_desc, NULL as emp_code, '' as sales_person")->from(DB::raw('dual'))->whereRaw('1 = 0'), 'primary_sales');
        }

        $has = fn (string $column) => $this->dukeHasColumn('primary_sales', $column);
        $text = fn (string $column) => $has($column) ? "NULLIF(TRIM(ps.{$column}), '')" : 'NULL';
        $first = function (array $parts, string $fallback = "''") {
            $parts = array_values(array_filter($parts, fn ($p) => $p !== 'NULL'));
            $parts[] = $fallback;
            return count($parts) > 1 ? 'COALESCE(' . implode(', ', $parts) . ')' : $parts[0];
        };

        $dealerCode = $first([$text('bp_code'), $has('customer_id') ? 'CAST(ps.customer_id AS CHAR)' : 'NULL', $text('dealer')]);
        $itemCode = $first([$text('sap_code'), $text('item_no'), $text('product_name')]);

        $query = DB::table('primary_sales as ps')->selectRaw(implode(",\n", [
            'ps.id as id',
            $first([$text('invoiceno')]) . ' as invoiceno',
            'ps.invoice_date as invoice_date',
            ($has('net_amount') ? 'ps.net_amount' : '0') . ' as net_amount',
            ($has('quantity') ? 'ps.quantity' : '0') . ' as quantity',
            "{$dealerCode} as dealer_code",
            $first([$text('dealer')]) . ' as dealer',
            $first([$text('state')]) . ' as state',
            $first([$text('city')]) . ' as city',
            $first([$text('branch')]) . ' as branch',
            $first([$text('final_branch')]) . ' as final_branch',
            $first([$text('division')]) . ' as division',
            "{$itemCode} as item_code",
            $first([$text('product_name'), $text('model_name')]) . ' as item_description',
            ($has('product_id') ? 'ps.product_id' : 'NULL') . ' as product_id',
            $first([$text('new_group'), $text('group_name'), $text('new_group_name')]) . ' as material_group_1',
            $first([$text('itm_group_name'), $text('new_group_name'), $text('group_name')]) . ' as material_group_desc',
            ($has('emp_code') ? "NULLIF(TRIM(ps.emp_code), '')" : 'NULL') . ' as emp_code',
            $first([$text('sales_person')]) . ' as sales_person',
        ]));
        if ($from !== null && $to !== null) {
            $query->whereBetween('ps.invoice_date', [$from, $to]);
        }

        return DB::query()->fromSub($query, 'primary_sales');
    }

    private function dukePrimarySalesBase(string $fromdate, string $todate, ?string $zoneName = null)
    {
        $query = $this->dukePrimarySource($fromdate, $todate)->whereBetween('invoice_date', [$fromdate, $todate]);
        if ($zoneName) {
            $query->where('division', $zoneName);
        }

        return $this->dukeApplyPrimaryScope($query);
    }

    /** Restricts a primary_sales query to rows of the scoped users (emp_code, else sales_person name). */
    private function dukeApplyPrimaryScope($query)
    {
        $users = $this->dukeScopeUsers();
        if ($users === null) {
            return $query;
        }
        $codes = $users->pluck('employee_codes')->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();
        $names = $users->pluck('name')->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();
        $query->where(function ($sub) use ($codes, $names) {
            $sub->whereRaw('1 = 0');
            if (!empty($codes)) {
                $sub->orWhereIn('emp_code', $codes);
            }
            if (!empty($names)) {
                $sub->orWhereIn('sales_person', $names);
            }
        });

        return $query;
    }

    /* ------------------------------------------------------------------ */
    /*  Targets (stored in lakh)                                           */
    /* ------------------------------------------------------------------ */

    private function dukeLakhToRupees(float $target): float
    {
        return $target * 100000;
    }

    /** Secondary target of a period / zone: sales_targets, else salestargetusers, else branchwise_targets. */
    private function dukeTargetTotal(string $fromdate, string $todate, ?int $zoneId = null): float
    {
        $target = 0.0;
        if ($this->dukeHasTable('sales_targets')) {
            $query = DB::table('sales_targets')
                ->whereDate('sales_targets.startdate', '<=', $todate)
                ->where(fn ($q) => $q->whereNull('sales_targets.enddate')->orWhereDate('sales_targets.enddate', '>=', $fromdate))
                ->when($this->dukeHasColumn('sales_targets', 'deleted_at'), fn ($q) => $q->whereNull('sales_targets.deleted_at'));
            if ($zoneId) {
                $query->join('users as tu', 'tu.id', '=', 'sales_targets.userid')->where('tu.division_id', $zoneId);
            }
            if (($scopeIds = $this->dukeScopeUserIds()) !== null) {
                $query->whereIn('sales_targets.userid', $scopeIds);
            }
            $target = $this->dukeLakhToRupees((float) $query->sum('sales_targets.amount'));
        }
        if ($target <= 0 && $this->dukeHasTable('salestargetusers')) {
            $target = $this->dukeUserTargetTotal($fromdate, $todate, $zoneId, 'secondary');
        }
        if ($target <= 0 && $this->dukeHasTable('branchwise_targets')) {
            $target = $this->dukeBranchwiseTargetTotal($fromdate, $todate, $zoneId, 'secondary');
        }

        return $target;
    }

    /** Primary target of a period / zone: salestargetusers (type primary), else branchwise_targets (type primary). */
    private function dukePrimaryTargetTotal(string $fromdate, string $todate, ?int $zoneId = null): float
    {
        $target = 0.0;
        if ($this->dukeHasTable('salestargetusers')) {
            $target = $this->dukeUserTargetTotal($fromdate, $todate, $zoneId, 'primary');
        }
        if ($target <= 0 && $this->dukeHasTable('branchwise_targets')) {
            $target = $this->dukeBranchwiseTargetTotal($fromdate, $todate, $zoneId, 'primary');
        }

        return $target;
    }

    /**
     * salestargetusers total for one type. A table without a type column only holds secondary targets.
     */
    private function dukeUserTargetTotal(string $fromdate, string $todate, ?int $zoneId, string $type): float
    {
        $table = 'salestargetusers';
        $query = DB::table($table);
        if (!$this->dukeWhereTargetType($query, $table, $type)) {
            return 0.0;
        }
        if ($zoneId) {
            $userColumn = $this->dukeTargetUserColumn($table);
            if (!$userColumn) {
                return 0.0;
            }
            $query->join('users as tu', 'tu.id', '=', "{$table}.{$userColumn}")->where('tu.division_id', $zoneId);
        }
        $this->dukeWhereTargetPeriod($query, $table, $fromdate, $todate);
        if (!$this->dukeApplyTargetUserScope($query, $table)) {
            return 0.0;
        }

        return $this->dukeLakhToRupees((float) $query->sum("{$table}.target"));
    }

    private function dukeBranchwiseTargetTotal(string $fromdate, string $todate, ?int $zoneId, string $type): float
    {
        $table = 'branchwise_targets';
        $query = DB::table($table);
        if (!$this->dukeWhereTargetType($query, $table, $type)) {
            return 0.0;
        }
        if ($zoneId) {
            $zoneName = $this->dukeZoneName($zoneId);
            $hasDivId = $this->dukeHasColumn($table, 'div_id');
            $hasDivName = $this->dukeHasColumn($table, 'division_name');
            if (!$hasDivId && !$hasDivName) {
                return 0.0;
            }
            $query->where(function ($zone) use ($zoneId, $zoneName, $hasDivId, $hasDivName) {
                if ($hasDivId) {
                    $zone->orWhere('div_id', $zoneId);
                }
                if ($hasDivName && $zoneName) {
                    $zone->orWhere('division_name', $zoneName);
                }
            });
        }
        if (!$this->dukeApplyTargetUserScope($query, $table)) {
            return 0.0;
        }
        $this->dukeWhereTargetPeriod($query, $table, $fromdate, $todate);

        $target = $this->dukeHasColumn($table, 'target') ? (float) (clone $query)->sum('target') : 0.0;
        if ($target <= 0 && $this->dukeHasColumn($table, 'amount')) {
            $target = (float) $query->sum('amount');
        }

        return $this->dukeLakhToRupees($target);
    }

    /** Applies the target type; false when the table cannot hold this type (untyped tables only hold secondary). */
    private function dukeWhereTargetType($query, string $table, string $type): bool
    {
        if (!$this->dukeHasColumn($table, 'type')) {
            return $type === 'secondary';
        }
        if ($type === 'primary') {
            $query->where("{$table}.type", 'primary');
        } else {
            $query->where(fn ($q) => $q->where("{$table}.type", 'secondary')->orWhereNull("{$table}.type")->orWhere("{$table}.type", ''));
        }

        return true;
    }

    private function dukeTargetUserColumn(string $table): ?string
    {
        return $this->dukeHasColumn($table, 'user_id') ? 'user_id' : ($this->dukeHasColumn($table, 'userid') ? 'userid' : null);
    }

    /** Limits a target table to the scoped users; false when scoped and the table has no user column. */
    private function dukeApplyTargetUserScope($query, string $table): bool
    {
        $scopeIds = $this->dukeScopeUserIds();
        if ($scopeIds === null) {
            return true;
        }
        $column = $this->dukeTargetUserColumn($table);
        if (!$column) {
            return false;
        }
        $query->whereIn("{$table}.{$column}", $scopeIds);

        return true;
    }

    /** Limits a target table to exactly the months of the period, each month with its own year. */
    private function dukeWhereTargetPeriod($query, string $table, string $fromdate, string $todate): void
    {
        $hasMonth = $this->dukeHasColumn($table, 'month');
        $hasYear = $this->dukeHasColumn($table, 'year');
        $months = $this->dukeMonthlyBuckets($fromdate, $todate)
            ->map(fn ($bucket) => Carbon::parse($bucket['from'])->startOfMonth())
            ->unique(fn ($date) => $date->format('Y-m'));
        $monthValues = fn (Carbon $date) => [$date->format('M'), $date->format('F'), $date->format('m'), $date->format('n')];

        if (!$hasMonth && !$hasYear) {
            return;
        }
        if (!$hasYear) {
            $query->whereIn("{$table}.month", $months->flatMap($monthValues)->unique()->values()->all());
            return;
        }
        if (!$hasMonth) {
            $query->whereIn(DB::raw("YEAR({$table}.year)"), $months->map(fn ($d) => $d->year)->unique()->values()->all());
            return;
        }
        $query->where(function ($period) use ($months, $table, $monthValues) {
            foreach ($months as $date) {
                $period->orWhere(fn ($month) => $month->whereIn("{$table}.month", $monthValues($date))->whereRaw("YEAR({$table}.year) = ?", [$date->year]));
            }
        });
    }

    /** Employee targets (rupees) per user for one type. */
    private function dukeEmployeeTargetsByUser(string $fromdate, string $todate, array $userIds, string $type = 'secondary'): array
    {
        $targets = [];
        if (empty($userIds)) {
            return $targets;
        }
        $add = function ($rows) use (&$targets) {
            foreach ($rows as $userId => $amount) {
                $targets[$userId] = ($targets[$userId] ?? 0) + $this->dukeLakhToRupees((float) $amount);
            }
        };

        if ($type === 'secondary' && $this->dukeHasTable('sales_targets')) {
            $add(DB::table('sales_targets')
                ->whereIn('userid', $userIds)
                ->whereBetween(DB::raw('DATE(startdate)'), [$fromdate, $todate])
                ->when($this->dukeHasColumn('sales_targets', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->groupBy('userid')
                ->selectRaw('userid as uid, SUM(amount) as total')
                ->pluck('total', 'uid'));
        }
        foreach (['salestargetusers', 'branchwise_targets'] as $table) {
            $userColumn = $this->dukeHasTable($table) ? $this->dukeTargetUserColumn($table) : null;
            if (!$userColumn) {
                continue;
            }
            $query = DB::table($table)->whereIn($userColumn, $userIds);
            if ($this->dukeWhereTargetType($query, $table, $type)) {
                $this->dukeWhereTargetPeriod($query, $table, $fromdate, $todate);
                $add($query->groupBy($userColumn)->selectRaw("{$userColumn} as uid, SUM(target) as total")->pluck('total', 'uid'));
            }
        }

        return $targets;
    }

    /** Primary achievement per employee: emp_code when the user has one, else sales_person = name. */
    private function dukePrimaryAchievementByUser(string $fromdate, string $todate, $users): array
    {
        $norm = fn ($value) => mb_strtolower(trim((string) $value));
        $usesCode = fn ($user) => !empty(trim((string) $user->employee_codes));
        $sumBy = function (string $column, array $values) use ($fromdate, $todate, $norm) {
            $totals = [];
            if (empty($values)) {
                return $totals;
            }
            $rows = $this->dukePrimarySalesBase($fromdate, $todate)
                ->whereIn($column, $values)
                ->selectRaw("{$column} as k, SUM(net_amount) as total")
                ->groupBy($column)
                ->get();
            foreach ($rows as $row) {
                $key = $norm($row->k);
                $totals[$key] = ($totals[$key] ?? 0) + (float) $row->total;
            }
            return $totals;
        };

        $byCode = $sumBy('emp_code', $users->filter($usesCode)->map(fn ($u) => trim((string) $u->employee_codes))->unique()->values()->all());
        $byPerson = $sumBy('sales_person', $users->reject($usesCode)->filter(fn ($u) => !empty($u->name))->pluck('name')->unique()->values()->all());

        $result = [];
        foreach ($users as $user) {
            if ($usesCode($user)) {
                $result[$user->id] = $byCode[$norm($user->employee_codes)] ?? 0.0;
            } elseif (!empty($user->name)) {
                $result[$user->id] = $byPerson[$norm($user->name)] ?? 0.0;
            } else {
                $result[$user->id] = 0.0;
            }
        }

        return $result;
    }

    /* ------------------------------------------------------------------ */
    /*  Series helpers                                                     */
    /* ------------------------------------------------------------------ */

    private function dukeSecondaryMonthly(string $fromdate, string $todate, ?int $zoneId = null): array
    {
        return $this->dukeOrderDetailsBase($fromdate, $todate, $zoneId)
            ->selectRaw("DATE_FORMAT(o.order_date, '%Y-%m') as ym, SUM(od.line_total) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym')
            ->map(fn ($value) => (float) $value)
            ->all();
    }

    private function dukePrimaryMonthly(string $fromdate, string $todate, ?string $zoneName = null): array
    {
        return $this->dukePrimarySalesBase($fromdate, $todate, $zoneName)
            ->selectRaw("DATE_FORMAT(invoice_date, '%Y-%m') as ym, SUM(net_amount) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym')
            ->map(fn ($value) => (float) $value)
            ->all();
    }

    /** Monthly series of the last three financial years from one per-month map. */
    private function dukeYoySeries(string $todate, callable $monthly)
    {
        $to = Carbon::parse($todate);
        $currentFyStart = $to->month >= 4 ? $to->year : $to->year - 1;
        $values = $monthly(
            Carbon::create($currentFyStart - 2, 4, 1)->toDateString(),
            Carbon::create($currentFyStart + 1, 3, 31)->toDateString()
        );

        return collect([2, 1, 0])->map(function ($yearsBack) use ($currentFyStart, $values) {
            $fyStartYear = $currentFyStart - $yearsBack;
            return [
                'label' => 'FY ' . substr((string) $fyStartYear, -2) . '-' . substr((string) ($fyStartYear + 1), -2),
                'data' => $this->dukeMonthlyBuckets(Carbon::create($fyStartYear, 4, 1)->toDateString(), Carbon::create($fyStartYear + 1, 3, 31)->toDateString())
                    ->map(fn ($bucket) => ['label' => $bucket['label'], 'value' => $values[substr($bucket['from'], 0, 7)] ?? 0.0])
                    ->values(),
            ];
        })->values();
    }

    private function dukeMonthlyBuckets(string $fromdate, string $todate)
    {
        $start = Carbon::parse($fromdate)->startOfMonth();
        $end = Carbon::parse($todate)->endOfMonth();
        $buckets = collect();
        while ($start->lte($end)) {
            $buckets->push([
                'label' => $start->format('M y'),
                'from' => $start->copy()->max(Carbon::parse($fromdate))->toDateString(),
                'to' => $start->copy()->endOfMonth()->min(Carbon::parse($todate))->toDateString(),
            ]);
            $start->addMonth();
        }

        return $buckets;
    }

    /** [daily?, DATE_FORMAT pattern]: day-wise up to 62 days, else month-wise. */
    private function dukeGranularity(string $fromdate, string $todate): array
    {
        $daily = Carbon::parse($fromdate)->diffInDays(Carbon::parse($todate)) < 62;

        return [$daily, $daily ? '%Y-%m-%d' : '%Y-%m'];
    }

    /** Bucket keys (Y-m-d or Y-m) => label for a trend chart. */
    private function dukeBucketKeys(string $fromdate, string $todate, bool $daily)
    {
        $keys = collect();
        if ($daily) {
            for ($d = Carbon::parse($fromdate); $d->lte(Carbon::parse($todate)); $d->addDay()) {
                $keys->put($d->format('Y-m-d'), $d->format('d M'));
            }
        } else {
            foreach ($this->dukeMonthlyBuckets($fromdate, $todate) as $b) {
                $keys->put(substr($b['from'], 0, 7), $b['label']);
            }
        }

        return $keys;
    }

    /** Trend points from grouped rows (keyed by bucket); $map turns a row (or null) into the point figures. */
    private function dukeTrendPoints(string $fromdate, string $todate, bool $daily, callable $map, $rows)
    {
        return $this->dukeBucketKeys($fromdate, $todate, $daily)
            ->map(fn ($label, $key) => ['label' => $label] + $map($rows[$key] ?? null))
            ->values();
    }

    private function dukeTrendSummary($points): array
    {
        $total = (float) $points->sum('value');
        $peak = $points->sortByDesc('value')->first();

        return [
            'value' => $total,
            'average' => $points->count() ? round($total / $points->count(), 2) : 0,
            'peakLabel' => $peak && $peak['value'] > 0 ? $peak['label'] : null,
            'peakValue' => $peak['value'] ?? 0,
        ];
    }

    private function dukeLike(string $term): string
    {
        return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';
    }

    /* ------------------------------------------------------------------ */
    /*  Empty payloads (shown as 0 / "No data" when something fails)      */
    /* ------------------------------------------------------------------ */

    private function dukeEmptyYoy(string $todate)
    {
        return $this->dukeYoySeries($todate, fn () => []);
    }

    private function dukeEmptySecondary(Request $request): array
    {
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zoneId = $this->dukeZoneId($request);
        $monthly = $this->dukeMonthlyBuckets($fromdate, $todate);

        return [
            'periodLabel' => $periodLabel,
            'source' => 'orders + order_details.line_total',
            'topState' => null,
            'filter' => compact('fromdate', 'todate', 'zoneId'),
            'kpis' => ['totalRegistrations' => 0, 'activeCustomers' => 0, 'secondarySalesAchievement' => 0, 'secondarySalesTarget' => 0, 'overallAchievementPercent' => 0],
            'customerBreakdown' => $this->dukeCustomerBreakdown(collect(), collect()),
            'charts' => [
                'topCustomers' => [],
                'salesVsTarget' => [],
                'salesTrend' => $monthly->map(fn ($b) => ['label' => $b['label'], 'value' => 0])->values(),
                'yoyGrowth' => $this->dukeEmptyYoy($todate),
                'regionWiseSales' => [],
                'stateWiseSales' => [],
                'stateWisePrevLabel' => $this->dukePreviousPeriod($request, $fromdate, $todate)[2],
            ],
        ];
    }

    private function dukeEmptyPrimary(Request $request): array
    {
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zoneId = $this->dukeZoneId($request);
        $monthly = $this->dukeMonthlyBuckets($fromdate, $todate);
        $ly = [Carbon::parse($fromdate)->subYearNoOverflow(), Carbon::parse($todate)->subYearNoOverflow()];

        return [
            'periodLabel' => $periodLabel,
            'source' => 'primary_sales.net_amount',
            'filter' => compact('fromdate', 'todate', 'zoneId'),
            'topDistributor' => null,
            'topState' => null,
            'kpis' => [
                'primarySalesAchievement' => 0, 'primarySalesTarget' => 0, 'overallAchievementPercent' => 0,
                'totalQuantity' => 0, 'totalInvoices' => 0, 'lastYearSales' => 0, 'lastYearQty' => 0, 'lastYearInvoices' => 0,
                'lastYearLabel' => $this->dukeRangeLabel($ly[0], $ly[1]), 'growthPercent' => null,
            ],
            'charts' => [
                'stateWiseSales' => [],
                'stateWisePrevLabel' => $this->dukePreviousPeriod($request, $fromdate, $todate)[2],
                'topDealers' => [],
                'salesVsTarget' => $monthly->map(fn ($b) => ['label' => $b['label'], 'achievement' => 0, 'target' => 0])->values(),
                'salesTrend' => $monthly->map(fn ($b) => ['label' => $b['label'], 'value' => 0])->values(),
                'yoyGrowth' => $this->dukeEmptyYoy($todate),
                'regionWiseSales' => [],
            ],
        ];
    }

    private function dukeEmptyProduct(Request $request, string $source): array
    {
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zoneId = $this->dukeZoneId($request);

        return $this->dukeProductPayload($periodLabel, $source, compact('fromdate', 'todate', 'zoneId'), [
            'productSales' => 0, 'totalQuantity' => 0, 'productsSold' => 0, 'catalogProducts' => 0, 'segments' => 0, 'topSegment' => null,
            'npdSales' => 0, 'npdQuantity' => 0, 'npdSkusSold' => 0, 'npdCatalog' => 0,
        ], [
            'topProducts' => [], 'topProductsByQty' => [], 'topNpdByValue' => [], 'topNpdByQty' => [], 'bottomNpdByValue' => [], 'bottomNpdByQty' => [],
            'slowMovingProducts' => [], 'segmentWiseSales' => [], 'typeWiseSales' => [], 'topSkuTrend' => [], 'topSkuLabels' => [],
        ]);
    }

    private function dukeEmptyEmployees(Request $request): array
    {
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        $zoneId = $this->dukeZoneId($request);

        return [
            'periodLabel' => $periodLabel,
            'source' => 'users + attendances + orders/order_details + primary_sales + check_in',
            'filter' => compact('fromdate', 'todate', 'zoneId'),
            'kpis' => ['totalEmployees' => 0, 'todayOnMarket' => 0, 'todayOnLeave' => 0, 'misPunch' => 0],
            'summary' => [
                'totalOrderQty' => 0, 'totalOrderValue' => 0, 'secondaryValue' => 0, 'secondaryTarget' => 0, 'primaryValue' => 0,
                'secondaryQty' => 0, 'primaryQty' => 0, 'secondaryCustomers' => 0, 'primaryCustomers' => 0, 'primaryTarget' => 0, 'uniqueActiveCustomers' => 0,
            ],
            'charts' => [
                'employeeTargetVsAchievement' => [],
                'employeeTargetVsAchievementPrimary' => [],
                'visits' => $this->dukeVisitStats($fromdate, $todate, []),
            ],
        ];
    }

    private function dukeEmptyEmployeeVisits(Request $request): array
    {
        [$fromdate, $todate, $label] = $this->dukeVisitRange($request);

        return ['periodLabel' => $label, 'filter' => compact('fromdate', 'todate'), 'types' => array_keys($this->dukeVisitTypes()), 'typeLabels' => $this->dukeVisitTypes(), 'employees' => []];
    }

    /** A trend with every point at 0 (extra point keys via $pointExtra). */
    private function dukeEmptyTrend(Request $request, array $item, array $summaryExtra, array $pointExtra = []): array
    {
        [$fromdate, $todate, $periodLabel] = $this->dukePeriod($request);
        [$daily] = $this->dukeGranularity($fromdate, $todate);
        $points = $this->dukeBucketKeys($fromdate, $todate, $daily)
            ->map(fn ($label) => ['label' => $label, 'value' => 0, 'qty' => 0, 'orders' => 0] + $pointExtra)
            ->values();

        return [
            'periodLabel' => $periodLabel,
            'granularity' => $daily ? 'day' : 'month',
            'item' => $item,
            'points' => $points,
            'summary' => ['value' => 0, 'average' => 0, 'peakLabel' => null, 'peakValue' => 0] + $summaryExtra,
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Caching / safety / schema                                          */
    /* ------------------------------------------------------------------ */

    /**
     * Cached per endpoint + filter (+ viewer for team-scoped roles) for a few minutes; ?refresh=1 rebuilds.
     * A failing query is logged and answered with the empty payload (0 / "No data"), never cached.
     */
    private function dukeCachedJson(Request $request, string $name, int $ttlSeconds, \Closure $build, \Closure $empty)
    {
        $params = [
            'filterType' => strtoupper((string) $request->input('filterType', 'MTD')),
            'fromDate' => (string) $request->input('fromDate', ''),
            'toDate' => (string) $request->input('toDate', ''),
            'zoneId' => (string) $request->input('zoneId', ''),
            'fy' => (string) $request->input('fy', ''),
        ];
        $params['scope'] = $this->dukeScopeUserIds() === null ? 'all' : 'u' . Auth::id();
        $key = 'duke_dash:v2:' . $name . ':' . Carbon::today()->toDateString() . ':' . md5(json_encode($params));
        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        try {
            return response()->json(Cache::remember($key, $ttlSeconds, $build));
        } catch (\Throwable $e) {
            Log::error('Duke dashboard [' . $name . '] failed: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json($empty());
        }
    }

    /** Runs a JSON builder; on failure logs it and returns the given fallback. */
    private function dukeSafeJson(\Closure $build, $fallback)
    {
        try {
            return response()->json($build());
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Duke dashboard search/trend failed: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json($fallback instanceof \Closure ? $fallback() : $fallback);
        }
    }

    /** Column list of a table, cached for an hour and memoised per request. */
    private function dukeSchemaInfo(string $table): array
    {
        if (!isset($this->dukeSchema[$table])) {
            $this->dukeSchema[$table] = Cache::remember('duke_dash:schema:' . $table, 3600, function () use ($table) {
                if (!Schema::hasTable($table)) {
                    return ['exists' => false, 'columns' => []];
                }
                return ['exists' => true, 'columns' => array_fill_keys(array_map('strtolower', Schema::getColumnListing($table)), true)];
            });
        }

        return $this->dukeSchema[$table];
    }

    private function dukeHasTable(string $table): bool
    {
        return $this->dukeSchemaInfo($table)['exists'];
    }

    private function dukeHasColumn(string $table, string $column): bool
    {
        return isset($this->dukeSchemaInfo($table)['columns'][strtolower($column)]);
    }
}
