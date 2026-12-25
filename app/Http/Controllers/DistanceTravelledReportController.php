<?php

namespace App\Http\Controllers;

use App\Exports\DistanceTravelledReportExport;
use App\Exports\DistanceTravelledReportSheet;
use App\Models\Branch;
use App\Models\Designation;
use App\Models\Division;
use App\Services\DistanceTravelledReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/** Reports > User > Distance Travelled: filter screen, one-day Excel and date-wise Excel. */
class DistanceTravelledReportController extends Controller
{
    public function __construct(private DistanceTravelledReport $report)
    {
    }

    public function index()
    {
        abort_if(Gate::denies('distance_travelled_report'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $designations = Designation::where('active', 'Y')->orderBy('designation_name')->get(['id', 'designation_name']);
        $asm = $designations->first(fn ($d) => in_array(strtolower(trim($d->designation_name)), ['asm', 'area sales manager'], true));

        return view('reports.distance_travelled', [
            'users' => $this->report->visibleUsers()->orderBy('name')->get(['id', 'name', 'employee_codes', 'active']),
            'divisions' => Division::where('active', 'Y')->orderBy('division_name')->get(['id', 'division_name']),
            'branches' => Branch::where('active', 'Y')->orderBy('branch_name')->get(['id', 'branch_name']),
            'designations' => $designations,
            'defaultDesignationId' => $asm->id ?? null,
            'minDate' => now()->subDays(DistanceTravelledReport::HISTORY_DAYS)->toDateString(),
        ]);
    }

    public function download(Request $request)
    {
        abort_if(Gate::denies('distance_travelled_report'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $filters = $request->validate([
            'designation_id' => ['nullable', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today',
                'after_or_equal:' . now()->subDays(DistanceTravelledReport::HISTORY_DAYS)->toDateString()],
            'user_id' => ['nullable', 'integer'],
            'division_id' => ['nullable', 'integer'],
            'branch_id' => ['nullable', 'integer'],
            'active' => ['nullable', 'in:Y,N'],
        ]);

        // all designations together can mean tens of thousands of route points
        ini_set('memory_limit', '-1');
        set_time_limit(300);

        return Excel::download(
            new DistanceTravelledReportExport($this->report->build($filters)),
            'Distance_Travelled_Report_' . $filters['date'] . '.xlsx'
        );
    }

    /** One row per user, one KM column per date of the range. */
    public function downloadDateWise(Request $request)
    {
        abort_if(Gate::denies('distance_travelled_report'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $filters = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'from_date' => ['required', 'date_format:Y-m-d',
                'after_or_equal:' . now()->subDays(DistanceTravelledReport::HISTORY_DAYS)->toDateString()],
            'to_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:from_date', 'before_or_equal:today'],
        ]);

        ini_set('memory_limit', '-1');
        set_time_limit(300);

        $report = $this->report->buildDateWise($filters);
        $columns = ['Employee Code' => 14, 'Employee Name' => 26, 'Designation' => 20, 'Reporting Manager' => 24];
        foreach ($report['dates'] as $date) {
            $columns[Carbon::parse($date)->format('d-m-Y')] = 12;
        }
        $columns['Total Distance (KM)'] = 16;

        return Excel::download(
            new DistanceTravelledReportSheet('Distance Report (KM)', $columns, $report['rows'], freezeAt: 'E2'),
            'Distance_Report_' . $filters['from_date'] . '_to_' . $filters['to_date'] . '.xlsx'
        );
    }
}
