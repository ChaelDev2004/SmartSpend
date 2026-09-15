<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ── Migration 1: chat_conversations ───────────────────────────────────────────

return new class extends Migration
{
    public function up(): void
    {
        // ── chat_conversations ─────────────────────────────────────────────────
        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['direct', 'group'])->default('direct');
            $table->string('name')->nullable();           // group name only
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->json('allowed_roles')->nullable();    // role whitelist for groups
            $table->timestamps();
        });

        // ── chat_participants (pivot) ──────────────────────────────────────────
        Schema::create('chat_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')
                  ->constrained('chat_conversations')
                  ->cascadeOnDelete();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['conversation_id', 'user_id']);
        });

        // ── chat_messages ──────────────────────────────────────────────────────
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')
                  ->constrained('chat_conversations')
                  ->cascadeOnDelete();
            $table->foreignId('sender_id')
                  ->constrained('users')
                  ->cascadeOnDelete();
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // Speed up unread queries
            $table->index(['conversation_id', 'is_read']);
            $table->index(['conversation_id', 'sender_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_participants');
        Schema::dropIfExists('chat_conversations');
    }
};
