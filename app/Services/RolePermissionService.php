<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Database side of roles & permissions.
 *
 * Users here also carry a *direct* copy of their roles' permissions
 * (UsersController store/update call givePermissionTo / syncPermissions with
 * getPermissionsViaRoles()), so a change to a role must be pushed down to its
 * users, otherwise unticking a permission on a role would have no effect.
 */
class RolePermissionService
{
    public static function make(): self
    {
        return new self();
    }

    /**
     * Replace a role's permissions. When the editor is not a superadmin they
     * can only grant or revoke permissions they hold themselves; the rest of
     * the role's permissions are left as they were.
     *
     * @param int[]      $permissionIds requested final set
     * @param int[]|null $grantable     ids the editor may change (null = all)
     */
    public function setRolePermissions(Role $role, array $permissionIds, ?array $grantable = null): void
    {
        $permissionIds = array_map('intval', $permissionIds);

        if ($grantable !== null) {
            $current = $role->permissions()->pluck('id')->all();
            $grantable = array_map('intval', $grantable);
            $permissionIds = array_merge(
                array_intersect($permissionIds, $grantable),
                array_diff($current, $grantable)
            );
        }

        // Only keep ids that really exist for this guard.
        $valid = DB::table('permissions')
            ->where('guard_name', $role->guard_name)
            ->whereIn('id', array_unique($permissionIds))
            ->pluck('id')->all();

        DB::transaction(function () use ($role, $valid) {
            $role->permissions()->sync($valid);
            $this->syncUsersOfRoles([$role->id]);
        });

        $this->forgetCache();
    }

    /**
     * Make each user's direct permissions equal the union of their roles'
     * permissions (same rule UsersController@update applies).
     */
    public function syncUsersOfRoles(array $roleIds): void
    {
        $type = User::class;

        DB::table('model_has_roles')
            ->whereIn('role_id', $roleIds)
            ->where('model_type', $type)
            ->distinct()
            ->orderBy('model_id')
            ->pluck('model_id')
            ->chunk(500)
            ->each(function ($userIds) use ($type) {
                $userIds = $userIds->all();

                DB::table('model_has_permissions')
                    ->where('model_type', $type)
                    ->whereIn('model_id', $userIds)
                    ->delete();

                DB::table('model_has_permissions')->insertUsing(
                    ['permission_id', 'model_type', 'model_id'],
                    DB::table('model_has_roles as mhr')
                        ->join('role_has_permissions as rhp', 'rhp.role_id', '=', 'mhr.role_id')
                        ->where('mhr.model_type', $type)
                        ->whereIn('mhr.model_id', $userIds)
                        ->select('rhp.permission_id', 'mhr.model_type', 'mhr.model_id')
                        ->distinct()
                );
            });
    }

    public function forgetCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
