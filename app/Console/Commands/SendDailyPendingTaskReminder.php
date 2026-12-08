<?php

namespace App\Console\Commands;

use App\Models\TaskAssignment;
use App\Models\Tasks;
use App\Models\User;
use App\Support\TaskStatus;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Once a day, one push per user summing up their open tasks:
 *   - assignees: tasks still Assigned / In Progress / On Hold (with overdue and due-today counts)
 *   - task creators: tasks waiting for their approval (Pending Approval)
 */
class SendDailyPendingTaskReminder extends Command
{
    protected $signature = 'tasks:send-daily-pending';
    protected $description = 'Daily push to each user with their pending tasks and tasks waiting for their approval';

    /** Statuses in which the assignee still has work to do. */
    private const WORK_STATUSES = [TaskStatus::ASSIGNED, TaskStatus::IN_PROGRESS, TaskStatus::ON_HOLD];

    public function handle()
    {
        $now = Carbon::now('Asia/Kolkata');
        if ($now->isSunday()) {
            $this->info('Sunday, no reminders sent.');
            return Command::SUCCESS;
        }
        $today = $now->toDateString();

        // userId => ['total' => n, 'overdue' => n, 'today' => n, 'approval' => n]
        $summary = [];

        $assignments = TaskAssignment::join('tasks', 'tasks.id', '=', 'task_assignments.task_id')
            ->whereIn('tasks.task_status', self::WORK_STATUSES)
            ->where(function ($q) {
                $q->whereNull('tasks.active')->orWhere('tasks.active', '!=', 'N');
            })
            ->get(['task_assignments.user_id', 'tasks.id', 'tasks.due_datetime']);

        foreach ($assignments->unique(fn ($row) => $row->user_id . '-' . $row->id) as $row) {
            $entry = &$summary[$row->user_id];
            $entry['total'] = ($entry['total'] ?? 0) + 1;
            if ($row->due_datetime) {
                $due = Carbon::parse($row->due_datetime, 'Asia/Kolkata');
                if ($due->lt($now)) {
                    $entry['overdue'] = ($entry['overdue'] ?? 0) + 1;
                } elseif ($due->toDateString() === $today) {
                    $entry['today'] = ($entry['today'] ?? 0) + 1;
                }
            }
            unset($entry);
        }

        $approvals = Tasks::where('task_status', TaskStatus::PENDING_APPROVAL)
            ->where(function ($q) {
                $q->whereNull('active')->orWhere('active', '!=', 'N');
            })
            ->whereNotNull('created_by')
            ->selectRaw('created_by, COUNT(*) as total')
            ->groupBy('created_by')
            ->pluck('total', 'created_by');

        foreach ($approvals as $userId => $count) {
            $summary[$userId]['approval'] = (int) $count;
        }

        $activeUserIds = User::whereIn('id', array_keys($summary))
            ->where('active', 'Y')
            ->pluck('id')
            ->flip();

        $sent = 0;
        foreach ($summary as $userId => $entry) {
            if (!isset($activeUserIds[$userId])) {
                continue;
            }
            if (SendPushNotification($userId, $this->message($entry), 'task_management', null, 'Pending Tasks Reminder')) {
                $sent++;
            }
        }

        $this->info("Daily pending task reminder: {$sent} sent out of " . count($activeUserIds) . ' users.');
        return Command::SUCCESS;
    }

    private function message(array $entry): string
    {
        $parts = [];
        if (!empty($entry['total'])) {
            $line = '📝 You have ' . $entry['total'] . ' pending task' . ($entry['total'] > 1 ? 's' : '');
            $details = [];
            if (!empty($entry['overdue'])) {
                $details[] = $entry['overdue'] . ' overdue';
            }
            if (!empty($entry['today'])) {
                $details[] = $entry['today'] . ' due today';
            }
            if ($details) {
                $line .= ' (' . implode(', ', $details) . ')';
            }
            $parts[] = $line . '.';
        }
        if (!empty($entry['approval'])) {
            $parts[] = '✅ ' . $entry['approval'] . ' task' . ($entry['approval'] > 1 ? 's are' : ' is') . ' waiting for your approval.';
        }
        return implode(' ', $parts);
    }
}
