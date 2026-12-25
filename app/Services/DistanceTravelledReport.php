<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\CheckIn;
use App\Models\Customers;
use App\Models\MasterDistributor;
use App\Models\MobileUserLoginDetails;
use App\Models\SecondaryCustomer;
use App\Models\User;
use App\Models\UserLiveLocation;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Reports > User > Distance Travelled.
 *
 * KM is the straight-line distance added point to point over punch-in, live
 * locations, check-ins, check-outs and punch-out of one day. Every leg is
 * measured from the last counted point, so GPS drift around one spot adds nothing.
 */
class DistanceTravelledReport
{
    /**
     * The Duke app sends a live location every 3 minutes between punch-in and
     * punch-out; updateLiveLocation drops points less than 170 seconds apart.
     */
    public const LIVE_INTERVAL_MINUTES = 3;

    /** A longer silence than this counts as a tracking gap. */
    public const GAP_MINUTES = 20;

    /** Moves shorter than this are GPS drift. */
    public const MIN_MOVE_KM = 0.05;

    /** Faster than this and straight back again is a GPS jump, not travel. */
    public const MAX_SPEED_KMPH = 150;

    /** locations:delete-old removes live locations older than 45 days. */
    public const HISTORY_DAYS = 44;

    /** Employees the logged in user may report on, active and inactive. */
    public function visibleUsers(): Builder
    {
        // getUsersReportingToAuth() returns active users only; the Employee Status
        // filter also needs inactive ones, so all-data roles get every employee.
        return User::query()->when(
            userHasAllDataAccess(Auth::user()),
            fn ($q) => $q->whereDoesntHave('roles', fn ($r) => $r->whereIn('roles.id', config('constants.customer_roles'))),
            fn ($q) => $q->whereIn('id', getUsersReportingToAuth())
        );
    }

    /**
     * @return array{summary: array<int, array>, points: array<int, array>}
     */
    public function build(array $filters): array
    {
        $date = Carbon::parse($filters['date'])->toDateString();

        $users = $this->visibleUsers()
            ->with(['getdesignation', 'getdivision', 'reportinginfo'])
            ->when($filters['designation_id'] ?? null, fn ($q, $id) => $q->where('designation_id', $id))
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('id', $id))
            ->when($filters['division_id'] ?? null, fn ($q, $id) => $q->where('division_id', $id))
            // users.branch_id can hold several ids: "3,7"
            ->when($filters['branch_id'] ?? null, fn ($q, $id) => $q->whereRaw('FIND_IN_SET(?, branch_id)', [$id]))
            ->when($filters['active'] ?? null, fn ($q, $active) => $q->where('active', $active))
            ->get(['id', 'active', 'name', 'mobile', 'employee_codes', 'designation_id', 'division_id', 'branch_id', 'reportingid', 'device_type']);

        $branches = Branch::pluck('branch_name', 'id');
        $branchName = fn ($user) => collect(explode(',', (string) $user->branch_id))
            ->map(fn ($id) => $branches[(int) $id] ?? null)->filter()->implode(', ');
        $users = $users->sortBy(fn ($u) => mb_strtolower(
            ($u->getdivision->division_name ?? '') . '|' . $branchName($u) . '|' . $u->name
        ))->values();

        $ids = $users->pluck('id');
        // the app reports its platform at login and on every session sync; the latest row wins
        $devices = MobileUserLoginDetails::whereIn('user_id', $ids)->orderBy('updated_at')->orderBy('id')
            ->pluck('device_type', 'user_id');
        [$attendances, $checkins, $locations] = $this->dayRecords($ids, $date);
        $names = $this->visitedNames($checkins->flatten(1));

        $summary = $points = [];
        foreach ($users as $user) {
            $attendance = $attendances->get($user->id);
            $visits = $checkins->get($user->id, collect());
            $live = $locations->get($user->id, collect());

            $route = $this->measure($this->dayPoints($date, $attendance, $visits, $live, $names));
            $km = $route ? end($route)['running'] : 0.0;
            $tracking = $this->tracking($date, $attendance, $live, $route);

            $summary[] = [
                (string) $user->employee_codes,
                (string) $user->name,
                (string) $user->active,
                (string) $user->mobile,
                $this->deviceName($devices[$user->id] ?? null) ?: $this->deviceName($user->device_type),
                (string) ($user->getdesignation->designation_name ?? ''),
                (string) ($user->getdivision->division_name ?? ''),
                $branchName($user),
                (string) ($user->reportinginfo->name ?? ''),
                Carbon::parse($date)->format('d-m-Y'),
                $attendance && $attendance->punchin_time ? Carbon::parse($attendance->punchin_time)->format('h:i A') : '',
                $attendance && $attendance->punchout_time ? Carbon::parse($attendance->punchout_time)->format('h:i A') : '',
                (string) ($attendance->working_type ?? ''),
                $visits->count(),
                $visits->filter(fn ($v) => !empty($v->checkout_time))->count(),
                $tracking['expected'],
                $live->count(),
                $tracking['percent'],
                $tracking['gaps'],
                $tracking['longest'],
                $tracking['status'],
                round($km, 2),
            ];

            foreach ($route as $point) {
                $points[] = [
                    (string) $user->employee_codes,
                    (string) $user->name,
                    $point['at']->format('h:i:s A'),
                    $point['label'],
                    $point['lat'],
                    $point['lng'],
                    round($point['km'], 3),
                    round($point['running'], 2),
                    $point['counted'],
                ];
            }
        }

        return ['summary' => $summary, 'points' => $points];
    }

    /**
     * One row per active user: code, name, designation, reporting manager, the KM of every date and their total.
     * A day's KM is the same figure build() gives for that date.
     *
     * @return array{dates: array<int, string>, rows: array<int, array>}
     */
    public function buildDateWise(array $filters): array
    {
        $users = $this->visibleUsers()
            ->with(['getdesignation', 'reportinginfo'])
            ->where('active', 'Y')
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('id', $id))
            ->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'employee_codes', 'designation_id', 'reportingid']);

        $rows = [];
        foreach ($users as $user) {
            $rows[$user->id] = [
                (string) $user->employee_codes,
                (string) $user->name,
                (string) ($user->getdesignation->designation_name ?? ''),
                (string) ($user->reportinginfo->name ?? ''),
            ];
        }

        $dates = [];
        $last = Carbon::parse($filters['to_date'])->startOfDay();
        // one date at a time, so a long range never holds all its live locations in memory
        for ($day = Carbon::parse($filters['from_date'])->startOfDay(); $day->lte($last); $day->addDay()) {
            $date = $day->toDateString();
            $dates[] = $date;
            [$attendances, $checkins, $locations] = $this->dayRecords($users->pluck('id'), $date);

            foreach ($users as $user) {
                $route = $this->measure($this->dayPoints($date, $attendances->get($user->id),
                    $checkins->get($user->id, collect()), $locations->get($user->id, collect()), []));
                $rows[$user->id][] = $route ? round(end($route)['running'], 2) : 0;
            }
        }

        foreach ($rows as $id => $row) {
            $rows[$id][] = round(array_sum(array_slice($row, 4)), 2);
        }

        return ['dates' => $dates, 'rows' => array_values($rows)];
    }

    /** @return array{0: Collection, 1: Collection, 2: Collection} attendance, check-ins and live locations by user id */
    private function dayRecords(Collection $ids, string $date): array
    {
        $attendances = Attendance::whereIn('user_id', $ids)->where('punchin_date', $date)->whereNull('deleted_at')
            ->orderBy('punchin_time')->get()->groupBy('user_id')->map->first();
        $checkins = CheckIn::whereIn('user_id', $ids)->where('checkin_date', $date)->whereNull('deleted_at')
            ->orderBy('checkin_time')->get()->groupBy('user_id');
        // "time" is when the phone recorded the point; created_at is only the upload time
        $locations = UserLiveLocation::whereIn('userid', $ids)
            ->whereBetween('time', [$date . ' 00:00:00', $date . ' 23:59:59'])->whereNull('deleted_at')
            ->orderBy('time')->orderBy('id')->toBase()
            ->get(['id', 'userid', 'latitude', 'longitude', 'time'])->groupBy('userid');

        return [$attendances, $checkins, $locations];
    }

    /**
     * Mark every point as counted or not and add up the KM.
     *
     * @param array<int, array{at: Carbon, label: string, lat: float, lng: float}> $points in time order
     */
    public function measure(array $points): array
    {
        $anchor = null;
        $running = 0.0;

        foreach ($points as $i => $point) {
            $km = 0.0;

            if ($anchor === null) {
                $counted = 'Start';
                $anchor = $point;
            } elseif ($this->isGpsJump($points[$i - 1], $point, $points[$i + 1] ?? null)) {
                $counted = 'No - GPS jump';
            } elseif (($distance = $this->km($anchor, $point)) < self::MIN_MOVE_KM) {
                $counted = 'No - under 50 m';
            } else {
                $counted = 'Yes';
                $km = $distance;
                $running += $distance;
                $anchor = $point;
            }

            $points[$i] += ['km' => $km, 'running' => $running, 'counted' => $counted];
        }

        return $points;
    }

    /** Impossibly fast move after which the next point is back where the user was. */
    private function isGpsJump(array $previous, array $point, ?array $next): bool
    {
        if ($next === null) {
            return false;
        }

        $distance = $this->km($previous, $point);
        $hours = max($point['at']->getTimestamp() - $previous['at']->getTimestamp(), 1) / 3600;

        return $distance >= self::MIN_MOVE_KM
            && $distance / $hours > self::MAX_SPEED_KMPH
            && $this->km($previous, $next) < $distance / 2;
    }

    private function km(array $from, array $to): float
    {
        return haversineGreatCircleDistance($from['lat'], $from['lng'], $to['lat'], $to['lng']);
    }

    private function dayPoints(string $date, $attendance, Collection $visits, Collection $live, array $names): array
    {
        $points = [];
        $add = function ($label, $lat, $lng, $at, int $order, bool $swapped = false) use (&$points) {
            $coordinates = $this->coordinates($lat, $lng, $swapped);
            if ($coordinates) {
                $points[] = ['at' => Carbon::parse($at), 'label' => $label, 'lat' => $coordinates[0], 'lng' => $coordinates[1], 'order' => $order];
            }
        };

        if ($attendance && $attendance->punchin_time) {
            // the mobile punch-in API stores latitude and longitude in each other's column
            $add('Punch In', $attendance->punchin_latitude, $attendance->punchin_longitude,
                $date . ' ' . $attendance->punchin_time, 0, strcasecmp((string) $attendance->punchin_from, 'App') === 0);
        }
        foreach ($live as $location) {
            $add('Live Location', $location->latitude, $location->longitude, $location->time, 1);
        }
        foreach ($visits as $visit) {
            $name = $names[$this->visitKey($visit)] ?? '';
            $suffix = $name !== '' ? ' : ' . $name : '';
            $add('Check In' . $suffix, $visit->checkin_latitude, $visit->checkin_longitude, $date . ' ' . $visit->checkin_time, 2);
            if ($visit->checkout_time) {
                $add('Check Out' . $suffix, $visit->checkout_latitude, $visit->checkout_longitude,
                    ($visit->checkout_date ?: $date) . ' ' . $visit->checkout_time, 3);
            }
        }
        if ($attendance && $attendance->punchout_time) {
            $add('Punch Out', $attendance->punchout_latitude, $attendance->punchout_longitude,
                ($attendance->punchout_date ?: $date) . ' ' . $attendance->punchout_time, 4);
        }

        usort($points, fn ($a, $b) => [$a['at']->getTimestamp(), $a['order']] <=> [$b['at']->getTimestamp(), $b['order']]);

        return $points;
    }

    /** @return array{0: float, 1: float}|null [latitude, longitude] */
    private function coordinates($lat, $lng, bool $swapped): ?array
    {
        if (!is_numeric($lat) || !is_numeric($lng)) {
            return null;
        }

        [$lat, $lng] = $swapped ? [(float) $lng, (float) $lat] : [(float) $lat, (float) $lng];

        $inIndia = fn ($a, $b) => $a >= 6 && $a <= 38 && $b >= 68 && $b <= 98;
        if (!$inIndia($lat, $lng) && $inIndia($lng, $lat)) {
            [$lat, $lng] = [$lng, $lat];
        }

        if (abs($lat) > 90 || abs($lng) > 180 || (abs($lat) < 0.000001 && abs($lng) < 0.000001)) {
            return null;
        }

        return [round($lat, 6), round($lng, 6)];
    }

    private function tracking(string $date, $attendance, Collection $live, array $route): array
    {
        if (!$attendance || !$attendance->punchin_time) {
            return ['expected' => 0, 'percent' => '', 'gaps' => 0, 'longest' => 0, 'status' => 'Not Punched In'];
        }

        $start = Carbon::parse($date . ' ' . $attendance->punchin_time);
        if ($attendance->punchout_time) {
            $end = Carbon::parse(($attendance->punchout_date ?: $date) . ' ' . $attendance->punchout_time);
        } elseif (Carbon::parse($date)->isToday()) {
            $end = Carbon::now();
        } else {
            // never punched out: the day is only known up to its last recorded point
            $end = $route ? end($route)['at'] : $start;
        }
        $from = $start->getTimestamp();
        $to = max($end->getTimestamp(), $from);

        $expected = intdiv($to - $from, self::LIVE_INTERVAL_MINUTES * 60);
        $received = $live->count();

        // silences between punch-in, each live location and punch-out (or now)
        $times = $live->map(fn ($l) => Carbon::parse($l->time)->getTimestamp())
            ->filter(fn ($t) => $t > $from && $t < $to)->sort()->push($to);
        $gaps = $longest = 0;
        $previous = $from;
        foreach ($times as $time) {
            $minutes = (int) round(($time - $previous) / 60, 0, PHP_ROUND_HALF_EVEN);
            $longest = max($longest, $minutes);
            $gaps += $minutes > self::GAP_MINUTES ? 1 : 0;
            $previous = $time;
        }

        if ($received === 0 && $expected > 0) {
            $status = 'Not Received';
        } else {
            $status = $gaps > 0 ? 'Partial' : 'Proper';
        }

        return [
            'expected' => $expected,
            'percent' => $expected > 0 ? min(100, round($received / $expected * 100, 1)) . ' %' : '',
            'gaps' => $gaps,
            'longest' => $longest,
            'status' => $status,
        ];
    }

    /** The app sends "android" or "ios"; blank when the user never logged in to the app. */
    private function deviceName(?string $type): string
    {
        return match (true) {
            stripos((string) $type, 'android') !== false => 'Android',
            preg_match('/ios|iphone|ipad/i', (string) $type) === 1 => 'iPhone',
            default => '',
        };
    }

    private function visitKey($visit): string
    {
        return $visit->entity_type && $visit->entity_id
            ? $visit->entity_type . ':' . $visit->entity_id
            : 'customer:' . $visit->customer_id;
    }

    /** Names of all visited shops in one query per type: ["distributor:5" => "ABC Traders"]. */
    private function visitedNames(Collection $visits): array
    {
        $ids = [];
        foreach ($visits as $visit) {
            [$type, $id] = explode(':', $this->visitKey($visit), 2);
            $ids[$type][$id] = $id;
        }

        $names = [];
        foreach ($ids as $type => $typeIds) {
            $rows = match ($type) {
                'distributor' => MasterDistributor::whereIn('id', $typeIds)->get(['id', 'trade_name', 'legal_name'])
                    ->mapWithKeys(fn ($d) => [$d->id => $d->trade_name ?: $d->legal_name]),
                'secondary_customer' => SecondaryCustomer::whereIn('id', $typeIds)->pluck('shop_name', 'id'),
                'customer' => Customers::whereIn('id', $typeIds)->pluck('name', 'id'),
                default => [],
            };
            foreach ($rows as $id => $name) {
                $names[$type . ':' . $id] = trim((string) $name);
            }
        }

        return $names;
    }
}
