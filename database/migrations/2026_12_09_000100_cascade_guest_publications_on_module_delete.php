<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * member_modules.class_module_id was nullOnDelete: when a class was deleted
 * (class_modules cascade at the DB level) the guest publication survived with
 * class_module_id = NULL and looked like a Super Admin module, so it stayed in
 * the guest feed. Cascade instead so the publication goes with its module.
 */
return new class extends Migration
{
    public function up(): void
    {
        // SQLite (tests) cannot alter foreign keys; ClassModule/ClassRoom
        // deleting hooks cover Eloquent deletes there.
        if (DB::getDriverName() === 'sqlite' || ! Schema::hasColumn('member_modules', 'class_module_id')) {
            return;
        }

        Schema::table('member_modules', function (Blueprint $table) {
            $table->dropForeign(['class_module_id']);
        });

        Schema::table('member_modules', function (Blueprint $table) {
            $table->foreign('class_module_id')
                ->references('id')
                ->on('class_modules')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // SQLite (tests) cannot alter foreign keys; ClassModule/ClassRoom
        // deleting hooks cover Eloquent deletes there.
        if (DB::getDriverName() === 'sqlite' || ! Schema::hasColumn('member_modules', 'class_module_id')) {
            return;
        }

        Schema::table('member_modules', function (Blueprint $table) {
            $table->dropForeign(['class_module_id']);
        });

        Schema::table('member_modules', function (Blueprint $table) {
            $table->foreign('class_module_id')
                ->references('id')
                ->on('class_modules')
                ->nullOnDelete();
        });
    }
};
