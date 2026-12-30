<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Redirect;
use App\DataTables\ComplaintDataTable;
use App\Exports\ComplaintExport;
use App\Models\Branch;
use App\Models\City;
use App\Models\Complaint;
use App\Models\ComplaintTimeline;
use App\Models\ComplaintType;
use App\Models\ComplaintOfficeAction;
use App\Models\ComplaintWorkDone;
use App\Models\Customers;
use App\Models\District;
use App\Models\Division;
use App\Models\Category;
use App\Models\EndUser;
use App\Models\Media;
use App\Models\Pincode;
use App\Models\Product;
use App\Models\ServiceBill;
use App\Models\State;
use App\Models\User;
use App\Models\WarrantyActivation;
use App\Models\EmployeeDetail;
use App\Models\Status;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Gate;
use DB;
use Excel;
use Validator;
use DataTables;
use Carbon\Carbon;
use Auth;
use App\Http\Controllers\AjaxController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class ComplaintController extends Controller
{

    /** @var array|null|false false until looked up, null when the user is not limited to a team */
    private $reviewTeamIds = false;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->guardSalesTeam($request);
            return $next($request);
        });
        $this->complaint = new Complaint();
        $this->path = 'complaints';
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(ComplaintDataTable $dataTable, Request $request)
    {
        abort_if(Gate::denies('complaint_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $creatorIds = Complaint::whereNotNull('created_by')->distinct()->pluck('created_by');
        $creators = User::whereIn('id', $creatorIds)->where('active', 'Y')->orderBy('name')->get(['id', 'name']);
        return view('complaint.index_mobile_v3', compact('creators'));
    }

    /**
     * Sales Team only opens complaints assigned to or created by its reporting team,
     * and changes a status only with the matching permission. Other roles are not limited here.
     */
    private function guardSalesTeam(Request $request): void
    {
        $teamIds = salesTeamUserIds();
        if ($teamIds === null) {
            return;
        }

        $method = $request->route()->getActionMethod();
        $permission = [
            'cancelComplaint' => 'cancel_complaint',
            'pendingComplaint' => 'pending_complaint',
            'openComplaint' => 'open_complaint',
            'completeComplaint' => 'complete_complaint',
            'closeComplaint' => 'close_complaint',
            'work_done' => 'work_done_complaint',
            'work_done_submit' => 'work_done_complaint',
            'assign_user' => 'complaint_edit',
            'assign_service_center' => 'complaint_edit',
            'deleteAttachment' => 'complaint_edit',
        ][$method] ?? null;
        abort_if($permission && Gate::denies($permission), 403, '403 Forbidden');

        $complaint = $request->route('complaint');
        $complaintId = $complaint instanceof Complaint ? $complaint->id : $complaint;
        if (!$complaintId && $method === 'deleteAttachment') {
            $complaintId = Media::where('id', $request->id)->where('model_type', (new Complaint())->getMorphClass())->value('model_id');
            abort_unless($complaintId, 403, '403 Forbidden');
        } elseif (!$complaintId && ($permission || in_array($method, ['checkCompleteComplaint', 'complaint_add_notes'], true))) {
            // read the same field the action itself uses
            $complaintId = in_array($method, ['work_done_submit', 'assign_user', 'assign_service_center', 'complaint_add_notes'], true)
                ? $request->complaint_id
                : $request->id;
            abort_unless($complaintId, 403, '403 Forbidden');
        }
        if (!$complaintId) {
            return;
        }

        abort_unless(
            Complaint::whereKey($complaintId)
                ->where(fn ($scope) => $scope->whereIn('assign_user', $teamIds)->orWhereIn('created_by', $teamIds))
                ->exists(),
            403,
            '403 Forbidden'
        );
    }

    private function crmComplaintQuery(Request $request)
    {
        $query = Complaint::query();
        if (!userHasAllDataAccess() && !Auth::user()->hasRole('CRM_Support')) {
            $visibleUserIds = array_values(array_unique(array_merge(getUsersReportingToAuth(Auth::id()), [Auth::id()])));
            $query->where(fn ($scope) => $scope->whereIn('assign_user', $visibleUserIds)->orWhereIn('created_by', $visibleUserIds));
        }
        if ($request->filled('created_by')) $query->where('created_by', $request->created_by);
        if ($request->filled('date_from')) $query->whereDate('complaint_date', '>=', $request->date_from);
        if ($request->filled('date_to')) $query->whereDate('complaint_date', '<=', $request->date_to);
        if ($search = trim((string) $request->get('search'))) {
            $query->where(function ($scope) use ($search) {
                $scope->where('complaint_number', 'like', "%{$search}%")->orWhere('category', 'like', "%{$search}%")
                    ->orWhereHas('party', fn ($party) => $party->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('customer', fn ($customer) => $customer->where('customer_name', 'like', "%{$search}%"));
            });
        }
        return $query;
    }

    public function crmMobileList(Request $request)
    {
        abort_if(Gate::denies('complaint_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $base = $this->crmComplaintQuery($request);
        $counts = [
            'all' => (clone $base)->count(), 'open' => (clone $base)->where('complaint_status', 0)->count(),
            'review' => (clone $base)->where('complaint_status', 6)->count(),
            'reject' => (clone $base)->where('complaint_status', 5)->count(),
            'resolve' => (clone $base)->whereIn('complaint_status', [3, 4])->count(),
        ];
        $filter = strtolower($request->get('filter', 'all'));
        if ($filter === 'open') $base->where('complaint_status', 0);
        elseif ($filter === 'review') $base->where('complaint_status', 6);
        elseif ($filter === 'reject') $base->where('complaint_status', 5);
        elseif ($filter === 'resolve') $base->whereIn('complaint_status', [3, 4]);
        $statusNames = [0 => 'Open', 1 => 'Pending', 2 => 'Work Done', 3 => 'Complete', 4 => 'Closed', 5 => 'Reject', 6 => 'In Review'];
        $page = $base->with(['party:id,name,first_name,last_name', 'customer:id,customer_name,customer_number'])->latest('id')->paginate(25);
        $items = collect($page->items())->map(fn ($complaint) => [
            'id' => $complaint->id, 'date' => $complaint->complaint_date, 'number' => $complaint->complaint_number,
            'dealer' => $complaint->party?->name ?: trim(($complaint->party?->first_name ?? '') . ' ' . ($complaint->party?->last_name ?? '')),
            'end_user' => $complaint->end_user_name ?: $complaint->customer?->customer_name,
            'mobile' => $complaint->end_user_mobile ?: $complaint->customer?->customer_number,
            'category' => $complaint->category, 'size' => $complaint->product_size ?: $complaint->specification,
            'batch' => $complaint->batch_no_dom ?: $complaint->product_no, 'description' => $complaint->description,
            'received_through' => $complaint->complaint_recieve_via,
            'status' => $statusNames[(int) $complaint->complaint_status] ?? 'Open',
            'status_key' => match ((int) $complaint->complaint_status) {
                0 => 'open',
                5 => 'reject',
                3, 4 => 'complete',
                6 => 'review',
                default => 'pending',
            },
            'status_url' => match (true) {
                Auth::user()->can('complaint_edit') && (int) $complaint->complaint_status === 0
                    => route('complaints.edit', ['complaint' => $complaint->id, 'office_action' => 1]),
                (int) $complaint->complaint_status === 6 && $this->canReviewComplaint($complaint)
                    => route('complaints.edit', ['complaint' => $complaint->id, 'review_action' => 1]),
                Auth::user()->can('complaint_view') && in_array((int) $complaint->complaint_status, [3, 4], true)
                    => route('complaints.edit', ['complaint' => $complaint->id, 'view_action' => 1]),
                default => null,
            },
            'detail_url' => route('complaints.show', $complaint->id),
            'edit_url' => Auth::user()->can('complaint_edit') && in_array((int) $complaint->complaint_status, [0, 6], true) ? route('complaints.edit', $complaint->id) : null,
            'delete_url' => Auth::user()->can('complaint_delete') ? route('complaints.destroy', $complaint->id) : null,
        ]);
        return response()->json(['data' => $items, 'counts' => $counts, 'current_page' => $page->currentPage(), 'last_page' => $page->lastPage()]);
    }

    public function crmMobileExport(Request $request)
    {
        abort_if(Gate::denies('complaint_download'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $query = $this->crmComplaintQuery($request);
        $filter = strtolower($request->get('filter', 'all'));
        if ($filter === 'open') $query->where('complaint_status', 0);
        elseif ($filter === 'reject') $query->where('complaint_status', 5);
        elseif ($filter === 'resolve') $query->whereIn('complaint_status', [3, 4]);
        $statusNames = [0 => 'Open', 1 => 'Pending', 2 => 'Work Done', 3 => 'Complete', 4 => 'Closed', 5 => 'Reject', 6 => 'In Review'];
        return response()->streamDownload(function () use ($query, $statusNames) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Date', 'Complaint No.', 'Dealer', 'End User', 'Mobile', 'Category', 'Size', 'Batch/DOM', 'Nature', 'Received Through', 'Status']);
            $query->with(['party:id,name,first_name,last_name', 'customer:id,customer_name,customer_number'])->chunkById(500, function ($complaints) use ($output, $statusNames) {
                foreach ($complaints as $complaint) {
                    $dealer = $complaint->party?->name ?: trim(($complaint->party?->first_name ?? '') . ' ' . ($complaint->party?->last_name ?? ''));
                    fputcsv($output, [$complaint->complaint_date, $complaint->complaint_number, $dealer, $complaint->end_user_name ?: $complaint->customer?->customer_name, $complaint->end_user_mobile ?: $complaint->customer?->customer_number, $complaint->category, $complaint->product_size ?: $complaint->specification, $complaint->batch_no_dom ?: $complaint->product_no, $complaint->description, $complaint->complaint_recieve_via, $statusNames[(int) $complaint->complaint_status] ?? 'Open']);
                }
            }, 'id');
            fclose($output);
        }, 'complaints-' . now()->format('Y-m-d-His') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function getComplaints(ComplaintDataTable $dataTable, Request $request){

         $query = Complaint::with([
            'party',
            'service_center_details',
            'customer.pincodeDetails',
            'complaint_type_details',
            'product_details.categories',
            'division_details',
            'complaint_time_line', // Ensure this is included
            'service_bill',
            'purchased_branch_details',
            'product_details.categories',
            'createdbyname',
            'complaint_work_dones',
            'warranty_details',
            'assign_users'
        ])->latest()->newQuery();
        if (!userHasAllDataAccess() && !Auth::user()->hasRole('CRM_Support')) {
            $visibleUserIds = array_values(array_unique(array_merge(getUsersReportingToAuth(Auth::id()), [Auth::id()])));
            $query->where(fn ($scope) => $scope->whereIn('assign_user', $visibleUserIds)->orWhereIn('created_by', $visibleUserIds));
        }

        if (isset($request->complaint_date)) {
            $date = explode(' - ' , $request->complaint_date);
            if(isset($date)){
                try{
                    $complaintDate_start = Carbon::parse($date[0])->startOfDay()->format('Y-m-d H:i:s');
                    $complaintDate_end = Carbon::parse($date[1])->endOfDay()->format('Y-m-d H:i:s');
                    $query->whereBetween('complaint_date', [$complaintDate_start, $complaintDate_end]);
                }catch(\Exception $e){
                    
                }
            }

        }
        if (isset($request->complaint_number)) {
            $query->where('complaint_number', 'like', '%' . $request->complaint_number . '%');
        }
        if (!empty($request->service_center_name) && collect($request->service_center_name)->filter()->isNotEmpty()) {
            $query->whereIn('service_center', (array) $request->service_center_name);
        }
        if (!empty($request->assign_user) && collect($request->assign_user)->filter()->isNotEmpty()) {
            $query->whereIn('assign_user', (array) $request->assign_user);
        }
        if (isset($request->service_center_code)) {
            $query->whereHas('service_center_details', function($q) use ($request) {
                $q->where('customer_code', 'like', '%' . $request->service_center_code . '%');
            });
        }
        if (isset($request->seller)) {
            $query->where('seller', 'like', '%' . $request->seller . '%');
        }
        if (isset($request->customer_name)) {
            $query->whereHas('customer', function($q) use ($request) {
                $q->where('customer_name', 'like', '%' . $request->customer_name . '%');
            });
        }
        if (isset($request->customer_email)) {
            $query->whereHas('customer', function($q) use ($request) {
                $q->where('customer_email', 'like', '%' . $request->customer_email . '%');
            });
        }
        if (isset($request->customer_number)) {
            $query->whereHas('customer', function($q) use ($request) {
                $q->where('customer_number', 'like', '%' . $request->customer_number . '%');
            });
        }
        if (isset($request->customer_address)) {
            $query->whereHas('customer', function($q) use ($request) {
                $q->where('customer_address', 'like', '%' . $request->customer_address . '%');
            });
        }
        if (isset($request->customer_place)) {
            $query->whereHas('customer', function($q) use ($request) {
                $q->where('customer_place', 'like', '%' . $request->customer_place . '%');
            });
        }
        if (isset($request->customer_country)) {
            $query->whereHas('customer', function($q) use ($request) {
                $q->where('customer_country', 'like', '%' . $request->customer_country . '%');
            });
        }
        if (isset($request->customer_state)) {
            $query->whereHas('customer', function($q) use ($request) {
                $q->where('customer_state', 'like', '%' . $request->customer_state . '%');
            });
        }
        if (isset($request->customer_city)) {
            $query->whereHas('customer', function($q) use ($request) {
                $q->where('customer_city', 'like', '%' . $request->customer_city . '%');
            });
        }
        if (isset($request->pincode) && $request->pincode != '') {
            $query->whereHas('customer.pincodeDetails', function($query) use ($request) {
                $query->where('pincode', 'like', '%' . $request->pincode . '%'); // Filter pincode
            });
        }
        if (isset($request->customer_complaint_type) && $request->customer_complaint_type != '') {
            $query->whereHas('complaint_type_details', function($query) use ($request) {
                $query->where('name', 'like', '%' . $request->customer_complaint_type . '%'); // Filter pincode
            });
        }
        if (isset($request->category_name) && $request->category_name != '') {
            $query->whereHas('product_details.categories', function($query) use ($request) {
                $query->where('category_name', 'like', '%' . $request->category_name . '%'); // Filter pincode
            });
        }
        if (isset($request->product_name) && $request->product_name != '') {
            $query->whereHas('product_details', function($query) use ($request) {
                $query->where('product_name', 'like', '%' . $request->product_name . '%'); // Filter pincode
            });
        }
        if (isset($request->product_code) && $request->product_code != '') {
            $query->whereHas('product_details', function($query) use ($request) {
                $query->where('product_code', 'like', '%' . $request->product_code . '%'); // Filter pincode
            });
        }
        if (isset($request->product_serail_number)) {
            $query->where('product_serail_number', 'like', '%' . $request->product_serail_number . '%');
        }
        if (isset($request->specification) && $request->specification != '') {
            $query->whereHas('product_details', function($query) use ($request) {
                $query->where('specification', 'like', '%' . $request->specification . '%'); // Filter pincode
            });
        }
        if (isset($request->product_no) && $request->product_no != '') {
            $query->whereHas('product_details', function($query) use ($request) {
                $query->where('product_no', 'like', '%' . $request->product_no . '%'); // Filter pincode
            });
        }
         if (isset($request->phase) && $request->phase != '') {
            $query->whereHas('product_details', function($query) use ($request) {
                $query->where('phase', 'like', '%' . $request->phase . '%'); // Filter pincode
            });
        }
        if (isset($request->category_name_1) && $request->category_name_1 != '') {
            $query->whereHas('product_details.categories', function($query) use ($request) {
                $query->where('category_name', 'like', '%' . $request->category_name_1 . '%'); // Filter pincode
            });
        }
        if (isset($request->customer_bill_date)) {
            try{
                 $complaintDate = Carbon::parse($request->customer_bill_date)->format('Y-m-d');
                $query->whereDate('customer_bill_date', '=', $complaintDate);
            }catch(\Exception $e){
                
            }
        }
        if (isset($request->customer_bill_date_1)) {
             try{
                 $complaintDate = Carbon::parse($request->customer_bill_date_1)->format('Y-m-d');
                $query->whereDate('customer_bill_date', '=', $complaintDate);
            }catch(\Exception $e){
                
            }
        }
        if (isset($request->service_type)) {
            $query->where('service_type', 'like', '%' . $request->service_type . '%');
        }
        if (isset($request->last_update_date)) {
            try{
                 $complaintDate = Carbon::parse($request->last_update_date)->format('Y-m-d');
                 $query->whereDate('updated_at', '=', $complaintDate);
            }catch(\Exception $e){
                
            }
        }
        if (isset($request->service_status) && $request->service_status != '') {
            $query->whereHas('service_bill', function($query) use ($request) {
                $query->where('status', $request->service_status); // Filter pincode
            });
        }
        if (isset($request->description)) {
            $query->where('description', 'like', '%' . $request->description . '%');
        }

        if (isset($request->service_branch) && $request->service_branch != '') {
            $query->whereHas('purchased_branch_details', function ($subQuery) use ($request) {
                $subQuery->whereRaw("CONCAT(branch_code, ' ', branch_name) LIKE ?", ['%' . $request->service_branch . '%']);
            });
        }
        if (isset($request->purchased_party_name) && $request->purchased_party_name != '') {
            $query->whereHas('customer', function ($subQuery) use ($request) {
                $subQuery->whereRaw("CONCAT(customer_name, ' ', customer_number) LIKE ?", ['%' . $request->purchased_party_name . '%']);
            });
        }
        if (isset($request->warranty_bill)) {
            $query->where('warranty_bill', 'like', '%' . $request->warranty_bill . '%');
        }
        if($request->customer_bill_no){
            $query->where('customer_bill_no', 'like', '%' . $request->customer_bill_no . '%');
        }
        if($request->under_warranty){
            $query->where('under_warranty', 'like', '%' . $request->under_warranty . '%');
        }
        if (isset($request->service_type_1)) {
            $query->where('service_type', 'like', '%' . $request->service_type_1 . '%');
        }
        if (isset($request->company_sale_bill_no)) {
            $query->where('company_sale_bill_no', 'like', '%' . $request->company_sale_bill_no . '%');
        }
        if (isset($request->company_sale_bill_date)) {
            try{
                 $complaintDate = Carbon::parse($request->company_sale_bill_date)->format('Y-m-d');
                 $query->whereDate('company_sale_bill_date', '=', $complaintDate);
            }catch(\Exception $e){
                
            }
        }
        if (isset($request->register_by)) {
            $query->where('register_by', 'like', '%' . $request->register_by . '%');
        }
        if (isset($request->createdbyname_name) && $request->createdbyname_name != '') {
            $query->whereHas('createdbyname', function($query) use ($request) {
                $query->where('name', $request->createdbyname_name); // Filter pincode
            });
        }
        if (isset($request->created_at)) {
            try{
                 $complaintDate = Carbon::parse($request->created_at)->format('Y-m-d');
                 $query->whereDate('created_at', '=', $complaintDate);
            }catch(\Exception $e){

            }

        }
        if (isset($request->status) && $request->status != '') {
            $query->where('complaint_status', $request->status);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addIndexColumn()
            ->addColumn('status', function ($query) {
                if($query->complaint_status == '0'){
                    return '<a href="'.route('complaints.show', $query->id).'" value="' . $query->id . '" title="' . trans('panel.global.show') . ' Complaint"><span class="badge badge-secondary">Open</span></a>';
                }elseif($query->complaint_status == '1'){
                    return '<a href="'.route('complaints.show', $query->id).'" value="' . $query->id . '" title="' . trans('panel.global.show') . ' Complaint"><span class="badge badge-warning">Pending</span></a>';
                }elseif($query->complaint_status == '2'){
                    return '<a href="'.route('complaints.show', $query->id).'" value="' . $query->id . '" title="' . trans('panel.global.show') . ' Complaint"><span class="badge badge-info">Work Done</span></a>';
                }elseif($query->complaint_status == '3'){
                    return '<a href="'.route('complaints.show', $query->id).'" value="' . $query->id . '" title="' . trans('panel.global.show') . ' Complaint"><span class="badge badge-success">Completed</span></a>';
                }elseif($query->complaint_status == '4'){
                    return '<a href="'.route('complaints.show', $query->id).'" value="' . $query->id . '" title="' . trans('panel.global.show') . ' Complaint"><span class="badge badge-primary">Closed</span></a>';
                }elseif($query->complaint_status == '5'){
                    return '<a href="'.route('complaints.show', $query->id).'" value="' . $query->id . '" title="' . trans('panel.global.show') . ' Complaint"><span class="badge badge-danger">Canceled</span></a>';
                }
            })
            ->editColumn('created_at' , function($query){
                try {
                    return $query->created_at ? Carbon::parse($query->created_at)->format('d-m-Y h:i:s') : '';
                } catch (\Exception $e) {
                    return ''; // Return null if parsing fails
                }
            })
            ->addColumn('last_status', function ($query) {
                if($query->complaint_status == '0'){
                    return '<span class="badge badge-secondary">Open</span>';
                }elseif($query->complaint_status == '1'){
                    return '<span class="badge badge-warning">Pending</span>';
                }elseif($query->complaint_status == '2'){
                    return '<span class="badge badge-info">Work Done</span>';
                }elseif($query->complaint_status == '3'){
                    return '<span class="badge badge-success">Completed</span>';
                }elseif($query->complaint_status == '4'){
                    return '<span class="badge badge-primary">Closed</span>';
                }elseif($query->complaint_status == '5'){
                    return '<span class="badge badge-danger">Canceled</span>';
                }
            })
            ->addColumn('work_done_time', function ($query) {
                $date = $query->complaint_time_line->where('status',2)->sortByDesc('id')->first();
                if(isset($date)){
                   return Carbon::parse($date->created_at)->format('d-m-Y h:i a');
                } 
                return "NOT DONE";
            })
            ->addColumn('complaint_work_dones', function ($query) {
                $data = $query->complaint_work_dones->sortByDesc('id')->first();
                if(isset($data)){
                    return $data->done_by ?? '';
                } 
                return "NOT DONE";
            })
            ->addColumn('customer_pindcode', function ($query) {
                 return getPincode($query->customer->customer_pindcode)??'';    
            })
            ->addColumn('complaint_work_remark', function ($query) {
                $data = $query->complaint_work_dones->sortByDesc('id')->first();
                if(isset($data)){
                    return $data->remark ?? '';
                } 
                return "NOT DONE";
            })
            ->addColumn('pending_tat', function ($query) {
                $complaint_status_date = $query->complaint_time_line
                    ->where('status', '1')
                    ->sortByDesc('id') // Correct ordering method for collections
                    ->first();
              if(isset($complaint_status_date->created_at) && isset($query->created_at)){
                return calculatedTAT($complaint_status_date->created_at,$query->created_at);
              }
              return "00:00:00";
            })
            ->addColumn('open_tat', function ($query) {
                $complaint_status_date = $query->complaint_time_line
                    ->where('status', '0')
                    ->sortByDesc('id') // Correct ordering method for collections
                    ->first();
              if(isset($complaint_status_date->created_at) && isset($query->created_at)){
                return calculatedTAT($complaint_status_date->created_at,$query->created_at);
              }
              return "Action Not Performed";
            })
            ->addColumn('canceled_tat', function ($query) {
                $complaint_status_date = $query->complaint_time_line
                    ->where('status', '5')
                    ->sortByDesc('id') // Correct ordering method for collections
                    ->first();
              if(isset($complaint_status_date->created_at) && isset($query->created_at)){
                return calculatedTAT($complaint_status_date->created_at,$query->created_at);
              }
              return "Action Not Performed";
            })
             ->addColumn('work_done_tat', function ($query) {
                $complaint_status_date = $query->complaint_time_line
                    ->where('status', '2')
                    ->sortByDesc('id') // Correct ordering method for collections
                    ->first();
              if(isset($complaint_status_date->created_at) && isset($query->created_at)){
                return calculatedTAT($complaint_status_date->created_at,$query->created_at);
              }
              return "Action Not Performed";
            })
            ->addColumn('compleated_tat', function ($query) {
                $complaint_status_date = $query->complaint_time_line
                    ->where('status', '3')
                    ->sortByDesc('id') // Correct ordering method for collections
                    ->first();
              if(isset($complaint_status_date->created_at) && isset($query->created_at)){
                return calculatedTAT($complaint_status_date->created_at,$query->created_at);
              }
              return "Action Not Performed";
            })
            ->addColumn('close_tat', function ($query) {
                $complaint_status_date = $query->complaint_time_line
                    ->where('status', '4')
                    ->sortByDesc('id') // Correct ordering method for collections
                    ->first();
              if(isset($complaint_status_date->created_at) && isset($query->created_at)){
                return calculatedTAT($complaint_status_date->created_at,$query->created_at);
              }
              return "Action Not Performed";
            })
            ->addColumn('service_bill_status', function ($query) {
                if (!$query->service_bill) {
                    return "No Action"; // Handle the case where service_bill is null
                }

                switch ($query->service_bill->status) {
                    case '0':
                        return '<a href="' . route('service_bills.show', $query->service_bill->id) . '" title="Show Service Bill">
                                    <span class="badge badge-secondary">Draft</span>
                                </a>';
                    case '1':
                        return '<span class="badge badge-warning">Claimed</span>';
                    case '2':
                        return '<span class="badge badge-info">Customer Payable</span>';
                    case '3':
                        return '<span class="badge badge-success">Approved</span>';
                    case '4':
                        return '<span class="badge badge-danger">Cancelled</span>';
                    default:
                        return "No Action";
                }
            })
            ->addColumn('service_bill_date', function ($query) {
                if (!$query->service_bill) {
                    return "Not Done Yet"; // Handle the case where service_bill is null
                }
                if($query->service_bill->status == '3'){
                     return $query->service_bill->updated_at ?? '';
                }else{
                    return "Not Done Yet"; // Handle the case where service_bill is null
                }  
            })
             ->addColumn('service_center_remark', function ($query) {
                if (!isset($query->complaint_work_dones)) {
                    return "No remark"; // Handle the case where service_bill is null
                }

                $service_bill = $query->complaint_work_dones->sortByDesc('id')->first();
                if($service_bill){
                     return  $service_bill->remark;
                }else{
                    return "No remark"; // Handle the case where service_bill is null
                }
            })
           ->addColumn('service_branch', function ($query) {
                return ($query->purchased_branch_details->branch_code ?? '-') . ' ' . ($query->purchased_branch_details->branch_name ?? '-');
            })
           ->addColumn('work_complated_duration', function ($query) {
                $complaint_status = $query->complaint_time_line->where('status' , 3)->sortByDesc('id')->first();
                if(isset($complaint_status->created_at) && isset($query->created_at)){
                   return calculatedTAT($complaint_status->created_at,$query->created_at);
                }
                return "Not Completed Yet";
            })
           ->addColumn('open_duration', function ($query) {
                $complaint_status = $query->complaint_time_line->where('status' , 0)->sortByDesc('id')->first();
                if(isset($complaint_status->created_at) && isset($query->created_at)){
                   return calculatedTAT($complaint_status->created_at,$query->created_at);
                }
                return "Not Open Yet";
            })
            ->addColumn('closed_date', function ($query) {
                $complaint_status = $query->complaint_time_line->where('status' , 4)->sortByDesc('id')->first();
                if(isset($complaint_status->created_at)){
                    return getDateInIndFomate($complaint_status->created_at) ?? '';
                }
                return "Not Closed Yet";
            })
            ->addColumn('complaint_date', function ($query) {
                return date('d-m-Y', strtotime($query->complaint_date));
            })
            ->addColumn('complaint_number', function ($query) {
                if (auth()->user()->can(['complaint_view'])) {
                    $btn = ' <a href="'.route('complaints.show', $query->id).'" value="' . $query->id . '" title="' . trans('panel.global.show') . ' Complaint">
                                '.$query->complaint_number.'
                                </a>';
                }else{
                    $btn = $query->complaint_number;
                }
                // $btn = '';
                return '<div class="btn-group btn-group-sm" role="group" aria-label="Small button group">
                                ' . $btn . '
                            </div>';
            })
            ->editColumn('company_sale_bill_date' , function($query){
                 return getDateInIndFomate($query->company_sale_bill_date) ?? '';
            })
            ->rawColumns(['action', 'status','complaint_number' , 'service_bill_status' , 'service_bill_date'])
            ->make(true);
    }

    private function dealerOrDistributorTypeScope($query)
    {
        return $query->where(fn ($q) => $q
            ->where(fn ($dealer) => $dealer->whereRaw('LOWER(TRIM(type_name)) = ?', ['dealer'])->whereRaw('LOWER(TRIM(customertype_name)) = ?', ['dealer']))
            ->orWhereRaw('LOWER(TRIM(type_name)) = ?', ['distributor']));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        $visibleUserIds = array_values(array_unique(array_merge(getUsersReportingToAuth(auth()->id()), [auth()->id()])));
        $customerIds = EmployeeDetail::whereIn('user_id', $visibleUserIds)
            ->where(fn ($query) => $query->whereNull('active')->orWhere('active', 'Y'))->distinct()->pluck('customer_id');
        $dealers = Customers::with('customeraddress')->whereIn('id', $customerIds)->where('active', 'Y')
            ->whereHas('customertypes', fn ($query) => $this->dealerOrDistributorTypeScope($query))
            ->orderBy('name')->get();
        $categories = Category::where('active', 'Y')->orderBy('ranking')->orderBy('category_name')->get(['id', 'category_name']);
        $receivedThrough = Status::where('active', 'Y')->where('module', 'Complaint Received Through')->orderBy('display_name')->get();
        $today = now();
        $exampleComplaintNumber = '27/' . $today->format('md') . '/001';

        $editData = [];
        $complaintDate = now()->toDateString();
        $currentAttachments = collect();
        $visitReport = null;
        $officeActionEnabled = false;
        $officeActionMode = false;
        $reviewActionMode = false;
        $viewActionMode = false;
        $officeActionEditable = false;
        $canReview = false;
        return view('complaint.create_mobile', compact('dealers', 'categories', 'receivedThrough', 'exampleComplaintNumber', 'editData', 'complaintDate', 'currentAttachments', 'visitReport', 'officeActionEnabled', 'officeActionMode', 'reviewActionMode', 'viewActionMode', 'officeActionEditable', 'canReview'))->with('complaints', $this->complaint);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'dealer_id' => 'required|integer|exists:customers,id', 'complaint_date' => 'required|date',
            'alternate_number' => ['nullable', 'regex:/^[0-9]{10}$/'], 'end_user_name' => 'nullable|string|max:150',
            'end_user_mobile' => ['nullable', 'regex:/^[0-9]{10}$/'], 'technician_mobile' => ['nullable', 'regex:/^[0-9]{10}$/'],
            'product_category_id' => 'required|integer|exists:categories,id', 'product_size' => 'nullable|string|max:50',
            'size_unit' => 'required|in:MM,Inch', 'batch_no_dom' => 'nullable|string|max:100',
            'description' => 'required|string|max:5000', 'complaint_received_through_id' => 'required|integer|exists:statuses,id',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,heic,heif,webp,pdf|max:20480',
        ]);
        $category = Category::findOrFail($validated['product_category_id']);
        $received = Status::whereKey($validated['complaint_received_through_id'])->where('module', 'Complaint Received Through')->where('active', 'Y')->firstOrFail();
        $endUserId = null;
        if (!empty($validated['end_user_name']) || !empty($validated['end_user_mobile'])) {
            $endUser = !empty($validated['end_user_mobile']) ? EndUser::updateOrCreate(['customer_number' => $validated['end_user_mobile']], ['customer_name' => $validated['end_user_name'] ?? '']) : EndUser::create(['customer_name' => $validated['end_user_name']]);
            $endUserId = $endUser->id;
        }
        $complaint = DB::transaction(function () use ($validated, $category, $received, $endUserId) {
            $date = Carbon::parse($validated['complaint_date']); $prefix = '27/' . $date->format('md') . '/';
            $latest = Complaint::where('complaint_number', 'like', $prefix . '%')->lockForUpdate()->orderByDesc('id')->value('complaint_number');
            $parts = $latest ? explode('/', $latest) : []; $sequence = $latest ? ((int) end($parts) + 1) : 1;
            $data = ['complaint_number' => $prefix . str_pad($sequence, 3, '0', STR_PAD_LEFT), 'complaint_date' => $date->toDateString(),
                'party_name' => $validated['dealer_id'], 'end_user_id' => $endUserId, 'category' => $category->category_name,
                'specification' => trim(($validated['product_size'] ?? '') . ' ' . $validated['size_unit']), 'product_no' => $validated['batch_no_dom'] ?? null,
                'service_centre_remark' => $validated['technician_mobile'] ?? null, 'remark' => $validated['alternate_number'] ?? null,
                'description' => $validated['description'], 'complaint_recieve_via' => $received->display_name ?: $received->status_name,
                'complaint_status' => 0, 'created_by_device' => 'user', 'created_by' => auth()->id()];
            $complaintColumns = array_flip(Schema::getColumnListing('complaints'));
            foreach (['dealer_id', 'alternate_number', 'end_user_name', 'end_user_mobile', 'technician_mobile', 'product_category_id', 'product_size', 'size_unit', 'batch_no_dom', 'complaint_received_through_id'] as $column) if (isset($complaintColumns[$column])) $data[$column] = $validated[$column] ?? null;
            return Complaint::forceCreate($data);
        });
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment'); $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $fileName = 'complaint-' . $complaint->id . '-' . now()->format('YmdHis') . '.' . $extension;
            File::ensureDirectoryExists(public_path('uploads/complaints'), 0755, true); $file->move(public_path('uploads/complaints'), $fileName);
            if (Schema::hasColumn('complaints', 'attachment_path')) $complaint->forceFill(['attachment_path' => 'uploads/complaints/' . $fileName])->save();
        }
        return Redirect::to('complaints')->with('message_success', 'Complaint created successfully. Complaint number: ' . $complaint->complaint_number);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Complaint  $complaint
     * @return \Illuminate\Http\Response
     */
    public function show(Complaint $complaint)
    {
        $timelines = ComplaintTimeline::with('created_by_details')->where('complaint_id', $complaint->id)->orderBy('created_at', 'desc')->get();
        
        $assign_users = User::with(['roles' => function ($query) {
                $query->with('permissions');
            }])->select('id', 'name', 'employee_codes')
            ->get();
        $work_done = ComplaintWorkDone::where('complaint_id', $complaint->id)->latest()->first();
        $complete_complaint = ComplaintTimeline::where('complaint_id', $complaint->id)->where('status', '3')->latest()->first();
        $close_complaint = ComplaintTimeline::where('complaint_id', $complaint->id)->where('status', '4')->latest()->first();
        $service_bill = ServiceBill::with('service_bill_products')->where('complaint_id', $complaint->id)->latest()->first();
        $service_centers = Customers::where('customertype', '4')->select('id', 'name', 'customer_code')->get();
        $result = app(AjaxController::class)->getProductTimeInterval(new Request([
            'product_id' => $complaint->product_id,
            'sale_bill_date' => $complaint->customer_bill_date
        ]));
        $response = $result->getData(true);
        $attachments = $this->complaintAttachments($complaint);
        return view('complaint.show', compact('complaint', 'timelines', 'assign_users', 'service_centers', 'work_done', 'service_bill', 'complete_complaint', 'close_complaint' , 'response' , 'attachments'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Complaint  $complaint
     * @return \Illuminate\Http\Response
     */
    /**
     * Files attached to a complaint, from the media library (old flow)
     * and from the uploads folder path stored on the complaint (mobile flow).
     */
    private function complaintAttachments(Complaint $complaint)
    {
        $attachments = collect();
        if (!$complaint->exists) {
            return $attachments;
        }
        foreach ($complaint->getMedia('complaint_attach') as $media) {
            // Legacy rows can point at a disk or file that no longer resolves; skip those instead of failing the page.
            $url = rescue(fn () => $media->getFullUrl(), null, false);
            if (!$url) {
                continue;
            }
            $attachments->push(['url' => $url, 'type' => $media->mime_type === 'application/pdf' ? 'pdf' : 'image', 'name' => $media->file_name, 'label' => strtoupper(pathinfo($media->file_name, PATHINFO_EXTENSION) ?: 'FILE')]);
        }
        if ($uploaded = $this->fileAttachment($complaint->attachment_path)) {
            $attachments->push($uploaded);
        }
        return $attachments;
    }

    /**
     * A file stored under public/ described the same way as a media library item.
     */
    private function fileAttachment($path)
    {
        if (!$path || !file_exists(public_path($path))) {
            return null;
        }
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $type = $extension === 'pdf' ? 'pdf' : (in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif']) ? 'image' : 'file');
        return ['url' => asset($path), 'type' => $type, 'name' => basename($path), 'label' => strtoupper($extension ?: 'FILE')];
    }

    /**
     * Reviewing is the office side sign-off: approve/reject per authorised person and the final call.
     */
    private function canReviewComplaint(Complaint $complaint): bool
    {
        if (!Auth::user()->can('complaint_review')) {
            return false;
        }

        // looked up once per request, the listing asks for every row
        if ($this->reviewTeamIds === false) {
            $this->reviewTeamIds = salesTeamUserIds();
        }
        if ($this->reviewTeamIds === null) {
            return true;
        }

        // Sales Team: only a senior of the creator or assigned user reviews, never the creator
        $juniorIds = array_diff($this->reviewTeamIds, [(int) Auth::id()]);

        return (int) $complaint->created_by !== (int) Auth::id()
            && (in_array((int) $complaint->created_by, $juniorIds, true)
                || in_array((int) $complaint->assign_user, $juniorIds, true));
    }

    /**
     * Office action row of a complaint, or null when the feature table is not migrated yet.
     */
    private function complaintOfficeAction(Complaint $complaint)
    {
        return $complaint->exists && Schema::hasTable('complaint_office_actions') ? $complaint->office_action : null;
    }

    /**
     * Validation rules for the office action part of the complaint form.
     * Quantity, visit report and replacement quantity only matter when their answer is "Yes";
     * a visit report already on file counts, so it is not asked for again.
     */
    private function officeActionRules(Request $request, Complaint $complaint)
    {
        $hasVisitReport = (bool) optional($this->complaintOfficeAction($complaint))->visit_report_path;
        return [
            'material_provided' => 'nullable|in:Yes,No',
            'quantity_provided' => 'nullable|string|max:50|required_if:material_provided,Yes',
            'service_engineer_provided' => 'nullable|in:Yes,No',
            'visit_report' => [$hasVisitReport || $request->input('service_engineer_provided') !== 'Yes' ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,heic,heif,webp,pdf', 'max:20480'],
            'replacement' => 'nullable|in:Yes,No',
            'replacement_quantity' => 'nullable|string|max:50|required_if:replacement,Yes',
            'corrective_action' => 'nullable|string|max:5000',
            'preventive_action' => 'nullable|string|max:5000',
            'points_discussed' => 'nullable|string|max:5000',
            'customer_care_name' => 'nullable|string|max:150',
            'department_head_name' => 'nullable|string|max:150',
            'manager_name' => 'nullable|string|max:150',
            'final_decision' => 'nullable|string|max:5000',
            'department_head_decision' => 'nullable|in:Approved,Rejected',
            'manager_decision' => 'nullable|in:Approved,Rejected',
            'review_decision' => 'nullable|in:Resolve,Reject',
        ];
    }

    /**
     * Office action fields posted from the complaint form, stored against the complaint.
     * Returns true when the office action actually holds something.
     */
    private function saveOfficeAction(Request $request, Complaint $complaint, array $validated)
    {
        if (!Schema::hasTable('complaint_office_actions')) {
            return false;
        }
        $officeAction = $complaint->office_action;
        $data = [
            'material_provided' => $validated['material_provided'] ?? null,
            'quantity_provided' => ($validated['material_provided'] ?? null) === 'Yes' ? ($validated['quantity_provided'] ?? null) : null,
            'service_engineer_provided' => $validated['service_engineer_provided'] ?? null,
            'replacement' => $validated['replacement'] ?? null,
            'replacement_quantity' => ($validated['replacement'] ?? null) === 'Yes' ? ($validated['replacement_quantity'] ?? null) : null,
            'corrective_action' => $validated['corrective_action'] ?? null,
            'preventive_action' => $validated['preventive_action'] ?? null,
            'points_discussed' => $validated['points_discussed'] ?? null,
            'customer_care_name' => $validated['customer_care_name'] ?? null,
            'department_head_name' => $validated['department_head_name'] ?? null,
            'manager_name' => $validated['manager_name'] ?? null,
            'final_decision' => $validated['final_decision'] ?? null,
            'updated_by' => auth()->id(),
        ];
        if ($this->canReviewComplaint($complaint) && Schema::hasColumn('complaint_office_actions', 'review_decision')) {
            $data['department_head_decision'] = $validated['department_head_decision'] ?? null;
            $data['manager_decision'] = $validated['manager_decision'] ?? null;
            if (!empty($validated['review_decision'])) {
                $data['review_decision'] = $validated['review_decision'];
                $data['reviewed_by'] = auth()->id();
                $data['reviewed_at'] = now();
            }
        }
        if ($request->hasFile('visit_report')) {
            $file = $request->file('visit_report');
            $name = 'visit-report-' . $complaint->id . '-' . now()->format('YmdHis') . '.' . strtolower($file->getClientOriginalExtension() ?: 'jpg');
            File::ensureDirectoryExists(public_path('uploads/complaints/visit-reports'), 0755, true);
            $file->move(public_path('uploads/complaints/visit-reports'), $name);
            if ($officeAction && $officeAction->visit_report_path) File::delete(public_path($officeAction->visit_report_path));
            $data['visit_report_path'] = 'uploads/complaints/visit-reports/' . $name;
        } elseif ($data['service_engineer_provided'] !== 'Yes' && $officeAction && $officeAction->visit_report_path) {
            File::delete(public_path($officeAction->visit_report_path));
            $data['visit_report_path'] = null;
        }
        ComplaintOfficeAction::updateOrCreate(['complaint_id' => $complaint->id], $data);
        return collect($data)->except(['updated_by', 'reviewed_by', 'reviewed_at'])->filter(fn ($value) => $value !== null && $value !== '')->isNotEmpty();
    }

    public function edit(Complaint $complaint)
    {
        $requestedReviewAction = request()->boolean('review_action');
        $requestedViewAction = request()->boolean('view_action');
        abort_unless($requestedViewAction ? Auth::user()->can('complaint_view') : ($requestedReviewAction ? $this->canReviewComplaint($complaint) : Auth::user()->can('complaint_edit')), 403);
        abort_unless($requestedViewAction ? in_array((int) $complaint->complaint_status, [3, 4], true) : in_array((int) $complaint->complaint_status, [0, 6], true), 422, 'This complaint is not available for the requested action.');
        $visibleUserIds = array_values(array_unique(array_merge(getUsersReportingToAuth(auth()->id()), [auth()->id()])));
        $customerIds = EmployeeDetail::whereIn('user_id', $visibleUserIds)->where(fn ($query) => $query->whereNull('active')->orWhere('active', 'Y'))->distinct()->pluck('customer_id');
        $dealers = Customers::with('customeraddress')->whereIn('id', $customerIds)->where('active', 'Y')->whereHas('customertypes', fn ($query) => $this->dealerOrDistributorTypeScope($query))->orderBy('name')->get();
        $categories = Category::where('active', 'Y')->orderBy('ranking')->orderBy('category_name')->get(['id', 'category_name']);
        $receivedThrough = Status::where('active', 'Y')->where('module', 'Complaint Received Through')->orderBy('display_name')->get();
        $complaint->form_category_id = $complaint->product_category_id ?: Category::where('category_name', $complaint->category)->value('id');
        $complaint->form_received_id = $complaint->complaint_received_through_id ?: Status::where('module', 'Complaint Received Through')->where(fn ($query) => $query->where('display_name', $complaint->complaint_recieve_via)->orWhere('status_name', $complaint->complaint_recieve_via))->value('id');
        $exampleComplaintNumber = $complaint->complaint_number;
        $complaintDate = rescue(fn () => Carbon::parse($complaint->getRawOriginal('complaint_date'))->format('Y-m-d'), now()->toDateString(), false);
        $editData = [
            'dealer_id' => $complaint->party_name,
            'alternate_number' => $complaint->alternate_number ?: $complaint->remark,
            'end_user_name' => $complaint->end_user_name ?: optional($complaint->customer)->customer_name,
            'end_user_mobile' => $complaint->end_user_mobile ?: optional($complaint->customer)->customer_number,
            'technician_mobile' => $complaint->technician_mobile ?: $complaint->service_centre_remark,
            'product_category_id' => $complaint->form_category_id,
            'product_size' => $complaint->product_size ?: trim(preg_replace('/\s+(MM|Inch)$/i', '', $complaint->specification ?? '')),
            'size_unit' => $complaint->size_unit ?: (stripos($complaint->specification ?? '', 'inch') !== false ? 'Inch' : 'MM'),
            'batch_no_dom' => $complaint->batch_no_dom ?: $complaint->product_no,
            'description' => $complaint->description,
            'complaint_received_through_id' => $complaint->form_received_id,
        ];
        $officeAction = $this->complaintOfficeAction($complaint);
        foreach (['material_provided', 'quantity_provided', 'service_engineer_provided', 'replacement', 'replacement_quantity', 'corrective_action', 'preventive_action', 'points_discussed', 'customer_care_name', 'department_head_name', 'department_head_decision', 'manager_name', 'manager_decision', 'final_decision', 'review_decision'] as $field) {
            $editData[$field] = optional($officeAction)->{$field};
        }
        $visitReport = $this->fileAttachment(optional($officeAction)->visit_report_path);
        $officeActionEnabled = Schema::hasTable('complaint_office_actions');
        $officeActionMode = request()->boolean('office_action') && (int) $complaint->complaint_status === 0;
        $reviewActionMode = request()->boolean('review_action') && (int) $complaint->complaint_status === 6;
        $viewActionMode = request()->boolean('view_action') && in_array((int) $complaint->complaint_status, [3, 4], true);
        $officeActionEditable = $officeActionMode || ((int) $complaint->complaint_status === 6 && !$reviewActionMode);
        $canReview = $this->canReviewComplaint($complaint) && $reviewActionMode && Schema::hasColumn('complaint_office_actions', 'review_decision');
        $currentAttachments = $this->complaintAttachments($complaint);
        return view('complaint.create_mobile', compact('dealers', 'categories', 'receivedThrough', 'exampleComplaintNumber', 'editData', 'complaintDate', 'currentAttachments', 'visitReport', 'officeActionEnabled', 'officeActionMode', 'reviewActionMode', 'viewActionMode', 'officeActionEditable', 'canReview'))->with('complaints', $complaint);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Complaint  $complaint
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Complaint $complaint)
    {
        abort_unless($request->boolean('review_action_mode') ? $this->canReviewComplaint($complaint) : Auth::user()->can('complaint_edit'), 403);
        abort_unless(in_array((int) $complaint->complaint_status, [0, 6], true), 422, 'Only open or in review complaints can be edited.');
        if ($request->boolean('office_action_mode')) {
            abort_unless((int) $complaint->complaint_status === 0, 422, 'Office action can only be submitted for an open complaint.');
            $validated = $request->validate($this->officeActionRules($request, $complaint));
            unset($validated['department_head_decision'], $validated['manager_decision'], $validated['review_decision']);
            $this->saveOfficeAction($request, $complaint, $validated);
            $complaint->forceFill(['complaint_status' => 6])->save();
            ComplaintTimeline::create(['complaint_id' => $complaint->id, 'created_by' => auth()->id(), 'status' => '6']);
            return Redirect::to('complaints')->with('message_success', 'Office action submitted. Complaint moved to In Review.');
        }
        if ($request->boolean('review_action_mode')) {
            abort_unless($this->canReviewComplaint($complaint) && (int) $complaint->complaint_status === 6, 403);
            $validated = $request->validate([
                'department_head_decision' => 'nullable|in:Approved,Rejected',
                'manager_decision' => 'nullable|in:Approved,Rejected',
                'final_decision' => 'nullable|string|max:5000',
                'review_decision' => 'required|in:Resolve,Reject',
            ]);
            $officeAction = $this->complaintOfficeAction($complaint) ?: new ComplaintOfficeAction(['complaint_id' => $complaint->id]);
            $officeAction->forceFill([
                'department_head_decision' => $validated['department_head_decision'] ?? null,
                'manager_decision' => $validated['manager_decision'] ?? null,
                'final_decision' => $validated['final_decision'] ?? null,
                'review_decision' => $validated['review_decision'],
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'updated_by' => auth()->id(),
            ])->save();
            $status = $validated['review_decision'] === 'Resolve' ? 3 : 5;
            $complaint->forceFill(['complaint_status' => $status])->save();
            ComplaintTimeline::create(['complaint_id' => $complaint->id, 'created_by' => auth()->id(), 'status' => (string) $status, 'remark' => $validated['final_decision'] ?? null]);
            return Redirect::to('complaints')->with('message_success', $status === 3 ? 'Complaint completed successfully.' : 'Complaint rejected successfully.');
        }
        $complaintRules = ['dealer_id'=>'required|integer|exists:customers,id','alternate_number'=>['nullable','regex:/^[0-9]{10}$/'],'end_user_name'=>'nullable|string|max:150','end_user_mobile'=>['nullable','regex:/^[0-9]{10}$/'],'technician_mobile'=>['nullable','regex:/^[0-9]{10}$/'],'product_category_id'=>'required|integer|exists:categories,id','product_size'=>'nullable|string|max:50','size_unit'=>'required|in:MM,Inch','batch_no_dom'=>'nullable|string|max:100','description'=>'required|string|max:5000','complaint_received_through_id'=>'required|integer|exists:statuses,id','attachment'=>'nullable|file|mimes:jpg,jpeg,png,heic,heif,webp,pdf|max:20480'];
        $validated = $request->validate($complaintRules + ((int) $complaint->complaint_status === 6 ? $this->officeActionRules($request, $complaint) : []));
        unset($validated['department_head_decision'], $validated['manager_decision'], $validated['review_decision']);
        $category = Category::findOrFail($validated['product_category_id']);
        $received = Status::whereKey($validated['complaint_received_through_id'])->where('module','Complaint Received Through')->where('active','Y')->firstOrFail();
        $endUserId = $complaint->end_user_id;
        if (!empty($validated['end_user_name']) || !empty($validated['end_user_mobile'])) { $endUser = !empty($validated['end_user_mobile']) ? EndUser::updateOrCreate(['customer_number'=>$validated['end_user_mobile']],['customer_name'=>$validated['end_user_name']??'']) : EndUser::create(['customer_name'=>$validated['end_user_name']]); $endUserId=$endUser->id; }
        $data=['party_name'=>$validated['dealer_id'],'end_user_id'=>$endUserId,'category'=>$category->category_name,'specification'=>trim(($validated['product_size']??'').' '.$validated['size_unit']),'product_no'=>$validated['batch_no_dom']??null,'service_centre_remark'=>$validated['technician_mobile']??null,'remark'=>$validated['alternate_number']??null,'description'=>$validated['description'],'complaint_recieve_via'=>$received->display_name?:$received->status_name];
        $columns=array_flip(Schema::getColumnListing('complaints')); foreach(['dealer_id','alternate_number','end_user_name','end_user_mobile','technician_mobile','product_category_id','product_size','size_unit','batch_no_dom','complaint_received_through_id'] as $column) if(isset($columns[$column])) $data[$column]=$validated[$column]??null;
        $complaint->forceFill($data)->save();
        if($request->hasFile('attachment')){$file=$request->file('attachment');$name='complaint-'.$complaint->id.'-'.now()->format('YmdHis').'.'.strtolower($file->getClientOriginalExtension()?:'jpg');File::ensureDirectoryExists(public_path('uploads/complaints'),0755,true);$file->move(public_path('uploads/complaints'),$name);if(isset($columns['attachment_path']))$complaint->forceFill(['attachment_path'=>'uploads/complaints/'.$name])->save();}
        if ((int) $complaint->complaint_status === 6) $this->saveOfficeAction($request, $complaint, $validated);
        return Redirect::to('complaints')->with('message_success', 'Complaint updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Complaint  $complaint
     * @return \Illuminate\Http\Response
     */
    public function destroy(Complaint $complaint)
    {
        abort_unless(Auth::user()->can('complaint_delete'), 403);
        foreach(glob(public_path('uploads/complaints/complaint-'.$complaint->id.'-*'))?:[] as $file) File::delete($file);
        $complaint->clearMediaCollection('complaint_attach');
        $complaint->delete();
        return response()->json(['status'=>'success','message'=>'Complaint deleted successfully.']);
    }

    public function getComplaintNumber()
    {
        $currentYear = date('y');
        $nextYear = $currentYear + 1;
        $financialYear = "$currentYear-$nextYear";
        $latestComplaint = Complaint::where('complaint_number', 'like', "SEC/HO/$financialYear/%")
            ->orderBy('complaint_number', 'desc')
            ->first();

        if ($latestComplaint) {
            $lastComplaintNumber = explode('/', $latestComplaint->complaint_number);
            $nextComplaintNumber = intval(end($lastComplaintNumber)) + 1;
        } else {
            $nextComplaintNumber = 1;
        }

        $nextComplaintNumberPadded = str_pad($nextComplaintNumber, 3, '0', STR_PAD_LEFT);

        return "SEC/HO/$financialYear/$nextComplaintNumberPadded";
    }

    public function deleteAttachment(Request $request)
    {
        Media::where('id', $request->id)->delete();
        return response()->json(['status' => true]);
    }

    public function cancelComplaint(Request $request)
    {
        try {
            $compalint = Complaint::find($request->id);
            $compalint->complaint_status = '5';
            $compalint->save();

            ComplaintTimeline::create([
                'complaint_id' => $request->id,
                'created_by' => auth()->user()->id,
                'status' => '5',
            ]);

            return response()->json(['status' => 'success', 'message' => 'Complaint Status update successfully !']);
        } catch (\Throwable $th) {
            return response()->json(['status' => 'error', 'message' => $th->getMessage()]);
        }
    }

    public function pendingComplaint(Request $request)
    {
        try {
            $compalint = Complaint::find($request->id);
            $compalint->complaint_status = '1';
            $compalint->save();

            ComplaintTimeline::create([
                'complaint_id' => $request->id,
                'created_by' => auth()->user()->id,
                'status' => '1',
            ]);

            return response()->json(['status' => 'success', 'message' => 'Complaint Status update successfully !']);
        } catch (\Throwable $th) {
            return response()->json(['status' => 'error', 'message' => $th->getMessage()]);
        }
    }

    public function openComplaint(Request $request)
    {
        try {
            $compalint = Complaint::find($request->id);
            $compalint->complaint_status = '0';
            $compalint->save();

            ComplaintTimeline::create([
                'complaint_id' => $request->id,
                'created_by' => auth()->user()->id,
                'status' => '0',
            ]);

            return response()->json(['status' => 'success', 'message' => 'Complaint Status update successfully !']);
        } catch (\Throwable $th) {
            return response()->json(['status' => 'error', 'message' => $th->getMessage()]);
        }
    }

    public function complaint_download(Request $request)
    {
        abort_if(Gate::denies('complaint_download'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if (ob_get_contents()) ob_end_clean();
        ob_start();
        return Excel::download(new ComplaintExport($request), 'Complaint.xlsx');
    }

    public function work_done(Complaint $complaint)
    {
        return view('complaint.work_done', compact('complaint'));
    }

    public function work_done_submit(Request $request)
    {
        $word_done = ComplaintWorkDone::create([
            'complaint_id' => $request->complaint_id,
            'done_by' => $request->done_by,
            'remark' => $request->remark,
        ]);
        if ($request->work_done_attach && count($request->work_done_attach) > 0) {
            foreach ($request->work_done_attach as $file) {
                $customname = time() . '.' . $file->getClientOriginalExtension();
                $word_done->addMedia($file)
                    ->usingFileName($customname)
                    ->toMediaCollection('complaint_work_done_attach');
            }
        }

        $compalint = Complaint::find($request->complaint_id);
        $compalint->complaint_status = '2';
        $compalint->save();

        ComplaintTimeline::create([
            'complaint_id' => $request->complaint_id,
            'created_by' => auth()->user()->id,
            'remark' => $request->remark,
            'status' => '2',
        ]);

        return redirect()->route('complaints.show', $compalint->id);
    }

    public function assign_user(Request $request)
    {

        $compalint = Complaint::find($request->complaint_id);
        $compalint->assign_user = $request->user_id;
        $compalint->save();

        ComplaintTimeline::create([
            'complaint_id' => $request->complaint_id,
            'created_by' => auth()->user()->id,
            'remark' => $request->user_id,
            'status' => '100',
        ]);

        return response()->json(['status' => 'success', 'message' => 'User assign successfully.']);
    }

    public function assign_service_center(Request $request)
    {

        $compalint = Complaint::find($request->complaint_id);
        $compalint->service_center = $request->service_center_id;
        $compalint->save();

        ComplaintTimeline::create([
            'complaint_id' => $request->complaint_id,
            'created_by' => auth()->user()->id,
            'remark' => $request->service_center_id,
            'status' => '101',
        ]);

        // $this->sendMsgToServiceCenter($compalint);
        return response()->json(['status' => 'success', 'message' => 'Service Center assign successfully.']);
    }

    public function checkCompleteComplaint(Request $request)
    {
        $complaint = Complaint::find($request->id);
        return response()->json(['status' => 'success', 'message' => 'Take remark and complete complaint.']);
        if ($complaint) {
            $warranty = WarrantyActivation::where('product_serail_number', $complaint->product_serail_number)->where('status', '1')->first();
            $work_done = ComplaintWorkDone::where('complaint_id', $complaint->id)->latest()->first();
            $service_bill = ServiceBill::where('complaint_id', $request->id)->first();
            // if ($complaint->product_serail_number && !$complaint->product_serail_number) {
            //     return response()->json(['status' => 'error', 'message' => 'To complete this complaint, You need to add the product serial number first. <a href="' . route('complaints.edit', $request->id) . '" style="color:blue;">Click here</a> to add product serial number.']);
            // } else 
            if ($complaint->product_serail_number && !$warranty) {
                return response()->json(['status' => 'error', 'message' => 'To complete this complaint, You need to Activate Warranty. <a href="' . route('warranty_activation.create') . '?serial_no=' . $complaint->product_serail_number . '" style="color:blue;">Click here</a> to Activate Warranty.']);
            } else if (!$service_bill) {
                return response()->json(['status' => 'error', 'message' => 'To complete this complaint, You need to add service bill. <a href="' . route('service_bills.create') . '?complaint_id=' . $request->id . '" style="color:blue;">Click here</a> to add.']);
            } else {
                return response()->json(['status' => 'success', 'message' => 'Take remark and complete complaint.']);
            }
        } else {
            return response()->json(['status' => 'error', 'message' => 'Complaint Not Found.']);
        }
    }

    public function completeComplaint(Request $request)
    {
        $complaint = Complaint::find($request->id);
        if ($complaint) {
            $complaint->complaint_status = '3';
            $complaint->save();

            ComplaintTimeline::create([
                'complaint_id' => $request->id,
                'remark' => $request->remark,
                'created_by' => auth()->user()->id,
                'status' => '3',
            ]);
            return response()->json(['status' => 'success', 'message' => 'Complaint Complete Successfully.']);
        } else {
            return response()->json(['status' => 'error', 'message' => 'Complaint Not Found.']);
        }
    }
    public function closeComplaint(Request $request)
    {
        $complaint = Complaint::find($request->id);
        if ($complaint) {
            $complaint->complaint_status = '4';
            $complaint->save();

            ComplaintTimeline::create([
                'complaint_id' => $request->id,
                'remark' => $request->remark,
                'created_by' => auth()->user()->id,
                'status' => '4',
            ]);
            return response()->json(['status' => 'success', 'message' => 'Complaint Complete Successfully.']);
        } else {
            return response()->json(['status' => 'error', 'message' => 'Complaint Not Found.']);
        }
    }

    // add complaint notes 
    public function complaint_add_notes(Request $request){
        abort_if(Gate::denies('add_complaint_notes'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $request->validate([
            'complaint_id' => 'required',
            'complaint_notes' => 'required',
        ]);
        try{
             $compalint_time_line = ComplaintTimeline::create([
                  'complaint_id' => $request->complaint_id ?? '',
                  'created_by'   => Auth::user()->id,
                  'status'       => "Note" ,
                  'remark'       => $request->complaint_notes ?? NULL
            ]);  
            return Redirect::to('complaints/' . $request->complaint_id)->with('message_success', 'Complaint Notes Added Successfully');
        }catch(\Exception $e){
            return redirect()->back()->withErrors($e->getMessage())->withInput();
        }
    }

    // send message
    private function sendMsgToServiceCenter($compalint){
        $complaint_number = $compalint->complaint_number ?? '-';
        $service          = $compalint->service_type ?? '-';
        $model_no         = $compalint->product_details->model_no ?? '-';
        $serial_number    = $compalint->product_serail_number ?? '-';
        $customer_name    = $compalint->customer->customer_name  ?? '';
        $customer_city    = $compalint->customer->customer_city ?? '';

        $customer_location = 'Dist. ' . 
            ($compalint->customer->customer_district ?? '-') . ' ' . 
            ($compalint->customer->customer_state ?? '-');

        $customer_contact = ($compalint->customer->customer_number ?? '-');
        $SenderId         = "SILCCD";
        $mobile_no        = $compalint->service_center_details->mobile ?? '';
        $service_center_mobile   = isset($compalint->service_center_details->mobile) ? $compalint->service_center_details->mobile  : '-';

        $template = 'CN:'.$complaint_number.' SN:'.$serial_number.' Model:'.$model_no.' Assigned,Ser:'.$service.',Cus:'.$customer_name .'['. $customer_contact . '],' . $customer_city .'.Silver Consumer Electricals Ltd';

        $encoded_template = urlencode($template);
        $message_res = sendMessageByInfisms($service_center_mobile , $encoded_template , $SenderId);
        // $this->sendMsgToCustomer($compalint , $type=2);
    }

    private function sendMsgToCustomer($compalint , $type=1){
        $complaint_number = $compalint->complaint_number ?? '-';
        $service          = $compalint->service_type ?? '-';
        $serial_number    = $compalint->product_serail_number ?? '-';
        $product_code     = $compalint->product_code ?? '-';
        $model_no         = $compalint->product_details->model_no ?? '-';
        $divisions_name   = $compalint->product_details->categories->category_name ?? '';
        $service_center   = isset($compalint->service_center_details->name) ? $compalint->service_center_details->name  : '-';
        $service_center_code   = isset($compalint->service_center_details->customer_code) ? $compalint->service_center_details->customer_code  : '-';
        $service_center_mobile   = isset($compalint->service_center_details->mobile) ? $compalint->service_center_details->mobile  : '-';
        $SenderId         = "SILCCD";
        $mobile_no        = $compalint->customer->customer_number ?? '';
        $service_center_city = $compalint->service_center_details->customeraddress->cityname->city_name ?? '-';

        if($type == 1){
            $template = 'CN:'.$complaint_number.' Registered,SN:'.$serial_number.',Model:'.$model_no.',Ser:'.$service.',Div:'.$divisions_name.'.Team call You soon.Silver Consumer Electricals Ltd';
        }else if($type == 2){
            $template = 'CN:'.$complaint_number.' assigned to ASC:'.$service_center.','.$service_center_city.', Mob:'.$service_center_mobile.'.Silver Consumer Electricals Ltd';
        }
        $encoded_template = urlencode($template);
        $message_res = sendMessageByInfisms($mobile_no , $encoded_template , $SenderId);

        if(isset($message_res) && $message_res["status"] = "success"){
             try{
                 $compalint_time_line = ComplaintTimeline::create([
                      'complaint_id' => $compalint->id ?? '',
                      'created_by'   => Auth::user()->name,
                      'status'       => "587" ,
                      'remark'       => $template ??'',
                ]);  
            }catch(\Exception $e){
               
            }
        }
    }
}
