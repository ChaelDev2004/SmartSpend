<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_reposts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('content_id')->constrained()->cascadeOnDelete();
            $table->timestamp('reposted_at')->useCurrent();
            $table->timestamps();

            $table->unique(['user_id', 'content_id']);
            $table->index(['user_id', 'reposted_at']);
        });

        Schema::create('event_reposts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->timestamp('reposted_at')->useCurrent();
            $table->timestamps();

            $table->unique(['user_id', 'event_id']);
            $table->index(['user_id', 'reposted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_reposts');
        Schema::dropIfExists('content_reposts');
    }
};
