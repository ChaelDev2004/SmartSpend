<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add only qr_token, since qr_code_path already exists
            if (!Schema::hasColumn('users', 'qr_token')) {
                $table->string('qr_token')->nullable()->after('role');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'qr_token')) {
                $table->dropColumn('qr_token');
            }
        });
    }
};
