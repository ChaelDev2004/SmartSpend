<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('events')
            ->where('status', 'approved')
            ->whereNull('posted_at')
            ->whereNull('cancelled_at')
            ->update([
                'posted_at' => DB::raw('COALESCE(updated_at, created_at, NOW())'),
            ]);
    }

    public function down(): void
    {
        // Posted timestamps cannot be distinguished from a later Super Admin post.
    }
};
