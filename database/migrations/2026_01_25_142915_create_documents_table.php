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
       // database/migrations/xxxx_xx_xx_create_documents_table.php
Schema::create('documents', function (Blueprint $table) {
    $table->id();
    $table->string('title');
    $table->text('description')->nullable();
    $table->string('file_path');
    $table->string('file_name');
    $table->string('file_type'); // pdf, doc, docx, ppt, pptx, xls, xlsx
    $table->unsignedBigInteger('file_size');
    $table->string('category')->nullable();
    $table->json('viewable_by')->nullable(); // ['sub_admin', 'cbma_student', 'guest', 'all']
    $table->boolean('is_published')->default(true);
    $table->boolean('is_featured')->default(false);
    $table->integer('download_count')->default(0);
    $table->unsignedBigInteger('uploaded_by');
    $table->foreign('uploaded_by')->references('id')->on('users')->onDelete('cascade');
    $table->timestamps();
    $table->softDeletes();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
