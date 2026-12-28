<?php

namespace App\Http\Controllers;

use App\Exports\ExcelExport;
use App\Services\Odoo\CategorySync;
use App\Services\Odoo\CustomerOutstandingSync;
use App\Services\Odoo\CustomerSync;
use App\Services\Odoo\EmployeeSync;
use App\Services\Odoo\LeaveBalanceSync;
use App\Services\Odoo\OdooPullSync;
use App\Services\Odoo\OrderDispatchSync;
use App\Services\Odoo\ProductSync;
use App\Services\Odoo\SubcategorySync;
use Carbon\Carbon;
use Gate;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/*
| CRM "Odoo Sync" page: lets the Odoo developer and superadmin see what Odoo
| pushed (request logs, test prices, live prices). Read only.
| See odoo-integration-docs/README.md
*/
class OdooSyncController extends Controller
{
    // odoo_sync_logs.entity => label. Add a line per new Odoo module.
    private const MODULES = [
        'party_prices' => 'Party Wise Pricing',
        'categories' => 'Category Master Odoo',
        'subcategories' => 'Sub Category Master Odoo',
        'products' => 'Product Master Odoo',
        'customers' => 'Primary Customer Odoo',
        'employees' => 'Employee Master Odoo',
        'order_dispatches' => 'Order Dispatch Odoo',
        'customer_outstandings' => 'Customer Outstanding Odoo',
        'leave_balances' => 'Leave Balance Odoo',
        'expense_push' => 'Expense Push to Odoo',
        'order_push' => 'Sale Order Push to Odoo',
    ];

    /**
     * Sync Overview: API keys and request logs of every Odoo module.
     */
    public function index()
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $clients = DB::table('odoo_api_clients')
            ->select('id', 'name', 'mode', 'active', 'last_used_at', 'created_at')
            ->orderBy('id')
            ->get();

        $lastRequest = DB::table('odoo_sync_logs')->orderByDesc('id')->first(['created_at', 'status_code', 'failed_count']);

        $counts = [
            'logs' => DB::table('odoo_sync_logs')->count(),
            'requests_today' => DB::table('odoo_sync_logs')->where('created_at', '>=', Carbon::today())->count(),
            'failed_today' => DB::table('odoo_sync_logs')->where('created_at', '>=', Carbon::today())->sum('failed_count'),
        ];

        return view('odoo_sync.index', compact('clients', 'counts', 'lastRequest'));
    }

    /**
     * Category Master Odoo: every category Odoo returns (cron twice a day, or Sync now).
     * Category List under Product Management shows only the synced ones.
     */
    public function categories()
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $lastRun = DB::table('odoo_sync_logs')->where('entity', CategorySync::ENTITY)->orderByDesc('id')
            ->first(['created_at', 'status_code', 'received_count', 'failed_count']);

        $counts = [
            'total' => DB::table('odoo_categories')->count(),
            'active' => DB::table('odoo_categories')->where('active', true)->where('is_deleted', false)->count(),
            'synced' => DB::table('odoo_categories')->whereNotNull('category_id')->count(),
        ];

        return view('odoo_sync.categories', compact('counts', 'lastRun'));
    }

    public function categoriesData(Request $request)
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $query = DB::table('odoo_categories as oc')
            ->leftJoin('categories as c', 'c.id', '=', 'oc.category_id')
            ->when($request->input('link') === 'synced', fn ($q) => $q->whereNotNull('oc.category_id'))
            ->when($request->input('link') === 'not_synced', fn ($q) => $q->whereNull('oc.category_id'))
            ->select('oc.id', 'oc.category_odoo_id', 'oc.category_name', 'oc.active', 'oc.is_deleted', 'oc.category_id',
                'oc.odoo_updated_at', 'oc.updated_at', 'c.category_name as fk_category_name');

        return datatables()->query($query)
            ->editColumn('category_odoo_id', fn ($row) => '<span class="os-mono os-copy os-strong" title="Click to copy" data-copy="' . e($row->category_odoo_id) . '">' . e($row->category_odoo_id) . '</span>')
            ->editColumn('category_name', fn ($row) => '<div class="os-strong">' . e($row->category_name) . '</div>')
            ->addColumn('linked', fn ($row) => $row->category_id
                ? '<div class="os-sub">' . e($row->fk_category_name) . ' <span class="os-tag">#' . (int) $row->category_id . '</span></div>'
                : '<span class="os-pill os-pill-neutral os-pill-sm">Not synced</span>')
            ->addColumn('status', function ($row) {
                if ($row->is_deleted) {
                    return '<span class="os-pill os-pill-danger">Deleted</span>';
                }
                return $row->active ? '<span class="os-pill os-pill-success">Active</span>' : '<span class="os-pill os-pill-neutral">Inactive</span>';
            })
            ->editColumn('odoo_updated_at', fn ($row) => $this->dateTimeCell($row->odoo_updated_at))
            ->editColumn('updated_at', fn ($row) => $this->dateTimeCell($row->updated_at))
            ->rawColumns(['category_odoo_id', 'category_name', 'linked', 'status', 'odoo_updated_at', 'updated_at'])
            ->make(true);
    }

    public function syncCategories(CategorySync $sync)
    {
        return $this->runPullSync($sync);
    }

    /**
     * Sub Category Master Odoo: sub-categories of every Odoo category (cron twice a day, or Sync now).
     * Sub Category List under Product Management shows only those of the synced categories.
     */
    public function subcategories()
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $lastRun = DB::table('odoo_sync_logs')->where('entity', SubcategorySync::ENTITY)->orderByDesc('id')
            ->first(['created_at', 'status_code', 'received_count', 'failed_count']);

        $counts = [
            'total' => DB::table('odoo_subcategories')->count(),
            'active' => DB::table('odoo_subcategories')->where('active', true)->where('is_deleted', false)->count(),
            'synced' => DB::table('odoo_subcategories')->whereNotNull('subcategory_id')->count(),
        ];

        return view('odoo_sync.subcategories', compact('counts', 'lastRun'));
    }

    public function subcategoriesData(Request $request)
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $query = DB::table('odoo_subcategories as os')
            ->leftJoin('odoo_categories as oc', 'oc.category_odoo_id', '=', 'os.category_odoo_id')
            ->leftJoin('subcategories as s', 's.id', '=', 'os.subcategory_id')
            ->when($request->input('link') === 'synced', fn ($q) => $q->whereNotNull('os.subcategory_id'))
            ->when($request->input('link') === 'not_synced', fn ($q) => $q->whereNull('os.subcategory_id'))
            ->select('os.id', 'os.subcategory_odoo_id', 'os.category_odoo_id', 'os.subcategory_name',
                'os.active', 'os.is_deleted', 'os.subcategory_id', 'os.odoo_updated_at', 'os.updated_at',
                'oc.category_name', 's.subcategory_name as fk_subcategory_name');

        return datatables()->query($query)
            ->editColumn('subcategory_odoo_id', fn ($row) => '<span class="os-mono os-copy os-strong" title="Click to copy" data-copy="' . e($row->subcategory_odoo_id) . '">' . e($row->subcategory_odoo_id) . '</span>')
            ->editColumn('subcategory_name', fn ($row) => '<div class="os-strong">' . e($row->subcategory_name) . '</div>')
            ->editColumn('category_name', fn ($row) => '<div class="os-strong">' . e($row->category_name ?? '—') . '</div>'
                . '<div class="os-sub">Odoo ID <span class="os-mono os-copy" title="Click to copy" data-copy="' . e($row->category_odoo_id) . '">' . e($row->category_odoo_id) . '</span></div>')
            ->addColumn('linked', fn ($row) => $row->subcategory_id
                ? '<div class="os-sub">' . e($row->fk_subcategory_name) . ' <span class="os-tag">#' . (int) $row->subcategory_id . '</span></div>'
                : '<span class="os-pill os-pill-neutral os-pill-sm">Not synced</span>')
            ->addColumn('status', function ($row) {
                if ($row->is_deleted) {
                    return '<span class="os-pill os-pill-danger">Deleted</span>';
                }
                return $row->active ? '<span class="os-pill os-pill-success">Active</span>' : '<span class="os-pill os-pill-neutral">Inactive</span>';
            })
            ->editColumn('odoo_updated_at', fn ($row) => $this->dateTimeCell($row->odoo_updated_at))
            ->editColumn('updated_at', fn ($row) => $this->dateTimeCell($row->updated_at))
            ->rawColumns(['subcategory_odoo_id', 'subcategory_name', 'category_name', 'linked', 'status', 'odoo_updated_at', 'updated_at'])
            ->make(true);
    }

    public function syncSubcategories(SubcategorySync $sync)
    {
        return $this->runPullSync($sync);
    }

    /**
     * Product Master Odoo: products of every Odoo category (cron twice a day, or Sync now).
     * Product List under Product Management shows only those of the synced categories / sub-categories.
     */
    public function products()
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $lastRun = DB::table('odoo_sync_logs')->where('entity', ProductSync::ENTITY)->orderByDesc('id')
            ->first(['created_at', 'status_code', 'received_count', 'failed_count']);

        $counts = [
            'total' => DB::table('odoo_products')->count(),
            'active' => DB::table('odoo_products')->where('active', true)->where('is_deleted', false)->count(),
            'synced' => DB::table('odoo_products')->whereNotNull('product_id')->count(),
        ];

        $categories = DB::table('odoo_categories')->whereNotNull('category_odoo_id')->orderBy('category_name')
            ->get(['category_odoo_id', 'category_name']);

        return view('odoo_sync.products', compact('counts', 'lastRun', 'categories'));
    }

    public function productsData(Request $request)
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $query = DB::table('odoo_products as op')
            ->leftJoin('odoo_categories as oc', 'oc.category_odoo_id', '=', 'op.category_odoo_id')
            ->leftJoin('odoo_subcategories as os', 'os.subcategory_odoo_id', '=', 'op.subcategory_odoo_id')
            ->leftJoin('products as p', 'p.id', '=', 'op.product_id')
            ->when($request->input('link') === 'synced', fn ($q) => $q->whereNotNull('op.product_id'))
            ->when($request->input('link') === 'not_synced', fn ($q) => $q->whereNull('op.product_id'))
            ->when($request->filled('category'), fn ($q) => $q->where('op.category_odoo_id', (int) $request->input('category')))
            ->select('op.id', 'op.product_odoo_id', 'op.product_name', 'op.category_odoo_id', 'op.subcategory_odoo_id',
                'op.uom_name', 'op.mrp', 'op.standard_price', 'op.gst_percent',
                'op.active', 'op.is_deleted', 'op.product_id', 'op.odoo_updated_at', 'op.updated_at',
                'oc.category_name', 'os.subcategory_name', 'p.product_name as fk_product_name');

        return datatables()->query($query)
            ->editColumn('product_odoo_id', fn ($row) => '<span class="os-mono os-copy os-strong" title="Click to copy" data-copy="' . e($row->product_odoo_id) . '">' . e($row->product_odoo_id) . '</span>')
            ->editColumn('product_name', fn ($row) => '<div class="os-strong">' . e(\Illuminate\Support\Str::limit($row->product_name, 50)) . '</div>')
            ->addColumn('category', fn ($row) => '<div class="os-strong">' . e($row->category_name ?? '—') . ' <span class="os-tag">#' . (int) $row->category_odoo_id . '</span></div>'
                . '<div class="os-sub">' . ($row->subcategory_odoo_id
                    ? e($row->subcategory_name ?? '—') . ' <span class="os-tag">#' . (int) $row->subcategory_odoo_id . '</span>'
                    : 'No sub-category') . '</div>')
            ->addColumn('price', function ($row) {
                $gst = $row->gst_percent !== null ? rtrim(rtrim(number_format($row->gst_percent, 2), '0'), '.') . '% GST' : 'GST —';
                return '<div class="os-price">MRP ' . $this->money($row->mrp) . '</div>'
                    . '<div class="os-sub">Std ' . $this->money($row->standard_price) . ' · ' . $gst . '</div>';
            })
            ->editColumn('uom_name', fn ($row) => '<div class="os-strong">' . e($row->uom_name ?: '—') . '</div>')
            ->addColumn('linked', fn ($row) => $row->product_id
                ? '<div class="os-sub">' . e(\Illuminate\Support\Str::limit($row->fk_product_name, 40)) . ' <span class="os-tag">#' . (int) $row->product_id . '</span></div>'
                : '<span class="os-pill os-pill-neutral os-pill-sm">Not synced</span>')
            ->addColumn('status', function ($row) {
                if ($row->is_deleted) {
                    return '<span class="os-pill os-pill-danger">Deleted</span>';
                }
                return $row->active ? '<span class="os-pill os-pill-success">Active</span>' : '<span class="os-pill os-pill-neutral">Inactive</span>';
            })
            ->editColumn('odoo_updated_at', fn ($row) => $this->dateTimeCell($row->odoo_updated_at))
            ->editColumn('updated_at', fn ($row) => $this->dateTimeCell($row->updated_at))
            ->rawColumns(['product_odoo_id', 'product_name', 'category', 'price', 'uom_name', 'linked', 'status', 'odoo_updated_at', 'updated_at'])
            ->make(true);
    }

    public function syncProducts(ProductSync $sync)
    {
        return $this->runPullSync($sync);
    }

    /**
     * Primary Customer Odoo: primary customers / dealers pulled from Odoo (cron twice a day, or Sync now).
     */
    public function customers()
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $lastRun = DB::table('odoo_sync_logs')->where('entity', CustomerSync::ENTITY)->orderByDesc('id')
            ->first(['created_at', 'status_code', 'received_count', 'failed_count']);

        $counts = [
            'total' => DB::table('odoo_customers')->count(),
            'active' => DB::table('odoo_customers')->where('active', true)->where('is_deleted', false)->count(),
            'unlinked' => DB::table('odoo_customers')->whereNull('customer_id')->count(),
        ];

        return view('odoo_sync.customers', compact('counts', 'lastRun'));
    }

    public function customersData(Request $request)
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $query = DB::table('odoo_customers as ocu')
            ->leftJoin('customers as c', 'c.id', '=', 'ocu.customer_id')
            ->when($request->input('link') === 'linked', fn ($q) => $q->whereNotNull('ocu.customer_id'))
            ->when($request->input('link') === 'unlinked', fn ($q) => $q->whereNull('ocu.customer_id'))
            ->select('ocu.id', 'ocu.customer_odoo_id', 'ocu.firm_name', 'ocu.contact_person_name', 'ocu.mobile', 'ocu.email',
                'ocu.city', 'ocu.district', 'ocu.state', 'ocu.pin_code', 'ocu.gstin', 'ocu.customer_type', 'ocu.salesperson',
                'ocu.active', 'ocu.is_deleted', 'ocu.customer_id', 'ocu.odoo_updated_at', 'ocu.updated_at', 'c.name as fk_customer_name');

        return datatables()->query($query)
            ->editColumn('customer_odoo_id', fn ($row) => '<span class="os-mono os-copy os-strong" title="Click to copy" data-copy="' . e($row->customer_odoo_id) . '">' . e($row->customer_odoo_id) . '</span>')
            ->editColumn('firm_name', fn ($row) => '<div class="os-strong">' . e(\Illuminate\Support\Str::limit($row->firm_name, 45)) . '</div>'
                . ($row->contact_person_name ? '<div class="os-sub">' . e($row->contact_person_name) . '</div>' : ''))
            ->addColumn('contact', fn ($row) => '<div class="os-strong">' . e($row->mobile ?: '—') . '</div>'
                . ($row->email ? '<div class="os-sub">' . e($row->email) . '</div>' : ''))
            ->addColumn('location', fn ($row) => '<div class="os-strong">' . e($row->state ?: '—') . '</div>'
                . '<div class="os-sub">' . e(implode(', ', array_filter([$row->city, $row->district, $row->pin_code])) ?: '—') . '</div>')
            ->editColumn('gstin', fn ($row) => '<span class="os-mono">' . e($row->gstin ?: '—') . '</span>')
            ->editColumn('customer_type', fn ($row) => '<div class="os-strong">' . e($row->customer_type ?: '—') . '</div>'
                . ($row->salesperson ? '<div class="os-sub">' . e($row->salesperson) . '</div>' : ''))
            ->addColumn('linked', fn ($row) => $row->customer_id
                ? '<div class="os-sub">' . e(\Illuminate\Support\Str::limit($row->fk_customer_name, 40)) . ' <span class="os-tag">#' . (int) $row->customer_id . '</span></div>'
                : '<span class="os-pill os-pill-warning os-pill-sm">Not linked</span>')
            ->addColumn('status', function ($row) {
                if ($row->is_deleted) {
                    return '<span class="os-pill os-pill-danger">Deleted</span>';
                }
                return $row->active ? '<span class="os-pill os-pill-success">Active</span>' : '<span class="os-pill os-pill-neutral">Inactive</span>';
            })
            ->editColumn('odoo_updated_at', fn ($row) => $this->dateTimeCell($row->odoo_updated_at))
            ->editColumn('updated_at', fn ($row) => $this->dateTimeCell($row->updated_at))
            ->rawColumns(['customer_odoo_id', 'firm_name', 'contact', 'location', 'gstin', 'customer_type', 'linked', 'status', 'odoo_updated_at', 'updated_at'])
            ->make(true);
    }

    public function syncCustomers(CustomerSync $sync)
    {
        return $this->runPullSync($sync);
    }

    /**
     * Excel of Primary Customer Odoo rows; ?link=linked|unlinked limits it like the page filter.
     */
    public function customersExport(Request $request)
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $link = $request->input('link');
        $rows = DB::table('odoo_customers as ocu')
            ->leftJoin('customers as c', 'c.id', '=', 'ocu.customer_id')
            ->when($link === 'linked', fn ($q) => $q->whereNotNull('ocu.customer_id'))
            ->when($link === 'unlinked', fn ($q) => $q->whereNull('ocu.customer_id'))
            ->orderBy('ocu.firm_name')
            ->get(['ocu.*', 'c.name as fk_customer_name'])
            ->map(fn ($row) => [
                $row->customer_odoo_id,
                $row->firm_name,
                $row->contact_person_name,
                $row->mobile,
                $row->phone,
                $row->email,
                $row->street,
                $row->street2,
                $row->city,
                $row->district,
                $row->state,
                $row->pin_code,
                $row->country,
                $row->gstin,
                $row->customer_type,
                $row->salesperson,
                $row->customer_id,
                $row->fk_customer_name ?? 'Not linked',
                $this->statusText($row),
                $this->exportDate($row->odoo_updated_at),
                $this->exportDate($row->updated_at),
            ])->all();

        return Excel::download(new ExcelExport([
            'Odoo Customer ID', 'Firm Name', 'Contact Person', 'Mobile', 'Phone', 'Email', 'Street', 'Street 2', 'City', 'District',
            'State', 'PIN Code', 'Country', 'GSTIN', 'Customer Type', 'Salesperson', 'FieldKonnect Customer ID', 'FieldKonnect Customer',
            'Status', 'Odoo Updated', 'Synced',
        ], $rows), 'odoo_customers_' . (in_array($link, ['linked', 'unlinked'], true) ? $link . '_' : '') . now()->format('Y-m-d_His') . '.xlsx');
    }

    /**
     * "Sync now" buttons: the same pull the cron runs.
     */
    /**
     * Employee Master Odoo: employees Odoo pushed (Sync to FieldKonnect) or we pulled by ID,
     * and the FieldKonnect user each one is linked to.
     */
    public function employees()
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $lastRun = DB::table('odoo_sync_logs')->where('entity', EmployeeSync::ENTITY)->orderByDesc('id')
            ->first(['created_at', 'status_code', 'received_count', 'failed_count', 'method']);

        $counts = [
            'total' => DB::table('odoo_employees')->count(),
            'active' => DB::table('odoo_employees')->where('active', true)->count(),
            'unlinked' => DB::table('odoo_employees')->whereNull('user_id')->count(),
        ];

        return view('odoo_sync.employees', compact('counts', 'lastRun'));
    }

    public function employeesData(Request $request)
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $query = DB::table('odoo_employees as oe')
            ->leftJoin('users as u', 'u.id', '=', 'oe.user_id')
            ->when($request->input('link') === 'linked', fn ($q) => $q->whereNotNull('oe.user_id'))
            ->when($request->input('link') === 'unlinked', fn ($q) => $q->whereNull('oe.user_id'))
            ->select('oe.id', 'oe.employee_odoo_id', 'oe.employee_code', 'oe.name', 'oe.work_email', 'oe.mobile_phone', 'oe.work_phone',
                'oe.department', 'oe.job_title', 'oe.manager_name', 'oe.manager_code', 'oe.active', 'oe.user_id', 'oe.link_method',
                'oe.odoo_updated_at', 'oe.updated_at', 'u.name as fk_user_name', 'u.employee_codes as fk_employee_code');

        $methods = ['odoo_id' => 'by Odoo ID', 'employee_code' => 'by employee code', 'email' => 'by work email'];

        return datatables()->query($query)
            ->editColumn('employee_odoo_id', fn ($row) => '<span class="os-mono os-copy os-strong" title="Click to copy" data-copy="' . e($row->employee_odoo_id) . '">' . e($row->employee_odoo_id) . '</span>')
            ->editColumn('employee_code', fn ($row) => '<span class="os-mono">' . e($row->employee_code ?: '—') . '</span>')
            ->editColumn('name', fn ($row) => '<div class="os-strong">' . e($row->name) . '</div>'
                . ($row->work_email ? '<div class="os-sub">' . e($row->work_email) . '</div>' : ''))
            ->addColumn('phone', fn ($row) => e($row->mobile_phone ?: ($row->work_phone ?: '—')))
            ->editColumn('department', fn ($row) => '<div class="os-strong">' . e($row->department ?: '—') . '</div>'
                . ($row->job_title ? '<div class="os-sub">' . e($row->job_title) . '</div>' : ''))
            ->editColumn('manager_name', fn ($row) => $row->manager_name
                ? '<div class="os-strong">' . e($row->manager_name) . '</div>' . ($row->manager_code ? '<div class="os-sub">Code ' . e($row->manager_code) . '</div>' : '')
                : '—')
            ->addColumn('linked', fn ($row) => $row->user_id
                ? '<div class="os-strong">' . e($row->fk_user_name) . ' <span class="os-tag">#' . (int) $row->user_id . '</span></div>'
                    . '<div class="os-sub">' . e(trim(($row->fk_employee_code ? 'FK code ' . $row->fk_employee_code . ' · ' : '') . ($methods[$row->link_method] ?? ''), ' ·')) . '</div>'
                : '<span class="os-pill os-pill-warning os-pill-sm">Not linked</span>')
            ->addColumn('status', fn ($row) => $row->active ? '<span class="os-pill os-pill-success">Active</span>' : '<span class="os-pill os-pill-neutral">Inactive</span>')
            ->editColumn('odoo_updated_at', fn ($row) => $this->dateTimeCell($row->odoo_updated_at))
            ->editColumn('updated_at', fn ($row) => $this->dateTimeCell($row->updated_at))
            ->rawColumns(['employee_odoo_id', 'employee_code', 'name', 'department', 'manager_name', 'linked', 'status', 'odoo_updated_at', 'updated_at'])
            ->make(true);
    }

    /** Refreshes every employee already known (ID-based pull) */
    public function syncEmployees(EmployeeSync $sync)
    {
        return $this->runPullSync($sync);
    }

    private function lastRun(string $entity)
    {
        return DB::table('odoo_sync_logs')->where('entity', $entity)->orderByDesc('id')
            ->first(['created_at', 'status_code', 'received_count', 'failed_count']);
    }

    /**
     * Order Dispatch Odoo: status and dispatches of FieldKonnect orders in Odoo.
     */
    public function dispatches()
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $lastRun = $this->lastRun(OrderDispatchSync::ENTITY);
        $counts = [
            'total' => DB::table('odoo_order_dispatches')->count(),
            'dispatched' => DB::table('odoo_order_dispatches')->where('fully_dispatched', true)->count(),
            'unlinked' => DB::table('odoo_order_dispatches')->whereNull('order_id')->count(),
        ];

        return view('odoo_sync.dispatches', compact('counts', 'lastRun'));
    }

    public function dispatchesData(Request $request)
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $query = DB::table('odoo_order_dispatches as od')
            ->leftJoin('orders as o', 'o.id', '=', 'od.order_id')
            ->when($request->input('link') === 'linked', fn ($q) => $q->whereNotNull('od.order_id'))
            ->when($request->input('link') === 'unlinked', fn ($q) => $q->whereNull('od.order_id'))
            ->select('od.id', 'od.sale_order_odoo_id', 'od.odoo_order_no', 'od.fieldkonnect_order_no', 'od.order_status_code', 'od.order_status_name',
                'od.status_reason', 'od.total_order_qty', 'od.total_dispatched_qty', 'od.pending_qty', 'od.dispatch_count', 'od.last_dispatch_no',
                'od.last_dispatch_date', 'od.last_invoice_no', 'od.order_id', 'od.odoo_updated_at', 'od.updated_at', 'o.orderno as fk_orderno');

        return datatables()->query($query)
            ->editColumn('odoo_order_no', fn ($row) => '<div class="os-strong">' . e($row->odoo_order_no ?: '—') . '</div><div class="os-sub os-mono">ID ' . e($row->sale_order_odoo_id) . '</div>')
            ->addColumn('linked', fn ($row) => '<div class="os-strong os-mono">' . e($row->fieldkonnect_order_no ?: '—') . '</div>'
                . ($row->order_id ? '<div class="os-sub">Order <span class="os-tag">#' . (int) $row->order_id . '</span></div>' : '<span class="os-pill os-pill-warning os-pill-sm">Not linked</span>'))
            ->addColumn('status', function ($row) {
                $tone = match ($row->order_status_code) {
                    'fully_dispatched', 'invoiced' => 'success',
                    'cancelled' => 'danger',
                    'on_hold' => 'warning',
                    default => 'neutral',
                };
                return '<span class="os-pill os-pill-' . $tone . '">' . e($row->order_status_name ?: ($row->order_status_code ?: '—')) . '</span>'
                    . ($row->status_reason ? '<div class="os-sub">' . e(\Illuminate\Support\Str::limit($row->status_reason, 60)) . '</div>' : '');
            })
            ->addColumn('qty', fn ($row) => '<div class="os-strong">' . (float) $row->total_dispatched_qty . ' / ' . (float) $row->total_order_qty . '</div><div class="os-sub">Pending ' . (float) $row->pending_qty . '</div>')
            ->addColumn('last_dispatch', fn ($row) => $row->dispatch_count
                ? '<div class="os-strong">' . e($row->last_dispatch_no) . '</div><div class="os-sub">' . e($row->last_dispatch_date ? \Carbon\Carbon::parse($row->last_dispatch_date)->format('d M Y') : '') . ' · ' . (int) $row->dispatch_count . ' dispatch(es)' . ($row->last_invoice_no ? ' · ' . e($row->last_invoice_no) : '') . '</div>'
                : '—')
            ->editColumn('odoo_updated_at', fn ($row) => $this->dateTimeCell($row->odoo_updated_at))
            ->editColumn('updated_at', fn ($row) => $this->dateTimeCell($row->updated_at))
            ->rawColumns(['odoo_order_no', 'linked', 'status', 'qty', 'last_dispatch', 'odoo_updated_at', 'updated_at'])
            ->make(true);
    }

    public function syncDispatches(OrderDispatchSync $sync)
    {
        return $this->runPullSync($sync);
    }

    /**
     * Customer Outstanding Odoo: open invoices / credit notes, refreshed as a full snapshot.
     */
    public function outstandings()
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $lastRun = $this->lastRun(CustomerOutstandingSync::ENTITY);
        $counts = [
            'outstanding' => (float) DB::table('odoo_customer_outstandings')->sum('outstanding_amount'),
            'overdue' => (float) DB::table('odoo_customer_outstandings')->sum('overdue_amount'),
            'items' => DB::table('odoo_customer_outstandings')->count(),
            'parties' => DB::table('odoo_customer_outstandings')->distinct()->count('party_odoo_id'),
            'unlinked' => DB::table('odoo_customer_outstandings')->whereNull('customer_id')->distinct()->count('party_odoo_id'),
        ];

        return view('odoo_sync.outstandings', compact('counts', 'lastRun'));
    }

    public function outstandingsData(Request $request)
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $query = DB::table('odoo_customer_outstandings as oo')
            ->leftJoin('customers as c', 'c.id', '=', 'oo.customer_id')
            ->when($request->input('link') === 'linked', fn ($q) => $q->whereNotNull('oo.customer_id'))
            ->when($request->input('link') === 'unlinked', fn ($q) => $q->whereNull('oo.customer_id'))
            ->when($request->input('bucket'), fn ($q, $b) => $q->where('oo.ageing_bucket', $b))
            ->select('oo.id', 'oo.party_odoo_id', 'oo.party_name', 'oo.invoice_no', 'oo.invoice_type', 'oo.invoice_date', 'oo.due_date',
                'oo.original_amount', 'oo.paid_amount', 'oo.outstanding_amount', 'oo.overdue_amount', 'oo.days_overdue', 'oo.ageing_bucket',
                'oo.credit_limit', 'oo.available_credit', 'oo.customer_id', 'oo.updated_at', 'c.name as fk_customer_name');

        $buckets = ['CURRENT' => 'Current', '1_30' => '1–30 days', '31_60' => '31–60 days', '61_90' => '61–90 days', '91_180' => '91–180 days', '180_PLUS' => '180+ days'];

        return datatables()->query($query)
            ->editColumn('party_name', fn ($row) => '<div class="os-strong">' . e(\Illuminate\Support\Str::limit($row->party_name, 40)) . '</div>'
                . ($row->customer_id ? '<div class="os-sub">' . e(\Illuminate\Support\Str::limit($row->fk_customer_name, 35)) . ' <span class="os-tag">#' . (int) $row->customer_id . '</span></div>' : '<span class="os-pill os-pill-warning os-pill-sm">Not linked</span>'))
            ->editColumn('invoice_no', fn ($row) => '<div class="os-strong os-mono">' . e($row->invoice_no) . '</div><div class="os-sub">'
                . ($row->invoice_type === 'credit_note' ? 'Credit note · ' : '') . e($row->invoice_date ? \Carbon\Carbon::parse($row->invoice_date)->format('d M Y') : '') . '</div>')
            ->editColumn('due_date', fn ($row) => '<div class="os-strong">' . e($row->due_date ? \Carbon\Carbon::parse($row->due_date)->format('d M Y') : '—') . '</div>'
                . ((int) $row->days_overdue > 0 ? '<div class="os-sub">' . (int) $row->days_overdue . ' days overdue</div>' : ''))
            ->editColumn('original_amount', fn ($row) => $this->money($row->original_amount))
            ->editColumn('paid_amount', fn ($row) => $this->money($row->paid_amount))
            ->editColumn('outstanding_amount', fn ($row) => '<span class="os-strong">' . $this->money($row->outstanding_amount) . '</span>')
            ->editColumn('overdue_amount', fn ($row) => (float) $row->overdue_amount != 0 ? '<span class="os-strong" style="color:#c0392b">' . $this->money($row->overdue_amount) . '</span>' : '0.00')
            ->editColumn('ageing_bucket', fn ($row) => e($buckets[$row->ageing_bucket] ?? ($row->ageing_bucket ?: '—')))
            ->addColumn('credit', fn ($row) => $row->credit_limit !== null ? '<div class="os-strong">' . $this->money($row->available_credit) . '</div><div class="os-sub">of ' . $this->money($row->credit_limit) . '</div>' : '—')
            ->editColumn('updated_at', fn ($row) => $this->dateTimeCell($row->updated_at))
            ->rawColumns(['party_name', 'invoice_no', 'due_date', 'outstanding_amount', 'overdue_amount', 'credit', 'updated_at'])
            ->make(true);
    }

    public function syncOutstandings(CustomerOutstandingSync $sync)
    {
        return $this->runPullSync($sync);
    }

    /**
     * Leave Balance Odoo: Odoo's leave balances per employee and leave type (shown only;
     * FieldKonnect's own balances are not changed).
     */
    public function leaveBalances()
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $lastRun = $this->lastRun(LeaveBalanceSync::ENTITY);
        $counts = [
            'rows' => DB::table('odoo_leave_balances')->count(),
            'employees' => DB::table('odoo_leave_balances')->distinct()->count('employee_odoo_id'),
            'linked' => DB::table('odoo_leave_balances')->whereNotNull('user_id')->distinct()->count('employee_odoo_id'),
        ];

        return view('odoo_sync.leave_balances', compact('counts', 'lastRun'));
    }

    public function leaveBalancesData(Request $request)
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $query = DB::table('odoo_leave_balances as lb')
            ->leftJoin('users as u', 'u.id', '=', 'lb.user_id')
            ->leftJoin('odoo_employees as oe', 'oe.employee_odoo_id', '=', 'lb.employee_odoo_id')
            // Linked FieldKonnect users first: those are the ones that matter here
            ->when($request->input('link', 'linked') === 'linked', fn ($q) => $q->whereNotNull('lb.user_id'))
            ->when($request->input('link') === 'unlinked', fn ($q) => $q->whereNull('lb.user_id'))
            ->select('lb.id', 'lb.employee_odoo_id', 'lb.employee_code', 'lb.leave_type_code', 'lb.leave_type_name', 'lb.period_start', 'lb.period_end',
                'lb.opening_balance', 'lb.accrued', 'lb.availed', 'lb.pending', 'lb.adjusted', 'lb.available_balance', 'lb.user_id', 'lb.updated_at',
                'u.name as fk_user_name', 'oe.name as odoo_name');

        return datatables()->query($query)
            ->addColumn('employee', fn ($row) => '<div class="os-strong">' . e($row->fk_user_name ?: ($row->odoo_name ?: '—')) . ($row->user_id ? ' <span class="os-tag">#' . (int) $row->user_id . '</span>' : '') . '</div>'
                . '<div class="os-sub os-mono">Odoo ' . e($row->employee_odoo_id) . ($row->employee_code ? ' · code ' . e($row->employee_code) : '') . '</div>')
            ->editColumn('leave_type_name', fn ($row) => '<div class="os-strong">' . e($row->leave_type_name ?: '—') . '</div>'
                . ($row->leave_type_code ? '<div class="os-sub">' . e($row->leave_type_code) . '</div>' : ''))
            ->addColumn('period', fn ($row) => e(($row->period_start ? \Carbon\Carbon::parse($row->period_start)->format('d M Y') : '') . ' – ' . ($row->period_end ? \Carbon\Carbon::parse($row->period_end)->format('d M Y') : '')))
            ->editColumn('available_balance', fn ($row) => '<span class="os-strong">' . (float) $row->available_balance . '</span>')
            ->editColumn('opening_balance', fn ($row) => (float) $row->opening_balance)
            ->editColumn('accrued', fn ($row) => (float) $row->accrued)
            ->editColumn('availed', fn ($row) => (float) $row->availed)
            ->editColumn('pending', fn ($row) => (float) $row->pending)
            ->editColumn('updated_at', fn ($row) => $this->dateTimeCell($row->updated_at))
            ->rawColumns(['employee', 'leave_type_name', 'available_balance', 'updated_at'])
            ->make(true);
    }

    public function syncLeaveBalances(LeaveBalanceSync $sync)
    {
        return $this->runPullSync($sync);
    }

    private function runPullSync(OdooPullSync $sync)
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        // Products are a few thousand rows; don't let PHP's web time limit cut the sync
        set_time_limit(300);

        $result = $sync->run();
        unset($result['errors']);

        return response()->json($result, $result['status_code'] === 502 ? 502 : 200);
    }

    public function logs()
    {
        abort_if(Gate::denies('odoo_sync_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $query = DB::table('odoo_sync_logs as l')
            ->leftJoin('odoo_api_clients as k', 'k.id', '=', 'l.client_id')
            ->select('l.*', 'k.name as client_name');

        return datatables()->query($query)
            ->editColumn('created_at', fn ($row) => $this->dateTimeCell($row->created_at))
            ->addColumn('request', function ($row) {
                return '<span class="os-method os-method-' . strtolower(e($row->method)) . '">' . e($row->method) . '</span>'
                    . '<span class="os-mono os-copy" title="Click to copy" data-copy="' . e($row->correlation_id) . '">' . e($row->correlation_id) . '</span>';
            })
            ->addColumn('module', fn ($row) => '<span class="os-strong">' . e(self::MODULES[$row->entity] ?? $row->entity) . '</span>')
            ->addColumn('client', function ($row) {
                // PULL rows are FieldKonnect calling Odoo (cron / Sync now), not an API key
                $name = $row->method === 'PULL' ? 'FieldKonnect pull' : ($row->client_name ?? 'Deleted key');
                return '<div class="os-strong">' . e($name) . '</div>' . $this->modePill($row->mode);
            })
            ->addColumn('result', function ($row) {
                $chip = fn ($label, $value, $tone) => '<span class="os-count' . ($value > 0 ? ' os-count-' . $tone : '') . '"><b>' . (int) $value . '</b> ' . $label . '</span>';
                return '<div class="os-counts">'
                    . $chip('received', $row->received_count, 'neutral')
                    . $chip('created', $row->created_count, 'success')
                    . $chip('updated', $row->updated_count, 'info')
                    . $chip('skipped', $row->skipped_count, 'warning')
                    . $chip('failed', $row->failed_count, 'danger')
                    . '</div>';
            })
            ->editColumn('status_code', function ($row) {
                $tone = $row->status_code < 300 ? 'success' : ($row->status_code < 500 ? 'warning' : 'danger');
                return '<span class="os-pill os-pill-' . $tone . '">' . (int) $row->status_code . '</span>';
            })
            ->editColumn('errors', function ($row) {
                $errors = $row->errors ? json_decode($row->errors, true) : null;
                if (!$errors) {
                    return '<span class="os-muted">—</span>';
                }
                $pretty = json_encode($errors, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                return '<button type="button" class="os-link-btn os-view-errors" data-correlation="' . e($row->correlation_id) . '" data-errors="' . e($pretty) . '">'
                    . '<span class="material-icons">error_outline</span>View ' . count($errors) . '</button>';
            })
            ->rawColumns(['created_at', 'request', 'module', 'client', 'result', 'status_code', 'errors'])
            ->make(true);
    }

    private function modePill(?string $mode): string
    {
        return $mode === 'live'
            ? '<span class="os-pill os-pill-live os-pill-sm">Live</span>'
            : '<span class="os-pill os-pill-test os-pill-sm">Test</span>';
    }

    private function statusText(object $row): string
    {
        if ($row->is_deleted) {
            return 'Deleted';
        }
        return $row->active ? 'Active' : 'Inactive';
    }

    private function exportDate($value): string
    {
        return $value ? Carbon::parse($value)->format('d M Y, h:i A') : '';
    }

    private function money($amount): string
    {
        return $amount === null ? '—' : '₹' . number_format((float) $amount, 2);
    }

    private function dateTimeCell($value): string
    {
        if (!$value) {
            return '';
        }
        $date = Carbon::parse($value);
        return '<div class="os-strong">' . $date->format('d M Y') . '</div><div class="os-sub">' . $date->format('h:i:s A') . '</div>';
    }
}
