<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        // Allow scores up to activity points max (1000)
        if (Schema::hasTable('activity_submissions')) {
            if ($driver === 'mysql') {
                DB::statement('ALTER TABLE activity_submissions MODIFY score DECIMAL(8,2) NULL');
            } elseif ($driver === 'pgsql') {
                DB::statement('ALTER TABLE activity_submissions ALTER COLUMN score TYPE DECIMAL(8,2)');
            } elseif ($driver === 'sqlite') {
                // SQLite has no strict DECIMAL width — no-op
            }
        }

        // Treat unset points as 100 instead of 0 (0 breaks grade max validation)
        if (Schema::hasColumn('activities', 'points')) {
            DB::table('activities')
                ->where(function ($q) {
                    $q->where('points', 0)->orWhereNull('points');
                })
                ->update(['points' => 100]);

            if ($driver === 'mysql') {
                DB::statement('ALTER TABLE activities MODIFY points INT NULL DEFAULT 100');
            } elseif ($driver === 'pgsql') {
                DB::statement('ALTER TABLE activities ALTER COLUMN points SET DEFAULT 100');
            }
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if (Schema::hasTable('activity_submissions')) {
            if ($driver === 'mysql') {
                DB::statement('ALTER TABLE activity_submissions MODIFY score DECIMAL(5,2) NULL');
            } elseif ($driver === 'pgsql') {
                DB::statement('ALTER TABLE activity_submissions ALTER COLUMN score TYPE DECIMAL(5,2)');
            }
        }

        if (Schema::hasColumn('activities', 'points') && $driver === 'mysql') {
            DB::statement('ALTER TABLE activities MODIFY points INT NULL DEFAULT 0');
        } elseif (Schema::hasColumn('activities', 'points') && $driver === 'pgsql') {
            DB::statement('ALTER TABLE activities ALTER COLUMN points SET DEFAULT 0');
        }
    }
};
