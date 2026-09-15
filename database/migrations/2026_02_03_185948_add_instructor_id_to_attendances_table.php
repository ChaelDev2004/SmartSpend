<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('attendances')) {
            return;
        }

        if (!Schema::hasColumn('attendances', 'instructor_id')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->unsignedBigInteger('instructor_id')->nullable();
                $table->foreign('instructor_id')->references('id')->on('users')->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('attendances') || !Schema::hasColumn('attendances', 'instructor_id')) {
            return;
        }

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropForeign(['instructor_id']);
            $table->dropColumn('instructor_id');
        });
    }
};
