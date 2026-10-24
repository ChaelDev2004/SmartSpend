<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE events MODIFY purpose VARCHAR(20) NULL DEFAULT NULL');
        }

        DB::table('events')->where('purpose', 'mod')->update(['purpose' => null]);

        Schema::table('events', function (Blueprint $table) {
            if (! Schema::hasColumn('events', 'mop_roles')) {
                $table->json('mop_roles')->nullable()->after('purpose');
            }
        });
    }

    public function down(): void
    {
        DB::table('events')->whereNull('purpose')->update(['purpose' => 'mod']);

        Schema::table('events', function (Blueprint $table) {
            if (Schema::hasColumn('events', 'mop_roles')) {
                $table->dropColumn('mop_roles');
            }
        });
    }
};
