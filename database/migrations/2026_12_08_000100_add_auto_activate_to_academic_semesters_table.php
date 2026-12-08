<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_semesters', function (Blueprint $table) {
            if (! Schema::hasColumn('academic_semesters', 'auto_activate')) {
                // True while a semester waits for its start date to open automatically.
                $table->boolean('auto_activate')->default(false)->after('is_active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('academic_semesters', function (Blueprint $table) {
            if (Schema::hasColumn('academic_semesters', 'auto_activate')) {
                $table->dropColumn('auto_activate');
            }
        });
    }
};
