<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('document_views', function (Blueprint $table) {
            // Only add the missing analytics columns
            if (!Schema::hasColumn('document_views', 'device_type')) {
                $table->string('device_type')->nullable()->after('city');
            }
            if (!Schema::hasColumn('document_views', 'browser')) {
                $table->string('browser')->nullable()->after('device_type');
            }
            if (!Schema::hasColumn('document_views', 'platform')) {
                $table->string('platform')->nullable()->after('browser');
            }
            if (!Schema::hasColumn('document_views', 'referrer')) {
                $table->string('referrer')->nullable()->after('platform');
            }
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
