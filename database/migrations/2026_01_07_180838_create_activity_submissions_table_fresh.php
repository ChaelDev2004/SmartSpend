<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('activity_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Using user_id as in your existing system
            $table->text('comment')->nullable(); // Using comment instead of content to match your existing column
            $table->string('file_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('file_type')->nullable();
            $table->decimal('file_size', 10, 2)->nullable(); // Size in KB
            $table->string('image_path')->nullable();
            $table->json('attachments')->nullable(); // For multiple file uploads
            $table->string('status')->default('submitted')->comment('submitted, reviewing, graded');
            $table->text('instructor_feedback')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();

            // Unique constraint: one user can only submit once per activity
            $table->unique(['activity_id', 'user_id']);

            // Indexes for better performance
            $table->index('status');
            $table->index('created_at');
            $table->index(['activity_id', 'status']);
            $table->index(['user_id', 'activity_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('activity_submissions');
    }
};
