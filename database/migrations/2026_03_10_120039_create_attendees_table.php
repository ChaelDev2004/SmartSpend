<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('attendees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('status')->default('confirmed'); // confirmed, cancelled, attended
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamps();


            $table->unique(['event_id', 'email']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('attendees');
    }
};
