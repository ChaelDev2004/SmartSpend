<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->after('is_active');
            }
            if (!Schema::hasColumn('users', 'archived_by')) {
                $table->foreignId('archived_by')->nullable()->after('archived_at')
                    ->constrained('users')->nullOnDelete();
            }
        });

        if (!Schema::hasTable('archive_settings')) {
            Schema::create('archive_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('purge_after_days')->default(30);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            DB::table('archive_settings')->insert([
                'purge_after_days' => 30,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'archived_by')) {
                $table->dropConstrainedForeignId('archived_by');
            }
            if (Schema::hasColumn('users', 'archived_at')) {
                $table->dropColumn('archived_at');
            }
        });

        Schema::dropIfExists('archive_settings');
    }
};
