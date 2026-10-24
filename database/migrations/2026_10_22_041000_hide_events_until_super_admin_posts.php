<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('events')
            ->whereNull('posted_by')
            ->update(['posted_at' => null]);
    }

    public function down(): void
    {
        // Visibility is restored only when Super Admin posts the event.
    }
};
