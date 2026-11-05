<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instructor_file_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('direction', 32); // to_secretary | to_instructor
            $table->string('title');
            $table->text('message')->nullable();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_type', 32)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('status', 32)->default('pending'); // pending | handled | closed
            $table->foreignId('parent_id')->nullable()->constrained('instructor_file_reports')->nullOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->text('handled_note')->nullable();
            $table->timestamps();

            $table->index(['direction', 'status']);
            $table->index(['instructor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instructor_file_reports');
    }
};
