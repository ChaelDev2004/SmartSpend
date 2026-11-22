<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_modules', function (Blueprint $table) {
            if (! Schema::hasColumn('class_modules', 'view_count')) {
                $table->unsignedInteger('view_count')->default(0)->after('attachments');
            }
        });

        Schema::create('class_module_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_module_id')->constrained('class_modules')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('count')->default(1);
            $table->timestamp('first_viewed_at')->nullable();
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamps();

            $table->unique(['class_module_id', 'user_id']);
            $table->index(['class_module_id', 'last_viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_module_views');

        Schema::table('class_modules', function (Blueprint $table) {
            if (Schema::hasColumn('class_modules', 'view_count')) {
                $table->dropColumn('view_count');
            }
        });
    }
};
