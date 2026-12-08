<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// New task status flow (App\Support\TaskStatus):
//   New, Assigned, In Progress, On Hold, Pending Approval, Completed, Cancelled
// Moves existing tasks off the old names. task_status_logs keep the old names as history.
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('tasks') || !Schema::hasColumn('tasks', 'task_status')) return;

        // Plain string column (in case it was an enum of the old names); tasks made outside
        // the task form (old API, import) start as "New".
        DB::statement("ALTER TABLE tasks MODIFY task_status VARCHAR(50) NULL DEFAULT 'New'");

        // Pending: "Assigned" when someone is assigned, else "New".
        DB::table('tasks')->where('task_status', 'Pending')
            ->whereIn('id', DB::table('task_assignments')->select('task_id'))
            ->update(['task_status' => 'Assigned']);
        DB::table('tasks')->where('task_status', 'Pending')->update(['task_status' => 'New']);
        DB::table('tasks')->where('task_status', 'Open')->update(['task_status' => 'Assigned']);
        DB::table('tasks')->whereIn('task_status', ['In progress', 'Reopen'])->update(['task_status' => 'In Progress']);
        DB::table('tasks')->whereNull('task_status')->update(['task_status' => 'New']);
    }

    public function down(): void {
        if (!Schema::hasTable('tasks') || !Schema::hasColumn('tasks', 'task_status')) return;
        DB::table('tasks')->where('task_status', 'New')->update(['task_status' => 'Pending']);
        DB::table('tasks')->where('task_status', 'Assigned')->update(['task_status' => 'Open']);
        DB::table('tasks')->whereIn('task_status', ['In Progress', 'On Hold', 'Pending Approval'])->update(['task_status' => 'In progress']);
        DB::table('tasks')->where('task_status', 'Cancelled')->update(['task_status' => 'Completed']);
        DB::statement("ALTER TABLE tasks MODIFY task_status VARCHAR(50) NULL DEFAULT 'Pending'");
    }
};
