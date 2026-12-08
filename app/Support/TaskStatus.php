<?php

namespace App\Support;

use App\Models\Tasks;
use App\Models\User;

/**
 * Task status flow (web panel + mobile API).
 *
 *   New ─(assignee added)→ Assigned → In Progress ⇄ On Hold
 *                                     In Progress → Pending Approval → Completed
 *                                                   Pending Approval → In Progress (rejected)
 *   Any open status → Cancelled (task creator)
 *
 * Who may move a task:
 *   - assigned user: Assigned → In Progress, In Progress ⇄ On Hold, In Progress → Pending Approval
 *   - task creator: Pending Approval → Completed / In Progress, any open status → Cancelled
 *   - superadmin:   any status
 */
class TaskStatus
{
    public const NEW = 'New';
    public const ASSIGNED = 'Assigned';
    public const IN_PROGRESS = 'In Progress';
    public const ON_HOLD = 'On Hold';
    public const PENDING_APPROVAL = 'Pending Approval';
    public const COMPLETED = 'Completed';
    public const CANCELLED = 'Cancelled';

    public const ALL = [
        self::NEW,
        self::ASSIGNED,
        self::IN_PROGRESS,
        self::ON_HOLD,
        self::PENDING_APPROVAL,
        self::COMPLETED,
        self::CANCELLED,
    ];

    /** Statuses after which the task is closed. */
    public const FINAL = [self::COMPLETED, self::CANCELLED];

    /** Statuses in which the task still needs work (used for due-time reminders). */
    public const ACTIVE = [self::NEW, self::ASSIGNED, self::IN_PROGRESS, self::ON_HOLD];

    /** Old status names, still sent by older app builds, → new names. */
    private const LEGACY = [
        'pending' => self::ASSIGNED,
        'open' => self::ASSIGNED,
        'reopen' => self::IN_PROGRESS,
        'in progress' => self::IN_PROGRESS,
    ];

    private const ASSIGNEE_MOVES = [
        self::ASSIGNED => [self::IN_PROGRESS],
        self::IN_PROGRESS => [self::ON_HOLD, self::PENDING_APPROVAL],
        self::ON_HOLD => [self::IN_PROGRESS],
    ];

    private const CREATOR_MOVES = [
        self::PENDING_APPROVAL => [self::COMPLETED, self::IN_PROGRESS],
    ];

    /** Column stamped with the time a task enters a status. */
    private const TIMESTAMPS = [
        self::ASSIGNED => 'open_datetime',
        self::IN_PROGRESS => 'inprogress_datetime',
        self::COMPLETED => 'completed_at',
    ];

    /**
     * Turns any spelling (new or old, "in_progress", "Pending approval", "open") into a status
     * from ALL, or null if it is not a known status.
     */
    public static function normalize(?string $status): ?string
    {
        if ($status === null || trim($status) === '') {
            return null;
        }
        $key = strtolower(trim(str_replace('_', ' ', $status)));
        if (isset(self::LEGACY[$key])) {
            return self::LEGACY[$key];
        }
        foreach (self::ALL as $known) {
            if (strtolower($known) === $key) {
                return $known;
            }
        }
        return null;
    }

    /** "Pending Approval" → "pending_approval", the form the mobile API uses. */
    public static function slug(string $status): string
    {
        return strtolower(str_replace(' ', '_', $status));
    }

    public static function timestampColumn(string $status): ?string
    {
        return self::TIMESTAMPS[$status] ?? null;
    }

    /**
     * Statuses $user may pick for $task (always includes the current one), in flow order.
     * $assigneeIds: ids of the task's assigned users (pass them when already loaded).
     */
    public static function allowedFor(Tasks $task, User $user, ?array $assigneeIds = null): array
    {
        $current = self::normalize($task->task_status) ?? self::NEW;

        if ($user->hasRole('superadmin')) {
            return self::ALL;
        }

        if ($assigneeIds === null) {
            $assigneeIds = $task->assigned_users()->pluck('user_id')->all();
        }
        $isAssignee = in_array($user->id, array_map('intval', $assigneeIds), true);
        $isCreator = (int) $task->created_by === (int) $user->id;

        $allowed = [$current];
        if ($isAssignee) {
            $allowed = array_merge($allowed, self::ASSIGNEE_MOVES[$current] ?? []);
        }
        if ($isCreator) {
            $allowed = array_merge($allowed, self::CREATOR_MOVES[$current] ?? []);
            if (!in_array($current, self::FINAL, true)) {
                $allowed[] = self::CANCELLED;
            }
        }

        // Keep the flow order of ALL.
        return array_values(array_filter(self::ALL, fn ($s) => in_array($s, $allowed, true)));
    }

    /**
     * Push + in-app notification for a status change: an assignee's move goes to the task
     * creator, the creator's move goes to the assignees (superadmin: both), never to $by.
     */
    public static function notify(Tasks $task, string $to, User $by): void
    {
        $assigneeIds = $task->assigned_users()->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        $creatorId = (int) $task->created_by;

        if ($by->hasRole('superadmin')) {
            $recipients = array_merge([$creatorId], $assigneeIds);
        } elseif ($creatorId === (int) $by->id) {
            $recipients = $assigneeIds;
        } else {
            $recipients = [$creatorId];
        }
        $recipients = array_unique(array_filter($recipients, fn ($id) => $id && $id !== (int) $by->id));

        $message = $to === self::PENDING_APPROVAL
            ? '📝 Task "' . $task->title . '" is waiting for your approval. (By- ' . $by->name . ')'
            : '📝 Task "' . $task->title . '" is now ' . $to . '. (By- ' . $by->name . ')';

        foreach ($recipients as $userId) {
            SendPushNotification($userId, $message, 'task_management');
            StoreLeadNotification($task->id, 'Task ' . $to, $message, $userId, 'task_management');
        }
    }

    public static function canMove(Tasks $task, User $user, string $to, ?array $assigneeIds = null): bool
    {
        return in_array($to, self::allowedFor($task, $user, $assigneeIds), true);
    }
}
