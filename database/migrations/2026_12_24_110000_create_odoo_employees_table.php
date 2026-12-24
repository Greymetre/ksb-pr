<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Odoo employee master (hr.employee), received by POST /api/v1/fieldkonnect/employees
| or pulled by ID (odoo:sync-employees --id=). See odoo-integration-docs/master-push-api.md
|
| - odoo_employees: every employee Odoo sent, linked to a FieldKonnect user when matched.
| - users.odoo_employee_id / users.odoo_employee_code: the link, and the code Odoo knows
|   the employee by (sent as employee_code in the expense push).
*/
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'odoo_employee_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('odoo_employee_id')->nullable()->index();
                $table->string('odoo_employee_code', 64)->nullable()->index();
            });
        }

        if (Schema::hasTable('odoo_employees')) {
            return;
        }

        Schema::create('odoo_employees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_odoo_id')->unique();
            $table->string('employee_code', 64)->nullable()->index();
            $table->string('name', 250);
            $table->string('work_email', 250)->nullable()->index();
            $table->string('work_phone', 50)->nullable();
            $table->string('mobile_phone', 50)->nullable();
            $table->string('department', 150)->nullable();
            $table->string('job_title', 150)->nullable();
            $table->unsignedBigInteger('manager_odoo_id')->nullable();
            $table->string('manager_code', 64)->nullable();
            $table->string('manager_name', 250)->nullable();
            $table->string('company_code', 150)->nullable();
            $table->boolean('active')->default(true);
            // Linked FieldKonnect user (null when not matched) and how it was matched
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('link_method', 20)->nullable(); // odoo_id | employee_code | email

            $table->dateTime('odoo_created_at')->nullable();
            $table->dateTime('odoo_updated_at')->nullable();
            $table->string('last_correlation_id', 100)->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('odoo_employees');

        if (Schema::hasColumn('users', 'odoo_employee_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['odoo_employee_id']);
                $table->dropIndex(['odoo_employee_code']);
                $table->dropColumn(['odoo_employee_id', 'odoo_employee_code']);
            });
        }
    }
};
