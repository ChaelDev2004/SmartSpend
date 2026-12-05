<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('activities') || ! Schema::hasColumn('activities', 'due_date')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE activities MODIFY due_date DATETIME NULL');
            // Legacy date-only values became midnight; keep the whole due day open.
            DB::statement("UPDATE activities SET due_date = DATE_FORMAT(due_date, '%Y-%m-%d 23:59:59') WHERE due_date IS NOT NULL AND TIME(due_date) = '00:00:00'");
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE activities ALTER COLUMN due_date TYPE TIMESTAMP WITHOUT TIME ZONE USING due_date::timestamp');
            DB::statement("UPDATE activities SET due_date = date_trunc('day', due_date) + interval '1 day' - interval '1 second' WHERE due_date IS NOT NULL AND due_date::time = '00:00:00'");
        } else {
            Schema::table('activities', function (Blueprint $table) {
                $table->dateTime('due_date')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('activities') || ! Schema::hasColumn('activities', 'due_date')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE activities MODIFY due_date DATE NULL');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE activities ALTER COLUMN due_date TYPE DATE USING due_date::date');
        } else {
            Schema::table('activities', function (Blueprint $table) {
                $table->date('due_date')->nullable()->change();
            });
        }
    }
};
