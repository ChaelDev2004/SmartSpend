<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('franchise_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // Step 1: Personal Details
            $table->string('full_name');
            $table->string('email');
            $table->string('phone');
            $table->text('address');
            $table->string('occupation');
            $table->enum('employment_status', ['employed', 'self_employed', 'business_owner']);
            $table->string('current_employer')->nullable();
            $table->string('current_position')->nullable();
            $table->integer('years_of_experience')->nullable();
            $table->decimal('monthly_income', 10, 2)->nullable();
            $table->decimal('investment_capacity', 10, 2)->nullable();

            // Step 2: Business Details
            $table->string('business_name');
            $table->enum('business_type', ['new', 'existing'])->default('new');
            $table->string('preferred_franchise_name');
            $table->text('preferred_locations');
            $table->text('additional_locations')->nullable();
            $table->enum('franchise_type', ['food', 'retail', 'service', 'education', 'other']);
            $table->text('other_franchise_type')->nullable();

            // Step 3: Meeting Details
            $table->enum('meeting_type', ['f2f', 'online']);
            $table->text('availability_schedule');
            $table->text('additional_notes')->nullable();

            // Step 4: Documents (store as JSON)
            $table->json('documents')->nullable();

            // Application Status
            $table->enum('status', ['pending', 'under_review', 'approved', 'rejected', 'more_info_required'])->default('pending');
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('franchise_applications');
    }
};
