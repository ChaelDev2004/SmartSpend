<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_submissions', function (Blueprint $table) {
            $table->boolean('is_late')->default(false)->after('status');
        });

        // Backfill: mark existing turn-ins that landed after the activity due date.
        if (Schema::hasTable('activities')) {
            $lateIds = DB::table('activity_submissions as s')
                ->join('activities as a', 'a.id', '=', 's.activity_id')
                ->whereNotNull('a.due_date')
                ->whereNotNull('s.submitted_at')
                ->whereColumn('s.submitted_at', '>', 'a.due_date')
                ->where('s.status', '!=', 'draft')
                ->pluck('s.id');

            if ($lateIds->isNotEmpty()) {
                DB::table('activity_submissions')
                    ->whereIn('id', $lateIds)
                    ->update(['is_late' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('activity_submissions', function (Blueprint $table) {
            $table->dropColumn('is_late');
        });
    }
};
