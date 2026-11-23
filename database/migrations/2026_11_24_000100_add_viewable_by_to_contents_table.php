<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('contents', 'viewable_by')) {
            Schema::table('contents', function (Blueprint $table) {
                $table->json('viewable_by')->nullable()->after('category');
            });
        }

        DB::table('contents')
            ->whereNull('viewable_by')
            ->update(['viewable_by' => json_encode(['all'])]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('contents', 'viewable_by')) {
            Schema::table('contents', function (Blueprint $table) {
                $table->dropColumn('viewable_by');
            });
        }
    }
};
