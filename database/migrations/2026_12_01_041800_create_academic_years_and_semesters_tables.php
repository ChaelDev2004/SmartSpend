<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('academic_years')) {
            Schema::create('academic_years', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->date('starts_on')->nullable();
                $table->date('ends_on')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('academic_semesters')) {
            Schema::create('academic_semesters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->string('name');
                $table->string('code', 20)->nullable();
                $table->date('starts_on')->nullable();
                $table->date('ends_on')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['academic_year_id', 'is_active']);
            });
        }

        Schema::table('class_rooms', function (Blueprint $table) {
            if (! Schema::hasColumn('class_rooms', 'academic_semester_id')) {
                $table->foreignId('academic_semester_id')
                    ->nullable()
                    ->after('semester_ends_at')
                    ->constrained('academic_semesters')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('class_rooms', function (Blueprint $table) {
            if (Schema::hasColumn('class_rooms', 'academic_semester_id')) {
                $table->dropConstrainedForeignId('academic_semester_id');
            }
        });

        Schema::dropIfExists('academic_semesters');
        Schema::dropIfExists('academic_years');
    }
};
