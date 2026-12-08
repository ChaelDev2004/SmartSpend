<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Guest modules are authored by an instructor without a class.
 *
 * - class_modules.class_id becomes nullable (class-less guest modules).
 * - class_modules.instructor_id records the author so ownership no longer
 *   depends on the class. Existing rows are backfilled from their class.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_modules', function (Blueprint $table) {
            if (! Schema::hasColumn('class_modules', 'instructor_id')) {
                $table->foreignId('instructor_id')
                    ->nullable()
                    ->after('class_id')
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->index(['instructor_id', 'class_id']);
            }
        });

        Schema::table('class_modules', function (Blueprint $table) {
            $table->unsignedBigInteger('class_id')->nullable()->change();
        });

        DB::table('class_modules')
            ->whereNull('instructor_id')
            ->whereNotNull('class_id')
            ->update([
                'instructor_id' => DB::raw('(select instructor_id from class_rooms where class_rooms.id = class_modules.class_id)'),
            ]);
    }

    public function down(): void
    {
        // Class-less guest modules cannot satisfy NOT NULL class_id.
        DB::table('member_modules')
            ->whereIn('class_module_id', DB::table('class_modules')->whereNull('class_id')->select('id'))
            ->delete();
        DB::table('class_modules')->whereNull('class_id')->delete();

        Schema::table('class_modules', function (Blueprint $table) {
            $table->unsignedBigInteger('class_id')->nullable(false)->change();
        });

        Schema::table('class_modules', function (Blueprint $table) {
            if (Schema::hasColumn('class_modules', 'instructor_id')) {
                $table->dropIndex(['instructor_id', 'class_id']);
                $table->dropConstrainedForeignId('instructor_id');
            }
        });
    }
};
