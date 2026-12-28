<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Feeds FieldKonnect pulls from Odoo (spec: FIELDKONNECT_TO_ODOO_DISPATCH_OUTSTANDING_LEAVE_BALANCE_SPEC, 28 Dec 2026).
| Odoo data is kept here only; FieldKonnect orders, customers and users are not changed.
|
| - odoo_order_dispatches: one row per Odoo sale order (status + its dispatches and lines as JSON)
| - odoo_customer_outstandings: open customer invoices / credit notes (full snapshot each pull)
| - odoo_leave_balances: leave balance per employee and leave type (full snapshot each pull)
*/
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('odoo_order_dispatches')) {
            Schema::create('odoo_order_dispatches', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('sale_order_odoo_id')->unique();
                $table->string('fieldkonnect_order_no', 100)->nullable()->index();
                $table->string('odoo_order_no', 100)->nullable()->index();
                $table->string('order_status_code', 40)->nullable()->index();
                $table->string('order_status_name', 100)->nullable();
                $table->string('status_reason', 500)->nullable();
                $table->decimal('total_order_qty', 15, 3)->nullable();
                $table->decimal('total_dispatched_qty', 15, 3)->nullable();
                $table->decimal('pending_qty', 15, 3)->nullable();
                $table->boolean('fully_dispatched')->default(false);
                $table->unsignedInteger('dispatch_count')->default(0);
                $table->string('last_dispatch_no', 100)->nullable();
                $table->dateTime('last_dispatch_date')->nullable();
                $table->string('last_invoice_no', 100)->nullable();
                $table->json('dispatches')->nullable();
                $table->dateTime('cancelled_at')->nullable();
                $table->string('company_code', 100)->nullable();
                // FieldKonnect order (orders.id) matched by fieldkonnect_order_no / fieldkonnect_order_id
                $table->unsignedBigInteger('order_id')->nullable()->index();

                $table->dateTime('odoo_created_at')->nullable();
                $table->dateTime('odoo_updated_at')->nullable()->index();
                $table->string('last_correlation_id', 100)->nullable();
                $table->json('raw_payload')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('odoo_customer_outstandings')) {
            Schema::create('odoo_customer_outstandings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('move_odoo_id')->unique();
                $table->unsignedBigInteger('party_odoo_id')->nullable()->index();
                $table->string('party_code', 100)->nullable();
                $table->string('party_name', 250)->nullable();
                $table->string('invoice_no', 100)->nullable()->index();
                $table->string('invoice_type', 20)->default('invoice'); // invoice | credit_note
                $table->date('invoice_date')->nullable();
                $table->date('due_date')->nullable();
                $table->string('currency_code', 10)->nullable();
                $table->decimal('original_amount', 15, 2)->default(0);
                $table->decimal('paid_amount', 15, 2)->default(0);
                $table->decimal('credit_note_amount', 15, 2)->default(0);
                $table->decimal('outstanding_amount', 15, 2)->default(0);
                $table->decimal('overdue_amount', 15, 2)->default(0);
                $table->integer('days_overdue')->default(0);
                $table->string('ageing_bucket', 20)->nullable()->index();
                $table->decimal('credit_limit', 15, 2)->nullable();
                $table->decimal('available_credit', 15, 2)->nullable();
                $table->date('as_of_date')->nullable();
                $table->string('company_code', 100)->nullable();
                // FieldKonnect customer (customers.id) through odoo_customers / customers.sap_code
                $table->unsignedBigInteger('customer_id')->nullable()->index();

                $table->dateTime('odoo_updated_at')->nullable();
                $table->string('last_correlation_id', 100)->nullable();
                $table->json('raw_payload')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('odoo_leave_balances')) {
            Schema::create('odoo_leave_balances', function (Blueprint $table) {
                $table->id();
                $table->string('balance_key', 150)->unique(); // Odoo external_id, e.g. hr.employee:2526_leave:1
                $table->unsignedBigInteger('employee_odoo_id')->nullable()->index();
                $table->string('employee_code', 64)->nullable()->index();
                $table->string('leave_type_code', 40)->nullable();
                $table->string('leave_type_name', 150)->nullable();
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->decimal('opening_balance', 10, 2)->default(0);
                $table->decimal('accrued', 10, 2)->default(0);
                $table->decimal('availed', 10, 2)->default(0);
                $table->decimal('pending', 10, 2)->default(0);
                $table->decimal('adjusted', 10, 2)->default(0);
                $table->decimal('available_balance', 10, 2)->default(0);
                $table->date('as_of_date')->nullable();
                $table->date('expiry_date')->nullable();
                $table->boolean('active')->default(true);
                // FieldKonnect user (users.odoo_employee_id)
                $table->unsignedBigInteger('user_id')->nullable()->index();

                $table->dateTime('odoo_updated_at')->nullable();
                $table->string('last_correlation_id', 100)->nullable();
                $table->json('raw_payload')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('odoo_leave_balances');
        Schema::dropIfExists('odoo_customer_outstandings');
        Schema::dropIfExists('odoo_order_dispatches');
    }
};
