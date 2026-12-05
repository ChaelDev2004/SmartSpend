<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_modules', function (Blueprint $table) {
            if (! Schema::hasColumn('class_modules', 'audience')) {
                $table->string('audience', 20)->default('student')->after('description');
                $table->index(['class_id', 'audience']);
            }
        });

        Schema::table('member_modules', function (Blueprint $table) {
            if (! Schema::hasColumn('member_modules', 'class_module_id')) {
                $table->foreignId('class_module_id')
                    ->nullable()
                    ->after('created_by')
                    ->constrained('class_modules')
                    ->nullOnDelete();
                $table->unique('class_module_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('member_modules', function (Blueprint $table) {
            if (Schema::hasColumn('member_modules', 'class_module_id')) {
                $table->dropUnique(['class_module_id']);
                $table->dropConstrainedForeignId('class_module_id');
            }
        });

        Schema::table('class_modules', function (Blueprint $table) {
            if (Schema::hasColumn('class_modules', 'audience')) {
                $table->dropIndex(['class_id', 'audience']);
                $table->dropColumn('audience');
            }
        });
    }
};
