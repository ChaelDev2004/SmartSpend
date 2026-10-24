<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            if (! Schema::hasColumn('events', 'posted_by')) {
                $table->foreignId('posted_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('events', 'posted_at')) {
                $table->timestamp('posted_at')->nullable()->after('posted_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            if (Schema::hasColumn('events', 'posted_by')) {
                $table->dropConstrainedForeignId('posted_by');
            }
            if (Schema::hasColumn('events', 'posted_at')) {
                $table->dropColumn('posted_at');
            }
        });
    }
};
