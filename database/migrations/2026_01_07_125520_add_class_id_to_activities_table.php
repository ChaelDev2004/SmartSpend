<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // database/migrations/2026_01_05_173358_add_class_id_to_activities_table.php
public function up()
{
    // Only add the column if it doesn't exist
    if (!Schema::hasColumn('activities', 'class_id')) {
        Schema::table('activities', function (Blueprint $table) {
            $table->foreignId('class_id')->nullable()->after('id');
        });
    }
}

public function down()
{
    Schema::table('activities', function (Blueprint $table) {
        // Check if column exists before dropping
        if (Schema::hasColumn('activities', 'class_id')) {
            $table->dropColumn('class_id');
        }
    });
}
};
