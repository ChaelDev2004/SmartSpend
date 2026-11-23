<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_rooms', function (Blueprint $table) {
            if (! Schema::hasColumn('class_rooms', 'semester_ends_at')) {
                $table->date('semester_ends_at')->nullable()->after('room');
            }
            if (! Schema::hasColumn('class_rooms', 'auto_archived')) {
                $table->boolean('auto_archived')->default(false)->after('archived_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('class_rooms', function (Blueprint $table) {
            if (Schema::hasColumn('class_rooms', 'auto_archived')) {
                $table->dropColumn('auto_archived');
            }
            if (Schema::hasColumn('class_rooms', 'semester_ends_at')) {
                $table->dropColumn('semester_ends_at');
            }
        });
    }
};
