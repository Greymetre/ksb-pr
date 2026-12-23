<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Expense push to Odoo (hr.expense / upsert_fieldkonnect_expense).
| expenses_types.odoo_category_code : Odoo expense category code for this type (filled in the CRM)
| expenses.odoo_*                   : what was sent to Odoo and when. See odoo-integration-docs/README.md
*/
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('expenses_types', 'odoo_category_code')) {
            Schema::table('expenses_types', function (Blueprint $table) {
                $table->string('odoo_category_code', 64)->nullable()->after('payroll_id');
            });
        }

        if (!Schema::hasColumn('expenses', 'odoo_expense_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->string('odoo_expense_id', 64)->nullable();       // Odoo external_id, e.g. hr.expense:7
                $table->string('odoo_sync_status', 20)->nullable()->index(); // synced | failed
                $table->text('odoo_sync_error')->nullable();
                $table->char('odoo_payload_hash', 40)->nullable();       // last payload Odoo accepted
                $table->timestamp('odoo_synced_at')->nullable();
                $table->timestamp('odoo_sync_attempted_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('expenses', 'odoo_expense_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropIndex(['odoo_sync_status']);
                $table->dropColumn(['odoo_expense_id', 'odoo_sync_status', 'odoo_sync_error', 'odoo_payload_hash', 'odoo_synced_at', 'odoo_sync_attempted_at']);
            });
        }

        if (Schema::hasColumn('expenses_types', 'odoo_category_code')) {
            Schema::table('expenses_types', function (Blueprint $table) {
                $table->dropColumn('odoo_category_code');
            });
        }
    }
};
