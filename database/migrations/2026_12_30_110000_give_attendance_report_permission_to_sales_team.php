<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

// Sales Team: Attendance Report of its reporting team with approve / reject, no delete.
return new class extends Migration {
    private array $grant = [
        'hr_access',
        'attendance_report',
    ];
    private array $revoke = ['attendance_delete', 'attendance_punchout'];

    public function up(): void {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles') || !Schema::hasTable('role_has_permissions')) return;
        $roleId = DB::table('roles')->where('name', 'Sales Team')->where('guard_name', 'users')->value('id');
        if (!$roleId) throw new RuntimeException('Role "Sales Team" (guard users) not found.');

        foreach ($this->grant as $name) {
            $id = DB::table('permissions')->where('name', $name)->where('guard_name', 'users')->value('id');
            if (!$id) $id = DB::table('permissions')->insertGetId(['name' => $name, 'guard_name' => 'users', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $id, 'role_id' => $roleId]);
        }

        $revokeIds = DB::table('permissions')->where('guard_name', 'users')->whereIn('name', $this->revoke)->pluck('id');
        DB::table('role_has_permissions')->where('role_id', $roleId)->whereIn('permission_id', $revokeIds)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    // The role may already have had some of these, so nothing is taken back; adjust from the Roles page.
    public function down(): void {}
};
