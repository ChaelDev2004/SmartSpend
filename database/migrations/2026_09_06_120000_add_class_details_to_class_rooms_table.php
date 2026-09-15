<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_rooms', function (Blueprint $table) {
            if (!Schema::hasColumn('class_rooms', 'description')) {
                $table->text('description')->nullable()->after('name');
            }
            if (!Schema::hasColumn('class_rooms', 'subject')) {
                $table->string('subject')->nullable()->after('description');
            }
            if (!Schema::hasColumn('class_rooms', 'schedule')) {
                $table->string('schedule')->nullable()->after('subject');
            }
            if (!Schema::hasColumn('class_rooms', 'room')) {
                $table->string('room')->nullable()->after('schedule');
            }
            if (!Schema::hasColumn('class_rooms', 'image_path')) {
                $table->string('image_path')->nullable()->after('room');
            }
        });
    }

    public function down(): void
    {
        Schema::table('class_rooms', function (Blueprint $table) {
            foreach (['description', 'subject', 'schedule', 'room', 'image_path'] as $column) {
                if (Schema::hasColumn('class_rooms', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
