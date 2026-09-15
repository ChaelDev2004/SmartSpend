<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('attendances') || !Schema::hasColumn('attendances', 'scanned_by')) {
            return;
        }

        $column = collect(DB::select('SHOW COLUMNS FROM attendances WHERE Field = ?', ['scanned_by']))->first();
        $type = strtolower((string) ($column->Type ?? ''));

        // Already a proper FK-style integer column
        if (str_contains($type, 'bigint') || str_contains($type, 'int')) {
            return;
        }

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn('scanned_by');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('scanned_by')
                ->nullable()
                ->after('instructor_id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        //
    }
};
