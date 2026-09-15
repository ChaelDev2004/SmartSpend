<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('activities')) {
            return;
        }

        if (!Schema::hasColumn('activities', 'class_id')) {
            Schema::table('activities', function (Blueprint $table) {
                $table->foreignId('class_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('class_rooms')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('activities') || !Schema::hasColumn('activities', 'class_id')) {
            return;
        }

        Schema::table('activities', function (Blueprint $table) {
            $table->dropForeign(['class_id']);
            $table->dropColumn('class_id');
        });
    }
};
