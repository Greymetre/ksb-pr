<?php

namespace App\Exports;

use App\Services\DistanceTravelledReport;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Distance Travelled workbook:
 *  - "Distance Travelled": one row per user with tracking status and KM, plus a grand total
 *  - "Route Points": every point of the day and whether its KM was counted
 */
class DistanceTravelledReportExport implements WithMultipleSheets
{
    /** @param array{summary: array, points: array} $report */
    public function __construct(private array $report)
    {
    }

    public function sheets(): array
    {
        $rows = $this->report['summary'];
        $sum = fn (int $column) => array_sum(array_column($rows, $column));
        $total = array_fill(0, 22, '');
        $total[1] = 'GRAND TOTAL';
        foreach ([13, 14, 15, 16] as $column) {
            $total[$column] = $sum($column);
        }
        $total[21] = round($sum(21), 2);
        $rows[] = $total;

        return [
            new DistanceTravelledReportSheet('Distance Travelled', [
                'Employee Code' => 14, 'Employee Name' => 26, 'Employee Status' => 11, 'Mobile' => 13, 'Device' => 11, 'Designation' => 16,
                'Zone' => 12, 'Branch' => 18, 'Reporting Manager' => 24, 'Date' => 12, 'Punch In' => 11, 'Punch Out' => 11,
                'Working Type' => 26, 'Check-Ins' => 10, 'Check-Outs' => 10,
                'Live Points Expected (every ' . DistanceTravelledReport::LIVE_INTERVAL_MINUTES . ' min)' => 20,
                'Live Points Received' => 14, 'Tracking %' => 12,
                'Gaps Over ' . DistanceTravelledReport::GAP_MINUTES . ' Min' => 13, 'Longest Gap (Min)' => 13,
                'Tracking Status' => 17, 'Distance Travelled (KM)' => 16,
            ], $rows, 'U', true),
            new DistanceTravelledReportSheet('Route Points', [
                'Employee Code' => 14, 'Employee Name' => 26, 'Time' => 13, 'Point' => 40, 'Latitude' => 12, 'Longitude' => 12,
                'KM From Previous Point' => 14, 'Running KM' => 12, 'Counted' => 17,
            ], $this->report['points']),
        ];
    }
}
