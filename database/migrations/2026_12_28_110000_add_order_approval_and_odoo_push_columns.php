<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/*
| Sale order push to Odoo (sale.order / upsert_fieldkonnect_sale_order).
| orders.approved_at / approved_by : the new "Approve" step on the order screen; only approved
|                                    primary orders go to Odoo (agreed with Odoo, 28 Dec 2026)
| orders.odoo_*                    : what was sent to Odoo and when. See odoo-integration-docs/README.md
| Permission order_approve         : who sees the Approve button (given to superadmin; add more roles in Roles)
*/
return new class extends Migration
{
    private string $permission = 'order_approve';

    public function up(): void
    {
        if (!Schema::hasColumn('orders', 'approved_at')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->timestamp('approved_at')->nullable()->index();
                $table->unsignedBigInteger('approved_by')->nullable();
            });
        }

        if (!Schema::hasColumn('orders', 'odoo_sale_order_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('odoo_sale_order_id', 64)->nullable();        // Odoo external_id, e.g. sale.order:280
                $table->string('odoo_order_name', 64)->nullable();           // Odoo quotation number, e.g. S00280
                $table->string('odoo_state', 20)->nullable();                // Odoo state when last pushed (draft...)
                $table->string('odoo_sync_status', 20)->nullable()->index(); // synced | failed | locked
                $table->text('odoo_sync_error')->nullable();
                $table->char('odoo_payload_hash', 40)->nullable();           // last payload Odoo accepted
                $table->timestamp('odoo_synced_at')->nullable();
                $table->timestamp('odoo_sync_attempted_at')->nullable();
            });
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('role_has_permissions')) {
            $permissionId = DB::table('permissions')->where('name', $this->permission)->where('guard_name', 'users')->value('id');
            if (!$permissionId) {
                $permissionId = DB::table('permissions')->insertGetId(['name' => $this->permission, 'guard_name' => 'users', 'created_at' => now(), 'updated_at' => now()]);
            }

            $superadminId = DB::table('roles')->where('name', 'superadmin')->where('guard_name', 'users')->value('id');
            if ($superadminId && !DB::table('role_has_permissions')->where('permission_id', $permissionId)->where('role_id', $superadminId)->exists()) {
                DB::table('role_has_permissions')->insert(['permission_id' => $permissionId, 'role_id' => $superadminId]);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'odoo_sale_order_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropIndex(['odoo_sync_status']);
                $table->dropColumn(['odoo_sale_order_id', 'odoo_order_name', 'odoo_state', 'odoo_sync_status', 'odoo_sync_error', 'odoo_payload_hash', 'odoo_synced_at', 'odoo_sync_attempted_at']);
            });
        }

        if (Schema::hasColumn('orders', 'approved_at')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropIndex(['approved_at']);
                $table->dropColumn(['approved_at', 'approved_by']);
            });
        }

        if (Schema::hasTable('permissions')) {
            $permissionId = DB::table('permissions')->where('guard_name', 'users')->where('name', $this->permission)->value('id');
            if ($permissionId) {
                if (Schema::hasTable('role_has_permissions')) DB::table('role_has_permissions')->where('permission_id', $permissionId)->delete();
                if (Schema::hasTable('model_has_permissions')) DB::table('model_has_permissions')->where('permission_id', $permissionId)->delete();
                DB::table('permissions')->where('id', $permissionId)->delete();
            }
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
