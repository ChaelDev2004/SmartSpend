<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Intentionally a no-op.
     * Previous version incorrectly dropped activities.class_id.
     * class_id is required and belongs on activities.
     */
    public function up(): void
    {
        if (Schema::hasColumn('activities', 'class_room_id')) {
            Schema::table('activities', function (Blueprint $table) {
                try {
                    $table->dropForeign(['class_room_id']);
                } catch (\Throwable $e) {
                    // FK may not exist
                }
                $table->dropColumn('class_room_id');
            });
        }
    }

    public function down(): void
    {
        //
    }
};
