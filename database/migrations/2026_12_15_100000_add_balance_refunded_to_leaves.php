<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // True while a rejected leave's balance is back with the user. Leaves rejected
        // before this column existed were never refunded, so they correctly stay false.
        if (!Schema::hasColumn('leaves', 'balance_refunded')) {
            Schema::table('leaves', function (Blueprint $table) {
                $table->boolean('balance_refunded')->default(false);
            });
        }

        // Holds a comma list of leave ids ("5,6"); a bigint column would silently cut it to "5".
        DB::statement('ALTER TABLE comp_off_leaves MODIFY leave_id VARCHAR(255) NULL');
    }

    public function down(): void
    {
        // leave_id stays a string: going back to bigint would lose ids.
        if (Schema::hasColumn('leaves', 'balance_refunded')) {
            Schema::table('leaves', function (Blueprint $table) {
                $table->dropColumn('balance_refunded');
            });
        }
    }
};
