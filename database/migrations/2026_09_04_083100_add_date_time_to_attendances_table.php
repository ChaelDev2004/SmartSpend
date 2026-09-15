<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            if (!Schema::hasColumn('attendances', 'date')) {
                $table->date('date')->nullable()->after('instructor_id');
            }

            if (!Schema::hasColumn('attendances', 'time')) {
                $table->time('time')->nullable()->after('date');
            }

            if (!Schema::hasColumn('attendances', 'token_used')) {
                $table->string('token_used')->nullable()->after('time');
            }
        });

        // Backfill from created_at for any existing rows
        DB::table('attendances')
            ->whereNull('date')
            ->whereNotNull('created_at')
            ->update([
                'date' => DB::raw('DATE(created_at)'),
                'time' => DB::raw('TIME(created_at)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            if (Schema::hasColumn('attendances', 'token_used')) {
                $table->dropColumn('token_used');
            }
            if (Schema::hasColumn('attendances', 'time')) {
                $table->dropColumn('time');
            }
            if (Schema::hasColumn('attendances', 'date')) {
                $table->dropColumn('date');
            }
        });
    }
};
