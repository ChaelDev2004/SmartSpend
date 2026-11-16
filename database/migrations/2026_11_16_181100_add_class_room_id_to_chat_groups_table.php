<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_groups', function (Blueprint $table) {
            $table->foreignId('class_room_id')
                ->nullable()
                ->after('created_by')
                ->constrained('class_rooms')
                ->nullOnDelete();

            $table->unique('class_room_id');
        });
    }

    public function down(): void
    {
        Schema::table('chat_groups', function (Blueprint $table) {
            $table->dropUnique(['class_room_id']);
            $table->dropConstrainedForeignId('class_room_id');
        });
    }
};
