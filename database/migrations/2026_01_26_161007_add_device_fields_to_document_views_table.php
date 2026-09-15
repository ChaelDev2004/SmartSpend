<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('document_views', function (Blueprint $table) {
            $table->string('device_type')->nullable()->after('city');
            $table->string('browser')->nullable()->after('device_type');
            $table->string('platform')->nullable()->after('browser');
            $table->string('referrer')->nullable()->after('platform');
        });
    }

    public function down(): void
    {
        Schema::table('document_views', function (Blueprint $table) {
            $table->dropColumn([
                'device_type',
                'browser',
                'platform',
                'referrer',
            ]);
        });
    }
};
