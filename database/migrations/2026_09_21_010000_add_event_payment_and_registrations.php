<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('payment_enabled')->default(false)->after('image');
            $table->decimal('payment_amount', 10, 2)->nullable()->after('payment_enabled');
            $table->unsignedInteger('paid_slots')->default(50)->after('payment_amount');
            $table->string('payment_method')->default('gcash')->after('paid_slots');
            $table->string('payment_account_name')->nullable()->after('payment_method');
            $table->string('payment_account_number')->nullable()->after('payment_account_name');
            $table->string('payment_qr_path')->nullable()->after('payment_account_number');
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name');
            $table->string('email');
            $table->string('phone', 50)->nullable();
            $table->string('proof_path');
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('pending'); // pending, approved, rejected
            $table->string('ticket_code')->nullable()->unique();
            $table->string('ticket_qr_path')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('reject_reason')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'email']);
            $table->index(['event_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registrations');

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn([
                'payment_enabled',
                'payment_amount',
                'paid_slots',
                'payment_method',
                'payment_account_name',
                'payment_account_number',
                'payment_qr_path',
            ]);
        });
    }
};
