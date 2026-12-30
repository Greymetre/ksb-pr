<?php

namespace App\Http\Controllers\Api;

use App\Exports\OrderEmailExport;
use App\Http\Controllers\Controller;
use App\Mail\OrderMailWithAttachment;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Carbon\Carbon;
use App\Models\CustomerType;
use App\Models\ParentDetail;
use App\Services\OrderPartyResolver;
use Illuminate\Validation\ValidationException;
use Validator;
use Gate;
use App\Models\Order;
use App\Models\OrderDetails;
use App\Models\Attachment;
use App\Models\Cart;
use App\Models\Customers;
use App\Models\Product;
use App\Models\User;
use App\Models\Sales;
use App\Models\Status;
use App\Models\CheckIn;
// use App\Models\CheckIn;
// use App\Models\CheckIn;
use Excel;
use Illuminate\Support\Facades\Mail;
use stdClass;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function __construct()
    {
        $this->orders = new Order();

        $this->successStatus = 200;
        $this->created = 201;
        $this->accepted = 202;
        $this->noContent = 204;
        $this->badrequest = 400;
        $this->unauthorized = 401;
        $this->notFound = 404;
        $this->notactive = 406;
        $this->internalError = 500;
    }

    private function applyOrderAccessScope($query, User $user)
    {
        if (method_exists($user, 'hasRole') && $user->hasRole('Distributor')) {
            return $query->where('seller_id', $user->customerid);
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Customer Dealer')) {
            return $query->where('seller_id', $user->customerid);
        }

        if (method_exists($user, 'hasRole') && (
            $user->hasRole('superadmin') ||
            $user->hasRole('Admin') ||
            $user->hasRole(['Sub_Admin', 'SubAdmin']) ||
            $user->hasRole('Sub billing')
        )) {
            return $query;
        }

        $userIds = getUsersReportingToAuth($user->id);

        return $query->where(function ($q) use ($userIds) {
            $q->whereIn('created_by', $userIds)
                ->orWhereIn('executive_id', $userIds);
        });
    }

    private function findAccessibleOrder($id, User $user): ?Order
    {
        return $this->applyOrderAccessScope(Order::query(), $user)->find($id);
    }

    private function customerDisplayName($customer): string
    {
        if (!$customer) {
            return '';
        }

        $personName = trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? ''));

        return $customer->name ?: ($personName ?: ($customer->customer_code ?: ($customer->mobile ?: '')));
    }

    private function customerSummary($customer): ?array
    {
        if (!$customer) {
            return null;
        }

        return [
            'id' => $customer->id,
            'name' => $this->customerDisplayName($customer),
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'mobile' => $customer->mobile,
            'contact_number' => $customer->contact_number,
            'email' => $customer->email,
            'customer_code' => $customer->customer_code,
            'customer_type_id' => $customer->customertype,
            'customer_type' => optional($customer->customertypes)->customertype_name,
            'profile_image' => $customer->profile_image,
            'shop_image' => $customer->shop_image,
            'address' => optional($customer->customeraddress)->full_address,
            'city' => optional(optional($customer->customeraddress)->cityname)->city_name,
            'state' => optional(optional($customer->customeraddress)->statename)->state_name,
        ];
    }

    public function getOrderCustomerTypes()
    {
        $types = CustomerType::where('active', 'Y')
            ->select('id', 'customertype_name', 'type_name')
            ->withCount(['customers' => fn ($query) => $query->where('active', 'Y')])
            ->orderBy('customertype_name')
            ->get()
            ->map(fn ($type) => [
                'id' => $type->id,
                'name' => $type->customertype_name,
                'type_name' => $type->type_name,
                'requires_parent_customer' => $type->isRetailer(),
                'customers_count' => $type->customers_count,
            ]);

        return response()->json(['status' => 'success', 'data' => $types], $this->successStatus);
    }

    public function getOrderCustomers(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_type_id' => 'nullable|integer|exists:customer_types,id',
            'parent_of' => 'nullable|integer|exists:customers,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()], $this->badrequest);
        }

        $query = Customers::with(['customertypes', 'customeraddress.cityname', 'customeraddress.statename'])
            ->where('active', 'Y');
        $assignedParentIds = collect();

        if ($request->filled('parent_of')) {
            $assignedParentIds = ParentDetail::where('customer_id', $request->integer('parent_of'))
                ->pluck('parent_id')
                ->map(fn ($id) => (int) $id);
            $query->whereHas('customertypes', fn ($typeQuery) => $typeQuery
                    ->where('active', 'Y')
                    ->nonRetailer());
        } elseif ($request->filled('customer_type_id')) {
            $query->where('customertype', $request->integer('customer_type_id'));
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(fn ($searchQuery) => $searchQuery
                ->where('name', 'LIKE', "%{$search}%")
                ->orWhere('customer_code', 'LIKE', "%{$search}%")
                ->orWhere('mobile', 'LIKE', "%{$search}%"));
        }

        if ($assignedParentIds->isNotEmpty()) {
            $assignedList = $assignedParentIds->implode(',');
            $query->orderByRaw("CASE WHEN customers.id IN ({$assignedList}) THEN 0 ELSE 1 END");
        }

        $pageSize = min(max($request->integer('page_size') ?: 20, 1), 100);
        $customers = $query->orderBy('name')->paginate($pageSize);
        $customers->getCollection()->transform(function ($customer) use ($assignedParentIds) {
            $summary = $this->customerSummary($customer);
            $summary['is_assigned_parent'] = $assignedParentIds->contains((int) $customer->id);

            return $summary;
        });

        return response()->json(['status' => 'success', 'data' => $customers], $this->successStatus);
    }

    public function getOrderList(Request $request)
    {
        try {
            $user = $request->user();
            $user_id = $user->id;
            $customer_id = $request->customer_id ?? '';
            $user_ids = getUsersReportingToAuth($user->id);
            $pageSize = min(max($request->integer('pageSize', 10), 1), 100);
            $query = $this->orders->latest()
                ->with([
                    'buyerCustomer.customertypes',
                    'buyerCustomer.customeraddress.cityname',
                    'buyerCustomer.customeraddress.statename',
                    'sellerCustomer.customertypes',
                    'sellerCustomer.customeraddress.cityname',
                    'sellerCustomer.customeraddress.statename',
                    'orderdetails.products',
                    'statusname',
                    'createdbyname',
                ]);
            $start_date = $request->startdate ?? '';
            $end_date   = $request->enddate ?? '';
            $selecteduser_id = $request->user_id ?? '';
            $selectedstatus_id = $request->status_id ?? '';

            if (!empty($start_date) && !empty($end_date)) {
                $startDate = date('Y-m-d', strtotime($start_date));
                $endDate = date('Y-m-d', strtotime($end_date));
                $query->whereDate('order_date', '>=', $startDate)
                    ->whereDate('order_date', '<=', $endDate);
            }

            if (!empty($customer_id)) {
                $query->where(function ($query) use ($customer_id) {
                    $query->where('buyer_id', '=', $customer_id)
                        ->orWhere('seller_id', '=', $customer_id);
                });
            }

            if (!empty($selecteduser_id) && in_array((int) $selecteduser_id, array_map('intval', $user_ids), true)) {
                $query->where('created_by', $selecteduser_id);
            } else {
                $query->whereIn('created_by', $user_ids);
            }

            if ((isset($selectedstatus_id) || $selectedstatus_id == 0) && $selectedstatus_id != '') {
                if ($selectedstatus_id == 0) {
                    $query->whereNull('status_id');
                } else {
                    $query->where('status_id', $selectedstatus_id);
                }
            }

            if ($request->filled('global_search')) {
                $search = trim((string) $request->global_search);
                $like = "%{$search}%";
                $matchesPending = stripos('Pending', $search) !== false;

                $customerSearch = function ($customerQuery) use ($like) {
                    $customerQuery->where(function ($customer) use ($like) {
                        $customer->where('name', 'like', $like)
                            ->orWhere('first_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)
                            ->orWhereRaw("CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) like ?", [$like])
                            ->orWhere('mobile', 'like', $like)
                            ->orWhere('contact_number', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhere('customer_code', 'like', $like)
                            ->orWhere('customertype', 'like', $like)
                            ->orWhereHas('customertypes', function ($type) use ($like) {
                                $type->where('customertype_name', 'like', $like)
                                    ->orWhere('type_name', 'like', $like);
                            })
                            ->orWhereHas('customeraddress', function ($address) use ($like) {
                                $address->where('address1', 'like', $like)
                                    ->orWhere('address2', 'like', $like)
                                    ->orWhere('landmark', 'like', $like)
                                    ->orWhere('locality', 'like', $like)
                                    ->orWhere('zipcode', 'like', $like)
                                    ->orWhereHas('cityname', fn ($city) => $city->where('city_name', 'like', $like))
                                    ->orWhereHas('statename', fn ($state) => $state->where('state_name', 'like', $like))
                                    ->orWhereHas('districtname', fn ($district) => $district->where('district_name', 'like', $like))
                                    ->orWhereHas('countryname', fn ($country) => $country->where('country_name', 'like', $like))
                                    ->orWhereHas('pincodename', fn ($pincode) => $pincode->where('pincode', 'like', $like));
                            });
                    });
                };

                $query->where(function ($searchQuery) use ($like, $matchesPending, $customerSearch) {
                    $searchQuery->where('orders.id', 'like', $like)
                        ->orWhere('orders.seller_id', 'like', $like)
                        ->orWhere('orders.buyer_id', 'like', $like)
                        ->orWhere('orders.orderno', 'like', $like)
                        ->orWhere('orders.order_date', 'like', $like)
                        ->orWhere('orders.completed_date', 'like', $like)
                        ->orWhere('orders.total_qty', 'like', $like)
                        ->orWhere('orders.shipped_qty', 'like', $like)
                        ->orWhere('orders.grand_total', 'like', $like)
                        ->orWhere('orders.sub_total', 'like', $like)
                        ->orWhere('orders.order_remark', 'like', $like)
                        ->orWhere('orders.status_id', 'like', $like)
                        ->orWhere('orders.created_by', 'like', $like)
                        ->orWhereHas('buyerCustomer', $customerSearch)
                        ->orWhereHas('sellerCustomer', $customerSearch)
                        ->orWhereHas('createdbyname', fn ($creator) => $creator->where('name', 'like', $like))
                        ->orWhereHas('statusname', function ($status) use ($like) {
                            $status->where('status_name', 'like', $like)
                                ->orWhere('display_name', 'like', $like);
                        })
                        ->orWhereHas('orderdetails', function ($detail) use ($like) {
                            $detail->where('id', 'like', $like)
                                ->orWhere('product_id', 'like', $like)
                                ->orWhere('quantity', 'like', $like)
                                ->orWhere('price', 'like', $like)
                                ->orWhere('line_total', 'like', $like)
                                ->orWhereHas('products', function ($product) use ($like) {
                                    $product->where('product_name', 'like', $like);
                                });
                        });

                    if ($matchesPending) {
                        $searchQuery->orWhereNull('orders.status_id');
                    }
                });
            }


            // dd($query->toSql(), $selecteduser_id, $customer_id);
            // dd($request->all());
            $db_data = $query->paginate($pageSize);
            $data = collect([]);
            $users = User::whereDoesntHave('roles', function ($q) {
                $q->whereIn('id', config('constants.customer_roles'));
            })->where('active', 'Y')->whereIn('id', $user_ids)->select('id', 'name')->orderBy('name', 'asc')->get();
            $all_status = [['id' => '0', 'name' => 'Pending'], ['id' => '1', 'name' => 'Dispatched'], ['id' => '2', 'name' => 'Partially Dispatched'], ['id' => '3', 'name' => 'Full Dispatch'], ['id' => '4', 'name' => 'Cancel']];
            if ($db_data->isNotEmpty()) {
                foreach ($db_data as $key => $value) {


                    $order_details = [];

                    $grand_total = 0;

                    if ($value->orderdetails) {
                        foreach ($value->orderdetails as $detail) {

                            $line_total = $detail->line_total ?? 0;

                            $order_details[] = [
                                'order_detail_id' => $detail->id,
                                'product_id' => $detail->product_id,
                                'product_name' => $detail->products->product_name ?? '',
                                'quantity' => $detail->quantity ?? 0,
                                'price' => $detail->price ?? 0,
                                'line_total' => $line_total,
                            ];

                            // 👇 add all line_total
                            $grand_total += $line_total;
                        }
                    }

                    $seller = $this->customerSummary($value->sellerCustomer);
                    $buyer = $this->customerSummary($value->buyerCustomer);

                    $data->push([
                        'order_id' => isset($value['id']) ? $value['id'] : 0,
                        'seller_id'    => $value->seller_id ?? null,
                        'seller_name'  => $seller['name'] ?? '',
                        'seller_mobile' => $seller['mobile'] ?? null,
                        'seller_customer' => $seller,
                        'buyer_id'     => $value->buyer_id ?? null,
                        'buyer_name'   => $buyer['name'] ?? '',
                        'buyer_mobile' => $buyer['mobile'] ?? null,
                        'buyer_customer' => $buyer,
                        // 'total_qty' => isset($value['total_qty']) ? $value['total_qty'] : 0,
                        'total_qty' => $value->orderdetails->sum('quantity') ?? 0,
                        'shipped_qty' => isset($value['shipped_qty']) ? $value['shipped_qty'] : 0,
                        'orderno' => isset($value['orderno']) ? $value['orderno'] : '',
                        'order_date' => isset($value['order_date']) ? $value['order_date'] : '',
                        'completed_date' => isset($value['completed_date']) ? $value['completed_date'] : '',
                        'grand_total' => $grand_total,
                        'sub_total' => isset($value['sub_total']) ? $value['sub_total'] : 0.00,
                        'order_remark' => isset($value['order_remark']) ? $value['order_remark'] : '',
                        'order_status' => isset($value['statusname']) ? $value['statusname']['status_name'] : 'Pending',
                        'order_status_id' => (isset($value['status_id']) && $value['status_id'] != NULL) ? $value['status_id'] : '0',
                        'order_details' => $order_details,
                        'creatd_by'    => isset($value['createdbyname']) ? $value['createdbyname']['name'] : '',
                    ]);
                }
                return response()->json(['status' => 'success', 'message' => 'Data retrieved successfully.', 'data' => $data, 'users' => $users,  'all_status' => $all_status], $this->successStatus);
            }
            return response(['status' => 'error', 'message' => 'No Record Found.', 'data' => $data, 'users' => $users, 'all_status' => $all_status], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function getOrderDetails(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required|exists:orders,id',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
            }
            $user = $request->user();
            $user_id = $user->id;
            $order_id = $request->input('order_id');
            $data = $this->applyOrderAccessScope($this->orders->with(
                'orderdetails',
                'orderdetails.products',
                'statusname',
                'orderdetails.productdetails',
                'createdbyname',
                'getsalesdetail',
                'buyerCustomer.customertypes',
                'buyerCustomer.customeraddress.cityname',
                'buyerCustomer.customeraddress.statename',
                'sellerCustomer.customertypes',
                'sellerCustomer.customeraddress.cityname',
                'sellerCustomer.customeraddress.statename'
            ), $user)
                ->where('id', $order_id)
                ->first();

            if (!$data) {
                return response()->json(['status' => 'error', 'message' => 'Order not found.'], $this->notFound);
            }

            $salesdetails = Sales::where('order_id', $order_id)->first() ?? [];
            $seller = $this->customerSummary($data->sellerCustomer);
            $buyer = $this->customerSummary($data->buyerCustomer);
            // Later when preparing response:
            $data['seller_name']    = $seller['name'] ?? '';
            $data['seller_mobile'] = $seller['mobile'] ?? null;
            $data['seller_address'] = $seller['address'] ?? '';
            $data['seller_customer'] = $seller;

            $data['buyer_name']     = $buyer['name'] ?? '';
            $data['buyer_mobile'] = $buyer['mobile'] ?? null;
            $data['buyer_address']  = $buyer['address'] ?? '';
            $data['buyer_customer'] = $buyer;

            $data['schme_amount'] = (string)$data['schme_amount'];
            $data['schme_val'] = (string)$data['schme_val'];
            $data['order_status'] = isset($data['statusname']) ? $data['statusname']['status_name'] : 'Pending';
            $data['dispatch_date'] = isset($salesdetails) ? (isset($salesdetails['dispatch_date']) ? Carbon::parse($salesdetails['dispatch_date'])->format('d-m-Y') : '') : '';
            $data['lr_no'] = isset($salesdetails) ? isset($salesdetails['lr_no']) ? (string)$salesdetails['lr_no']  : '' : '';
            $data['invoice_no'] = isset($salesdetails) ? (isset($salesdetails['invoice_no']) ? $salesdetails['invoice_no']  : '') : '';
            $data['invoice_date'] = isset($salesdetails) ? (isset($salesdetails['invoice_date']) ? Carbon::parse($salesdetails['invoice_date'])->format('d-m-Y') : '') : '';
            $data['transport_name'] = isset($salesdetails) ? (isset($salesdetails['transport_details']) ? $salesdetails['transport_details']  : '') : '';
            $data['ebd_amount'] = (string)$data['ebd_amount'];
            $data['ebd_discount'] = (string)$data['ebd_discount'];
            $data['special_discount'] = (string)$data['special_discount'];
            $data['special_amount'] = (string)$data['special_amount'];
            $data['cluster_discount'] = (string)$data['cluster_discount'];
            $data['cluster_amount'] = (string)$data['cluster_amount'];
            $data['deal_discount'] = (string)$data['deal_discount'];
            $data['deal_amount'] = (string)$data['deal_amount'];
            $data['distributor_discount'] = (string)$data['distributor_discount'];
            $data['distributor_amount'] = (string)$data['distributor_amount'];
            $data['frieght_discount'] = (string)$data['frieght_discount'];
            $data['frieght_amount'] = (string)$data['frieght_amount'];
            $data['cash_discount'] = (string)$data['cash_discount'];
            $data['cash_amount'] = (string)$data['cash_amount'];
            $data['total_discount'] = (string)$data['total_discount'];
            $data['total_amount'] = (string)$data['total_amount'];
            $data['gst5_amt'] = (string)$data['gst5_amt'];
            $data['gst12_amt'] = (string)$data['gst12_amt'];
            $data['gst18_amt'] = (string)$data['gst18_amt'];
            $data['gst28_amt'] = (string)$data['gst28_amt'];
            $data['status_id'] = ($data['status_id'] && $data['status_id'] != NULL) ? (string)$data['status_id'] : "0";
            $data['address_id'] = (string)$data['address_id'];
            $data['suc_del'] = (string)$data['suc_del'];
            $data['gst_amount'] = (string)$data['gst_amount'];
            $data['order_remark'] = (string)$data['order_remark'];
            $data['dod_discount'] = (string)$data['dod_discount'];
            $data['special_distribution_discount'] = (string)$data['special_distribution_discount'];
            $data['distribution_margin_discount'] = (string)$data['distribution_margin_discount'];
            $data['total_fan_discount'] = (string)$data['total_fan_discount'];
            $data['total_fan_discount_amount'] = (string)$data['total_fan_discount_amount'];
            $data['cash_discount'] = (string)$data['cash_discount'];
            $data['cash_amount'] = (string)$data['cash_amount'];
            $data['product_cat_id'] = (string)$data['product_cat_id'];
            $data['extra_discount_amount'] = isset($data['extra_discount_amount']) && $data['extra_discount_amount'] > 0  ? (string)$data['extra_discount_amount'] : '';
            $data['special_distribution_discount_amount'] = isset($data['special_distribution_discount_amount']) && $data['special_distribution_discount_amount'] > 0  ? (string)$data['special_distribution_discount_amount'] : '';
            $data['distribution_margin_discount_amount'] = isset($data['distribution_margin_discount_amount']) && $data['distribution_margin_discount_amount'] > 0  ? (string)$data['distribution_margin_discount_amount'] : '';
            $data['fan_extra_discount'] = isset($data['fan_extra_discount']) && $data['fan_extra_discount'] > 0  ? (string)$data['fan_extra_discount'] : '';
            $data['fan_extra_discount_amount'] = isset($data['fan_extra_discount_amount']) && $data['fan_extra_discount_amount'] > 0  ? (string)$data['fan_extra_discount_amount'] : '';
            $data['cash_discount'] = isset($data['cash_discount']) && $data['cash_discount'] > 0  ? (string)$data['cash_discount'] : '';
            $data['cash_amount'] = isset($data['cash_amount']) && $data['cash_amount'] > 0  ? (string)$data['cash_amount'] : '';
            $data['dod_discount_amount'] = isset($data['dod_discount_amount']) && $data['dod_discount_amount'] > 0  ? (string)$data['dod_discount_amount'] : '';


            if (!empty($data['orderdetails'])) {
                $orderdetails = collect([]);
                foreach ($data['orderdetails'] as $key => $value) {
                    $orderdetails->push([
                        'orderdetail_id' => isset($value['id']) ? $value['id'] : 0,
                        'product_id' =>  isset($value['product_id']) ? $value['product_id'] : 0,
                        'product_name' =>  isset($value['products']['product_name']) ? $value['products']['product_name'] : '',
                        'product_image' =>  isset($value['products']['product_image']) ? $value['products']['product_image'] : '',
                        'product_detail_id' =>  isset($value['product_detail_id']) ? $value['product_detail_id'] : $value['product_id'],
                        //'detail_title' =>  isset($value['productdetails']['detail_title']) ? $value['productdetails']['detail_title'] : '',
                        'detail_title' =>  isset($value['products']['product_no']) ? $value['products']['product_no'] : '',
                        'quantity' =>  isset($value['quantity']) ? $value['quantity'] : 0,
                        'ebd_amount' =>  isset($value['price']) ? $value['price'] : 0.00,
                        'gst' =>  isset($value['products']['productpriceinfo']) ? $value['products']['productpriceinfo']['gst'] : 0,
                        'shipped_qty'  =>  isset($value['shipped_qty']) ? $value['shipped_qty'] : 0,
                        'price'  =>  isset($value['price']) ? $value['price'] : 0.00,
                        'tax_amount'  =>  isset($value['tax_amount']) ? $value['tax_amount'] : 0.00,
                        'line_total'  =>  isset($value['line_total']) ? $value['line_total'] : 0.00,
                        'status_id'  =>  isset($value['status_id']) ? $value['status_id'] : 0,
                        'specification' => isset($value['products']['suc_del']) ? $value['products']['suc_del'] : '',
                        'part_no' => isset($value['products']['part_no']) ? $value['products']['part_no'] : '',
                        'product_no' => isset($value['products']['product_no']) ? $value['products']['product_no'] : '',
                        'hp' => isset($value['products']['specification']) ? $value['products']['specification'] : '',
                        'model_no' => isset($value['products']['model_no']) ? $value['products']['model_no'] : '',
                        'phase' => isset($value['products']['phase']) ? $value['products']['phase'] : '',
                        'brand_name' => isset($value['products']['brands']) ? $value['products']['brands']['brand_name'] : '',
                    ]);
                }
                unset($data['orderdetails']);
                // $data['seller_name'] = isset($data['sellers']['name']) ? $data['sellers']['name'] : '';
                // $data['seller_address'] = isset($data['sellers']['customeraddress']) ? $data['sellers']['customeraddress'] : '';
                // $data['buyer_name'] = isset($data['buyers']['name']) ? $data['buyers']['name'] : '';
                // $data['buyer_address'] = isset($data['buyers']['customeraddress']) ? $data['buyers']['customeraddress'] : '';
                $data['buyer_type'] = $buyer['customer_type'] ?? '';
                $data['orderdetails'] = $orderdetails;
                return response()->json(['status' => 'success', 'message' => 'Data retrieved successfully.', 'data' => $data], $this->successStatus);
            }
            return response(['status' => 'error', 'message' => 'No Record Found.', 'data' => $data], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function insertOrder(Request $request)
    {
        DB::beginTransaction();

        try {
            $user = $request->user();
            $request['created_by'] = $user->id;
            $request['order_remark'] = $request['remark'] ?? '';

            // Set product category from first product
            if (!empty($request->orderdetail[0]['product_id'])) {
                $fprodu = Product::find($request->orderdetail[0]['product_id']);
                $request['product_cat_id'] = $fprodu ? $fprodu->category_id : null;
            }

            $parties = app(OrderPartyResolver::class)->resolve(
                (int) $request->buyer_id,
                $request->filled('seller_id') ? (int) $request->seller_id : null,
                $request->filled('customer_type_id') ? (int) $request->customer_type_id : null
            );

            // ========================
            // Order Type & Defaults
            // ========================
            $request['order_type']   = $parties['order_type'];
            $request['active']       = 'Y';
            $request['total_qty']    = 0;
            $request['shipped_qty']  = 0;
            $request['order_taking'] = 'MobileApp';
            $request['executive_id'] = $user->id;
            $request['order_date']   = now()->toDateString();

            // ========================
            // Create Order First (without orderno)
            // ========================
            $order = Order::create([
                'active'         => 'Y',
                'buyer_id'       => $parties['buyer_id'],
                'seller_id'      => $parties['seller_id'],
                'executive_id'   => $user->id,
                'total_qty'      => 0,
                'shipped_qty'    => 0,
                'order_date'     => $request['order_date'],
                'order_taking'   => 'MobileApp',
                'order_type'     => $request['order_type'],
                'product_cat_id' => $request['product_cat_id'] ?? null,
                'order_remark'   => $request['order_remark'],
                'created_by'     => $user->id,
                // Totals will be calculated and updated later
                'sub_total'      => 0,
                'total_gst'      => 0,
                'grand_total'    => 0,
                // 'customer_type'  => $request['customer_type']
            ]);

            // ========================
            // Generate Proper Order No
            // ========================
            $order->orderno = date('Y')
                . '-' . ($order->seller_id ?? 0)
                . '-' . ($order->buyer_id ?? 0)
                . '-' . $order->id;

            $order->save();

            // ========================
            // Insert Order Details + Calculate Totals
            // ========================
            $orderDetailsData = [];
            $sub_total = 0;
            $total_gst = 0;

            foreach ($request->orderdetail as $rows) {
                $product = Product::with('productpriceinfo')->find($rows['product_id']);

                $gst_percent = 0;
                $gst_amount  = 0;

                if ($product && $product->productpriceinfo) {
                    $gst_percent = (int)$product->productpriceinfo->gst ?? 0;
                    $base_amount = $rows['quantity'] * ($rows['price'] ?? 0);
                    $gst_amount  = ($base_amount * $gst_percent) / 100;
                }

                // Use line_total from payload, fallback to calculation
                $line_total = $rows['line_total'] ??
                    ($rows['quantity'] * ($rows['price'] ?? 0));

                // Grand total per line = line_total + gst_amount
                $line_grand_total = $line_total + $gst_amount;

                $orderDetailsData[] = [
                    'active'            => 'Y',
                    'order_id'          => $order->id,
                    'product_id'        => $rows['product_id'] ?? null,
                    'product_detail_id' => $rows['product_detail_id'] ?? null,
                    'quantity'          => $rows['quantity'] ?? 0,
                    'shipped_qty'       => $rows['shipped_qty'] ?? 0,
                    'price'             => $rows['price'] ?? 0.00,
                    'tax_amount'        => $rows['tax_amount'] ?? $gst_amount,
                    'line_total'        => $line_total,
                    'gst'               => $gst_percent,
                    'gst_amount'        => $gst_amount,
                    'discount'          => $rows['discount'] ?? 0.00,
                    'ebd_amount'        => $rows['ebd_amount'] ?? 0.00,
                    'created_at'        => getcurentDateTime(),
                    'category_id'       => $product->category_id ?? null,
                    'subcategory_id'    => $product->subcategory_id ?? null,
                ];

                $sub_total += $line_total;
                $total_gst += $gst_amount;
            }

            // Insert all order details
            if (!empty($orderDetailsData)) {
                OrderDetails::insert($orderDetailsData);
            }

            // ========================
            // Calculate & Update Grand Total in Order
            // ========================
            $grand_total = $sub_total + $total_gst;

            $order->update([
                'sub_total'   => round($sub_total, 2),
                'total_gst'   => round($total_gst, 2),
                'grand_total' => round($grand_total, 2),
                'total_qty'   => array_sum(array_column($request->orderdetail, 'quantity')) ?? 0,
            ]);

            DB::commit();

            // ========================
            // Excel Export (Optional)
            // ========================
            $exportData = new Request();
            $exportData->merge(['order_id' => $order->id]);
            Excel::store(new OrderEmailExport($exportData), '/assets/orderDetails.xlsx', 'local');

            // ========================
            // Notifications
            // ========================
            $buyerName = $this->customerDisplayName($parties['customer']) ?: 'Unknown Buyer';

            $adminnotify = collect([
                'title' => 'Order collected',
                'body'  => $user->name . ' has collected order at ' . $buyerName,
                'model' => 'order',
                'model_id' => $order->id,
            ]);
            sendNotification(39, $adminnotify);

            $zsmnotify = collect([
                'title' => 'Order collected',
                'body'  => $user->name . ' has collected order at ' . $buyerName,
                'model' => 'order',
                'model_id' => $order->id,
            ]);
            if (!empty($user->reportingid)) {
                sendNotification($user->reportingid, $zsmnotify);
            }

            return response()->json([
                'status'     => 'success',
                'message'    => 'Order created successfully',
                'order_id'   => $order->id,
                'orderno'    => $order->orderno,
                'grand_total' => round($grand_total, 2)
            ], 200);
        } catch (ValidationException $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => $e->validator->errors(),
            ], $this->badrequest);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('API Order Insert Error: ' . $e->getMessage());

            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function addCartItems(Request $request)
    {
        try {
            $user = $request->user();
            $validator = Validator::make($request->all(), []);
            if ($validator->fails()) {
                return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
            }

            $data =  Cart::create([
                'customer_id' => isset($request->customer_id) ? $request->customer_id : null,
                'product_id' => isset($request->product_id) ? $request->product_id : null,
                'product_detail_id' => $request->product_detail_id ?? null,
                // 'product_detail_id' => isset($request->product_detail_id) ? $request->product_detail_id : null,
                'quantity' => isset($request->quantity) ? $request->quantity : 1,
                'price' => isset($request->price) ? $request->price : 0.00,
                'discount' => isset($request->discount) ? $request->discount : 0.00,
                'total' => isset($request->total) ? $request->total : 0.00,
                'user_id' => isset($request->user_id) ? $request->user_id : $user->id,
                'created_at' => getcurentDateTime(),
            ]);
            if ($data) {
                return response(['status' => 'success', 'message' => 'Cart item added successfully.', 'data' => $data], 200);
            }
            return response(['status' => 'error', 'message' => 'Error in cart added.', 'data' => $data], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function getCartItems(Request $request)
    {
        try {
            $user = $request->user();
            $validator = Validator::make($request->all(), [
                'customer_id' => 'required|exists:customers,id',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
            }

            $data =  Cart::with(array('products' => function ($query) {
                $query->select('id', 'product_name', 'product_image');
            }, 'productdetails' => function ($query) {
                $query->select('id', 'detail_title');
            }))->where('customer_id', $request->customer_id)->get();
            if ($data) {
                $date = strtotime("+5 day");
                $expected_date = date('M d, Y', $date);
                return response(['status' => 'success', 'message' => 'Data retrieved successfully.', 'data' => $data, 'expected_date' => $expected_date], 200);
            }
            return response(['status' => 'error', 'message' => 'No Record Found.', 'data' => $data], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function getOrderPfd(Request $request)
    {
        try {
            $user = $request->user();
            $validator = Validator::make($request->all(), [
                'order_id' => 'required',
                'customer_type_id' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
            }
            $data = [
                'order' => Order::with('sellers', 'buyers', 'orderdetails', 'orderdetails.products', 'orderdetails.products.productdetails')->find($request->order_id),
            ];
            if ($request->customer_type_id == '2') {
                $html = view('order_pdf.order_pdf_retailer', $data)->render();
                $pdfDirectory = public_path('pdf/orders/');
                File::makeDirectory($pdfDirectory, $mode = 0755, true, true);
                $pdfFilePath = $pdfDirectory . 'order_retailer_' . $request->order_id . '.pdf';
            } else {
                $html = view('order_pdf.order_pdf_dealer', $data)->render();
                $pdfDirectory = public_path('pdf/orders/');
                File::makeDirectory($pdfDirectory, $mode = 0755, true, true);
                $pdfFilePath = $pdfDirectory . 'order_dealer_' . $request->order_id . '.pdf';
            }

            $options = new Options();
            $options->set('isHtml5ParserEnabled', true);
            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            file_put_contents($pdfFilePath, $dompdf->output());
            $data_main['pdf_url'] = $url = url(str_replace('/var/www/html/', '', $pdfFilePath));
            return response(['status' => 'Success', 'message' => 'Data retrieved successfully.', 'data' => $data_main], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function getClusterOrderList(Request $request)
    {
        try {
            $user = $request->user();
            $user_id = $user->id;
            $pageSize = $request->input('pageSize');
            $user_ids = getUsersReportingToAuth($user_id);

            $query = $this->orders->where(function ($query) use ($user_ids) {
                $query->whereIn('created_by', $user_ids);
            })
                ->latest()
                ->where('cluster_discount', '!=', NULL);

            $start_date = $request->startdate ?? '';
            $end_date   = $request->enddate ?? '';
            $selecteduser_id = $request->user_id ?? '';
            $selectedstatus_id = $request->status_id ?? '';

            if (!empty($start_date) && !empty($end_date)) {
                $startDate = date('Y-m-d', strtotime($start_date));
                $endDate = date('Y-m-d', strtotime($end_date));
                $query->whereDate('order_date', '>=', $startDate)
                    ->whereDate('order_date', '<=', $endDate);
            }

            if (!empty($selecteduser_id)) {
                $query->where('created_by', $selecteduser_id);
            }

            if ((isset($selectedstatus_id) || $selectedstatus_id == 0) && $selectedstatus_id != '') {
                $query->where('discount_status', $selectedstatus_id);
            }
            $all_status = [['id' => '0', 'name' => 'Pending'], ['id' => '1', 'name' => 'Approved'], ['id' => '2', 'name' => 'Reject']];
            $users = User::whereDoesntHave('roles', function ($query) {
                $query->whereIn('id', config('constants.customer_roles'));
            })->where('active', 'Y')->whereIn('id', $user_ids)->select('id', 'name')->orderBy('name', 'asc')->get();
            $db_data = (!empty($pageSize)) ? $query->paginate($pageSize) : $query->get();
            $data = collect([]);
            if ($db_data->isNotEmpty()) {
                foreach ($db_data as $key => $value) {
                    $data->push([
                        'order_id' => isset($value['id']) ? $value['id'] : 0,
                        'seller_id' => isset($value['seller_id']) ? $value['seller_id'] : 0,
                        'seller_name' => isset($value['sellers']['name']) ? $value['sellers']['name'] : '',
                        'buyer_id' => isset($value['buyer_id']) ? $value['buyer_id'] : 0,
                        'buyer_name' => isset($value['buyers']['name']) ? $value['buyers']['name'] : '',
                        // 'total_qty' => isset($value['total_qty']) ? $value['total_qty'] : 0,
                        'total_qty' => $value->orderdetails->sum('quantity') ?? 0,
                        'shipped_qty' => isset($value['shipped_qty']) ? $value['shipped_qty'] : 0,
                        'orderno' => isset($value['orderno']) ? $value['orderno'] : '',
                        'order_date' => isset($value['order_date']) ? $value['order_date'] : '',
                        'completed_date' => isset($value['completed_date']) ? $value['completed_date'] : '',
                        'grand_total' => isset($value['grand_total']) ? $value['grand_total'] : 0.00,
                        'cluster_discount' => isset($value['cluster_discount']) ? $value['cluster_discount'] : 0.00,
                        'cluster_amount' => isset($value['cluster_amount']) ? $value['cluster_amount'] : 0.00,
                        'sub_total' => isset($value['sub_total']) ? $value['sub_total'] : 0.00,
                        'discount_status' => (($value['discount_status'] == '1') ? 'Approved' : (($value['discount_status'] == '2') ? 'Reject' : 'Pending')),
                    ]);
                }
                return response()->json(['status' => 'success', 'message' => 'Data retrieved successfully.', 'data' => $data, 'all_users' => $users, 'all_status' => $all_status], $this->successStatus);
            }
            return response(['status' => 'error', 'message' => 'No Record Found.', 'data' => $data, 'all_users' => $users, 'all_status' => $all_status], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function getSpecialOrderList(Request $request)
    {
        try {
            $user = $request->user();
            $user_id = $user->id;
            $pageSize = $request->input('pageSize');
            $user_ids = getUsersReportingToAuth($user_id);

            $query = $this->orders->where(function ($query) use ($user_ids) {
                $query->whereIn('created_by', $user_ids);
            })
                ->latest()
                ->where(function ($query) {
                    $query->where('special_discount', '>', 0)
                        ->orWhere('deal_discount', '>', 0);
                });

            $start_date = $request->startdate ?? '';
            $end_date   = $request->enddate ?? '';
            $selecteduser_id = $request->user_id ?? '';
            $selectedstatus_id = $request->status_id ?? '';

            if (!empty($start_date) && !empty($end_date)) {
                $startDate = date('Y-m-d', strtotime($start_date));
                $endDate = date('Y-m-d', strtotime($end_date));
                $query->whereDate('order_date', '>=', $startDate)
                    ->whereDate('order_date', '<=', $endDate);
            }

            if (!empty($selecteduser_id)) {
                $query->where('created_by', $selecteduser_id);
            }

            if ((isset($selectedstatus_id) || $selectedstatus_id == 0) && $selectedstatus_id != '') {
                $query->where('discount_status', $selectedstatus_id);
            }
            $all_status = [['id' => '0', 'name' => 'Pending'], ['id' => '1', 'name' => 'Approved'], ['id' => '2', 'name' => 'Reject']];
            $users = User::whereDoesntHave('roles', function ($q) {
                $q->whereIn('id', config('constants.customer_roles'));
            })->where('active', 'Y')->whereIn('id', $user_ids)->select('id', 'name')->orderBy('name', 'asc')->get();
            $db_data = (!empty($pageSize)) ? $query->paginate($pageSize) : $query->get();
            $data = collect([]);
            if ($db_data->isNotEmpty()) {
                foreach ($db_data as $key => $value) {
                    $data->push([
                        'order_id' => isset($value['id']) ? $value['id'] : 0,
                        'seller_id' => isset($value['seller_id']) ? $value['seller_id'] : 0,
                        'seller_name' => isset($value['sellers']['name']) ? $value['sellers']['name'] : '',
                        'buyer_id' => isset($value['buyer_id']) ? $value['buyer_id'] : 0,
                        'buyer_name' => isset($value['buyers']['name']) ? $value['buyers']['name'] : '',
                        // 'total_qty' => isset($value['total_qty']) ? $value['total_qty'] : 0,
                        'total_qty' => $value->orderdetails->sum('quantity') ?? 0,
                        'shipped_qty' => isset($value['shipped_qty']) ? $value['shipped_qty'] : 0,
                        'orderno' => isset($value['orderno']) ? $value['orderno'] : '',
                        'order_date' => isset($value['order_date']) ? $value['order_date'] : '',
                        'completed_date' => isset($value['completed_date']) ? $value['completed_date'] : '',
                        'grand_total' => isset($value['grand_total']) ? $value['grand_total'] : 0.00,
                        'special_discount' => isset($value['special_discount']) ? $value['special_discount'] : 0.00,
                        'special_amount' => isset($value['special_amount']) ? $value['special_amount'] : 0.00,
                        'deal_discount' => isset($value['deal_discount']) ? $value['deal_discount'] : 0.00,
                        'deal_amount' => isset($value['deal_amount']) ? $value['deal_amount'] : 0.00,
                        'sub_total' => isset($value['sub_total']) ? $value['sub_total'] : 0.00,
                        'discount_status' => (($value['discount_status'] == '1') ? 'Approved' : (($value['discount_status'] == '2') ? 'Reject' : 'Pending')),
                    ]);
                }
                return response()->json(['status' => 'success', 'message' => 'Data retrieved successfully.', 'data' => $data, 'all_users' => $users, 'all_status' => $all_status], $this->successStatus);
            }
            return response(['status' => 'error', 'message' => 'No Record Found.', 'data' => $data, 'all_users' => $users, 'all_status' => $all_status], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function updateClusterOrder(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required|exists:orders,id',
                'sub_total' => 'required',
                'grand_total' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
            }
            $order = $this->findAccessibleOrder($request->order_id, $request->user());
            if ($order) {
                $order->sub_total = $request->sub_total;
                $order->grand_total = $request->grand_total;
                $order->gst_amount = $request->gst_amount ?? '';
                $order->cluster_discount = $request->cluster_discount ?? '';
                $order->cluster_amount = $request->cluster_amount ?? '';
                $order->deal_discount = $request->deal_discount ?? '';
                $order->deal_amount = $request->deal_amount ?? '';
                $order->distributor_discount = $request->distributor_discount ?? '';
                $order->distributor_amount = $request->distributor_amount ?? '';
                $order->frieght_discount = $request->frieght_discount ?? '';
                $order->frieght_amount = $request->frieght_amount ?? '';
                $order->discount_status = $request->discount_status ?? '0';
                $order->sp_discount_status = $request->sp_discount_status ?? '0';
                $order->cash_discount = $request->cash_discount ?? '0';
                $order->cash_amount = $request->cash_amount ?? '0';
                $order->total_discount = $request->total_discount ?? '0';
                $order->total_amount = $request->total_amount ?? '0';
                $order->gst5_amt = $request->gst5_amt ?? NULL;
                $order->gst12_amt = $request->gst12_amt ?? NULL;
                $order->gst18_amt = $request->gst18_amt ?? NULL;
                $order->gst28_amt = $request->gst28_amt ?? NULL;
                $order->ebd_discount = $request->ebd_discount ?? NULL;
                $order->ebd_amount = $request->ebd_amount ?? NULL;
                $order->special_discount = $request->special_discount ?? NULL;
                $order->special_amount = $request->special_amount ?? NULL;
                $order->updated_at = getcurentDateTime();
                $order->updated_by = auth()->user()->id;
                $order->save();
                return response()->json(['status' => 'success', 'message' => 'Data updated successfully.', 'data' => $order], 200);
            } else {
                return response(['status' => 'error', 'message' => 'Order Not Found.', 'data' => NULL], 200);
            }
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function deleteOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
        }

        $order = $this->findAccessibleOrder($request->order_id, $request->user());

        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Order not found.'], $this->notFound);
        }

        OrderDetails::where('order_id', $order->id)->delete();
        $order->delete();

        return response()->json(['status' => 'success', 'message' => 'Order deleted successfully.'], 200);
    }

    public function submitFullyDispatched(Request $request)
    {
        //$orderid = decrypt($orderid);
        try {

            $validator = Validator::make($request->all(), [
                'invoice_no'       => 'required',
                'order_id'         => 'required',
                'invoice_date'     => 'required',
                // 'transport_name'   => 'required',
                // 'lr_no'            => 'required',
                'dispatch_date'    => 'required'
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
            }

            $orderid = $request['order_id'];
            $orders = $this->applyOrderAccessScope($this->orders->with('orderdetails'), $request->user())->find($orderid);

            if (!$orders) {
                return response()->json(['status' => 'error', 'message' => 'Order not found.'], $this->notFound);
            }

            $status_id = Status::where('status_name', '=', 'Dispatched')->pluck('id')->first();
            // Order::where('id', '=', $orderid)->update(['status_id' => $status_id, 'cash_discount' => $request->cash_discount, 'cash_amount' => $request->cash_amount, 'sub_total' => $request->sub_total, 'grand_total' => $request->grand_total, 'order_remark' => $request->order_remark]);
            $orders['invoice_date'] = $request['invoice_date'];
            $orders['invoice_no'] = $request['invoice_no'];
            $orders['transport_name'] = $request['transport_name'];
            $orders['lr_no'] = $request['lr_no'];
            $orders['dispatch_date'] = $request['dispatch_date'];
            $orders['transport_details'] = $request['transport_details'];
            $orders['order_id'] = $orderid;
            $orders['status_id'] = $status_id;
            $orders['saledetail'] = $orders['orderdetails'];
            $data = collect([$orders]);


            // dd($data);
            $response = insertSales($data);
            if ($response['status'] == 'success') {

                $status_id = Status::where('status_name', '=', 'Dispatched')->pluck('id')->first();

                Order::where('id', '=', $orders->id)->update(['status_id' => $status_id]);

                return response(['status' => 'success', 'message' => 'Order Dispatched Successfully.'], 200);
            } else {
                Order::where('id', '=', $orders->id)->update(['status_id' => null]);
                return response(['status' => 'error', 'message' => 'Order Status Not Updated.'], 200);
            }
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function submitPartiallyDispatched(Request $request)
    {
        try {
            $user = $request->user();
            $request['active'] = 'Y';
            $request['created_by'] = $user->id;
            $validator = Validator::make($request->all(), [
                'buyer_id' => 'required',
                'seller_id' => 'required',
                'invoice_no' => 'required',
                'invoice_date' => 'required',
                'order_id' => 'required',
                'grand_total' => 'required',
                'lr_no'            => 'required',
                'dispatch_date'    => 'required'
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
            }

            $order = $this->findAccessibleOrder($request['order_id'], $user);

            if (!$order) {
                return response()->json(['status' => 'error', 'message' => 'Order not found.'], $this->notFound);
            }

            $request['orderno'] = $order->orderno;
            $request['saledetail'] = $request['orderdetail'];
            // $request['status_id'] = status_id;
            $data = collect([$request]);
            $response = insertSales($data);
            if ($response['status'] == 'success') {
                $partiallystatus = $request['status_id'];
                if (isset($request['orderdetail'])) {
                    foreach ($request['orderdetail'] as $key => $rows) {
                        $orderdetail = OrderDetails::where('order_id', '=', $request['order_id'])
                            ->where('product_id', '=', ($rows['product_id'] ?? ''))->first();
                        if (isset($orderdetail)) {
                            // $orderdetail->cash_dis = $rows['cash_dis'];
                            // $orderdetail->cash_amounts = $rows['cash_amounts'];
                            $orderdetail->status_id = $request['status_id'];
                            $orderdetail->increment('shipped_qty', $rows['quantity']);
                            $orderdetail->save();
                        }
                    }
                }
                if (OrderDetails::where('order_id', '=', $order->id)->where('status_id', '=', $partiallystatus)->exists()) {
                    Order::where('id', '=', $order->id)->update(['status_id' => $partiallystatus, 'cash_discount' => $request->cash_discount, 'cash_amount' => $request->cash_amount, 'order_remark' => $request->order_remark]);
                } else {
                    Order::where('id', '=', $order->id)->update(['status_id' => $partiallystatus, 'cash_discount' => $request->cash_discount, 'cash_amount' => $request->cash_amount, 'order_remark' => $request->order_remark]);
                }
                return response(['status' => 'success', 'message' => 'Order Partially Dispatched Successfully.'], 200);
            }
            return response(['status' => 'error', 'message' => 'Order Status Not Updated.'], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    /**
     * Get list of buyers that have at least one order
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getOrderBuyers(Request $request)
    {
        try {
            $user = $request->user();
            $user_ids = getUsersReportingToAuth($user->id);

            $buyers = Order::query()
                ->whereIn('created_by', $user_ids)
                ->whereNotNull('buyer_id')
                ->join('customers', 'orders.buyer_id', '=', 'customers.id')
                ->select(
                    'customers.id as buyer_id',
                    DB::raw("COALESCE(customers.name, customers.customer_code, customers.mobile, 'Unknown') as name"),
                    'customers.mobile',
                    'customers.customertype as customer_type_id'
                )
                ->distinct()
                ->orderBy('name', 'asc')
                ->get();

            return response()->json([
                'status'  => 'success',
                'message' => $buyers->isNotEmpty() ? 'Buyers retrieved' : 'No buyers found',
                'data'    => $buyers
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get list of sellers (master distributors) that have at least one order
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getOrderSellers(Request $request)
    {
        try {
            $user = $request->user();
            $user_ids = getUsersReportingToAuth($user->id);

            $sellers = Order::query()
                ->whereIn('created_by', $user_ids)
                ->whereNotNull('seller_id')
                ->join('customers', 'orders.seller_id', '=', 'customers.id')
                ->select(
                    'customers.id as seller_id',
                    DB::raw("COALESCE(customers.name, customers.customer_code, customers.mobile, 'Unknown') as name"),
                    'customers.mobile',
                    'customers.customertype as customer_type_id'
                )
                ->distinct()
                ->orderBy('name', 'asc')
                ->get();

            return response()->json([
                'status'  => 'success',
                'message' => $sellers->isNotEmpty() ? 'Sellers retrieved' : 'No sellers found',
                'data'    => $sellers
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function getHierarchyOrderStats(Request $request)
    {
        try {
            $authUser = $request->user();
            if (!$authUser) {
                return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
            }

            $targetUserId = $request->query('user_id'); // optional

            // ── Determine visible user IDs ─────────────────────────────
            if ($targetUserId) {
                $visibleIds = getUsersReportingToAuth($authUser->id);
                $visibleIds[] = $authUser->id;
                $visibleIds = array_unique($visibleIds);

                if (!in_array($targetUserId, $visibleIds)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'You do not have permission to view this user\'s stats'
                    ], 403);
                }

                $userIds = [$targetUserId];
                $isSingleUser = true;
            } else {
                $userIds = getUsersReportingToAuth($authUser->id);
                $userIds[] = $authUser->id;
                $userIds = array_unique($userIds);
                $isSingleUser = false;
            }

            // Check if target user is End User (Role ID 29)
            $isEndUser = false;
            if ($isSingleUser) {
                $isEndUser = User::where('id', $targetUserId)
                    ->whereHas('roles', fn($q) => $q->whereIn('id', config('constants.customer_roles')))
                    ->exists();
            }

            // ── Date Filter ────────────────────────────────────────────
            $start_date = $request->startdate;
            $end_date = $request->enddate;

            $dateFilter = [];
            if ($start_date && $end_date) {
                $start = date('Y-m-d', strtotime($start_date));
                $end = date('Y-m-d', strtotime($end_date));
                $dateFilter = [$start, $end];
            }

            // ── 1. Orders Stats (Existing) ─────────────────────────────
            $orderQuery = $this->orders->query()
                ->with(['buyer', 'seller', 'orderdetails', 'createdbyname']);

            if ($isSingleUser) {
                if ($isEndUser) {
                    $orderQuery->where('created_by', $targetUserId);
                } else {
                    $orderQuery->whereIn('created_by', $userIds);
                }
            } else {
                $orderQuery->whereIn('created_by', $userIds);
            }

            if (!empty($dateFilter)) {
                $orderQuery->whereDate('order_date', '>=', $dateFilter[0])
                    ->whereDate('order_date', '<=', $dateFilter[1]);
            }

            $orders = $orderQuery->get();

            $total_orders = $orders->count();
            $total_order_value = $orders->sum(
                fn($order) =>
                $order->orderdetails ? $order->orderdetails->sum('line_total') : 0
            );
            $total_quantity = $orders->sum(
                fn($order) =>
                $order->orderdetails ? $order->orderdetails->sum('quantity') : 0
            );

            $buyers = $orders->pluck('buyer_id')->filter()->unique();
            $sellers = $orders->pluck('seller_id')->filter()->unique();
            $total_customers = $buyers->merge($sellers)->unique()->count();

            // ── 2. Check-ins Stats ─────────────────────────────────────
            $checkInQuery = CheckIn::whereIn('user_id', $userIds);

            if ($isSingleUser && $isEndUser) {
                $checkInQuery->where('user_id', $targetUserId);
            }

            if (!empty($dateFilter)) {
                $checkInQuery->whereBetween('checkin_date', $dateFilter);
            }

            $total_checkins = $checkInQuery->count();

            // ── 3. Customer Creations by Customer Type ────────────────
            $customerCreationQuery = Customers::whereIn('customers.created_by', $userIds);

            if ($isSingleUser && $isEndUser) {
                $customerCreationQuery->where('customers.created_by', $targetUserId);
            }

            if (!empty($dateFilter)) {
                $customerCreationQuery->whereDate('customers.created_at', '>=', $dateFilter[0])
                    ->whereDate('customers.created_at', '<=', $dateFilter[1]);
            }

            $totalCreatedCustomers = (clone $customerCreationQuery)->count();
            $customersByType = (clone $customerCreationQuery)
                ->join('customer_types', 'customers.customertype', '=', 'customer_types.id')
                ->where('customer_types.active', 'Y')
                ->select(
                    'customer_types.id',
                    'customer_types.customertype_name as name',
                    'customer_types.type_name',
                    DB::raw('COUNT(customers.id) as total')
                )
                ->groupBy('customer_types.id', 'customer_types.customertype_name', 'customer_types.type_name')
                ->orderBy('customer_types.customertype_name')
                ->get();

            // ── Per User Breakdown (Optional - can be extended later) ──
            $perUser = $orders->groupBy('created_by')->map(function ($group) {
                return [
                    'user_id' => $group->first()->created_by,
                    'user_name' => $group->first()->createdbyname->name ?? 'Unknown',
                    'orders' => $group->count(),
                    'value' => $group->sum(fn($o) => $o->orderdetails ? $o->orderdetails->sum('line_total') : 0),
                    'quantity' => $group->sum(fn($o) => $o->orderdetails ? $o->orderdetails->sum('quantity') : 0),
                ];
            })->values();

            return response()->json([
                'status' => 'success',
                'message' => 'Hierarchy stats retrieved successfully',
                'data' => [
                    'is_single_user' => $isSingleUser,
                    'is_end_user' => $isEndUser,
                    'target_user_id' => $targetUserId ?: null,

                    // Main Stats
                    'total_customers' => $total_customers,           // From Orders
                    'total_orders' => $total_orders,
                    'total_order_value' => $total_order_value,
                    'total_quantity' => $total_quantity,

                    // NEW STATS
                    'total_checkins' => $total_checkins,
                    'total_created_customers' => $totalCreatedCustomers,
                    'customers_by_type' => $customersByType,

                    'per_user_breakdown' => $perUser,
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
