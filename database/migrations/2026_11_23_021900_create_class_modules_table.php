<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('class_rooms')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('attachments')->nullable();
            $table->timestamps();

            $table->index(['class_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_modules');
    }
};
