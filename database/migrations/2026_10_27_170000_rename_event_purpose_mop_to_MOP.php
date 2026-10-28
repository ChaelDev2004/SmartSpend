<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('events')->where('purpose', 'mop')->update(['purpose' => 'MOP']);
    }

    public function down(): void
    {
        DB::table('events')->where('purpose', 'MOP')->update(['purpose' => 'mop']);
    }
};
