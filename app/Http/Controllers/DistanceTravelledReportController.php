<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Designation;
use App\Models\Division;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reports > User > Distance Travelled: filter screen only for now,
 * the report download itself is not built yet.
 */
class DistanceTravelledReportController extends Controller
{
    public function index()
    {
        abort_if(Gate::denies('distance_travelled_report'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        // getUsersReportingToAuth() returns active users only; the Employee Status
        // filter also needs inactive ones, so all-data roles list every employee.
        $users = User::query()
            ->when(
                userHasAllDataAccess(Auth::user()),
                fn ($q) => $q->whereDoesntHave('roles', fn ($r) => $r->whereIn('id', config('constants.customer_roles'))),
                fn ($q) => $q->whereIn('id', getUsersReportingToAuth())
            )
            ->orderBy('name')
            ->get(['id', 'name', 'employee_codes']);

        return view('reports.distance_travelled', [
            'users' => $users,
            'divisions' => Division::where('active', 'Y')->orderBy('division_name')->get(['id', 'division_name']),
            'branches' => Branch::where('active', 'Y')->orderBy('branch_name')->get(['id', 'branch_name']),
            'designations' => Designation::where('active', 'Y')->orderBy('designation_name')->get(['id', 'designation_name']),
        ]);
    }
}
