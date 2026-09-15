<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('content_views', function (Blueprint $table) {
            $table->id();

            // Foreign key to users table
            $table->foreignId('user_id')
                ->constrained()
                ->onDelete('cascade');

            // Foreign key to contents table
            $table->foreignId('content_id')
                ->constrained()
                ->onDelete('cascade');

            // When the view occurred
            $table->timestamp('viewed_at');

            // Count of views from this user for this content
            $table->unsignedInteger('count')->default(1);

            $table->timestamps();

            // Unique constraint to prevent duplicate user-content pairs
            $table->unique(['user_id', 'content_id']);

            // Index for faster queries
            $table->index(['content_id', 'viewed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_views');
    }
};
