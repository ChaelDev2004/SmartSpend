<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('events', 'posted_at')) {
            Schema::table('events', function (Blueprint $table) {
                $table->timestamp('posted_at')->nullable();
            });
        }

        if (! Schema::hasColumn('events', 'posted_by')) {
            Schema::table('events', function (Blueprint $table) {
                $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }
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
