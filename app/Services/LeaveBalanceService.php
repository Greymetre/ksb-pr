<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\CompOffLeave;
use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Keeps a user's leave balance in step when a leave is approved, rejected or deleted.
 * Balance is deducted when the leave is applied, so:
 *   reject  -> give it back once
 *   approve -> deduct again, only if a reject gave it back
 *   delete  -> give it back, unless a reject already did
 */
class LeaveBalanceService
{
    const APPROVED = 1;
    const REJECTED = 2;

    const HALF_DAY_TYPES = ['First Half Leave', 'Second Half Leave'];

    // 'Casual Leave' is what the old web form saved.
    const CASUAL_TYPES = ['Casual Balance', 'Casual Leave'];
    const COMP_OFF_TYPE = 'Comp-off Balance';

    public function approve(int $leaveId): Leave
    {
        return DB::transaction(function () use ($leaveId) {
            $leave = Leave::whereKey($leaveId)->lockForUpdate()->firstOrFail();

            if ($leave->balance_refunded) {
                $this->deduct($leave);
                $leave->balance_refunded = false;
            }

            $leave->fill(['status' => self::APPROVED, 'remark_status' => null])->save();

            return $leave;
        });
    }

    public function reject(int $leaveId, ?string $remark): Leave
    {
        return DB::transaction(function () use ($leaveId, $remark) {
            $leave = Leave::whereKey($leaveId)->lockForUpdate()->firstOrFail();

            if (!$leave->balance_refunded && $this->refund($leave) > 0) {
                $leave->balance_refunded = true;
            }

            $leave->fill(['status' => self::REJECTED, 'remark_status' => $remark])->save();

            return $leave;
        });
    }

    /**
     * Deletes the leave with its attendance entries. Returns the days given back.
     */
    public function delete(int $leaveId): float
    {
        return DB::transaction(function () use ($leaveId) {
            $leave = Leave::whereKey($leaveId)->lockForUpdate()->firstOrFail();

            $refunded = $leave->balance_refunded ? 0.0 : $this->refund($leave);

            $to = Carbon::parse($leave->to_date);
            for ($date = Carbon::parse($leave->from_date); $date->lte($to); $date->addDay()) {
                Attendance::where('user_id', $leave->user_id)
                    ->where('punchin_date', $date->format('Y-m-d'))
                    ->delete();
            }

            $leave->delete();

            return $refunded;
        });
    }

    private function days(Leave $leave): float
    {
        $days = Carbon::parse($leave->from_date)->diffInDays(Carbon::parse($leave->to_date)) + 1;

        return in_array($leave->type, self::HALF_DAY_TYPES, true) ? 0.5 * $days : (float) $days;
    }

    private function refund(Leave $leave): float
    {
        $user = User::whereKey($leave->user_id)->lockForUpdate()->first();
        if (!$user) {
            return 0.0;
        }

        $days = $this->days($leave);

        if (in_array($leave->bal_type, self::CASUAL_TYPES, true)) {
            $user->casual_leave_balance = (float) $user->casual_leave_balance + $days;
            $user->save();

            return $days;
        }

        if ($leave->bal_type !== self::COMP_OFF_TYPE) {
            return 0.0; // Leave Without Pay and old types: nothing to give back.
        }

        $remaining = $days;
        $compOffs = CompOffLeave::whereRaw('FIND_IN_SET(?, leave_id)', [$leave->id])
            ->orderBy('expiry_date')
            ->lockForUpdate()
            ->get();

        foreach ($compOffs as $compOff) {
            $otherIds = array_filter(
                explode(',', (string) $compOff->leave_id),
                fn ($id) => $id !== '' && (int) $id !== (int) $leave->id
            );

            // A comp-off is worth 1 day and is used in halves. If another leave also used
            // it, this leave took 0.5; otherwise everything missing from it is this leave's.
            $used = max(0, 1 - (float) $compOff->balance);
            if ($otherIds) {
                $used = min(0.5, $used);
            }
            $giveBack = min($remaining, $used);

            $compOff->balance = (float) $compOff->balance + $giveBack;
            $compOff->leave_id = $otherIds ? implode(',', $otherIds) : null;
            $compOff->is_used = $compOff->balance <= 0;
            $compOff->save();

            $remaining -= $giveBack;
        }

        $this->syncCompOffTotal($user);

        return $days - $remaining;
    }

    private function deduct(Leave $leave): void
    {
        $user = User::whereKey($leave->user_id)->lockForUpdate()->firstOrFail();
        $days = $this->days($leave);

        if (in_array($leave->bal_type, self::CASUAL_TYPES, true)) {
            $available = (float) $user->casual_leave_balance;
            $this->ensureEnough($user, 'casual leave', $available, $days);
            $user->casual_leave_balance = $available - $days;
            $user->save();

            return;
        }

        if ($leave->bal_type !== self::COMP_OFF_TYPE) {
            return;
        }

        $compOffs = $this->activeCompOffs($user)
            ->where('balance', '>', 0)
            ->orderBy('expiry_date')
            ->lockForUpdate()
            ->get();
        $this->ensureEnough($user, 'comp-off', (float) $compOffs->sum('balance'), $days);

        $remaining = $days;
        foreach ($compOffs as $compOff) {
            if ($remaining <= 0) {
                break;
            }

            $use = min($remaining, (float) $compOff->balance);
            $compOff->balance = (float) $compOff->balance - $use;
            $compOff->leave_id = ltrim($compOff->leave_id . ',' . $leave->id, ',');
            $compOff->is_used = $compOff->balance <= 0;
            $compOff->save();

            $remaining -= $use;
        }

        $this->syncCompOffTotal($user);
    }

    private function ensureEnough(User $user, string $label, float $available, float $needed): void
    {
        if ($available < $needed) {
            throw new \RuntimeException("{$user->name} does not have enough {$label} balance. Available: {$available}, Required: {$needed}");
        }
    }

    private function activeCompOffs(User $user)
    {
        return CompOffLeave::where('user_id', $user->id)
            ->where('is_used', false)
            ->whereDate('expiry_date', '>=', now());
    }

    private function syncCompOffTotal(User $user): void
    {
        $user->compb_off = $this->activeCompOffs($user)->sum('balance');
        $user->save();
    }
}
