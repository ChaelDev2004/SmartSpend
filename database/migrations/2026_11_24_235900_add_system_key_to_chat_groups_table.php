<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_groups', function (Blueprint $table) {
            if (! Schema::hasColumn('chat_groups', 'system_key')) {
                $table->string('system_key', 64)->nullable()->unique()->after('class_room_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('chat_groups', function (Blueprint $table) {
            if (Schema::hasColumn('chat_groups', 'system_key')) {
                $table->dropUnique(['system_key']);
                $table->dropColumn('system_key');
            }
        });
    }
};
