    <?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  // In the migration file
public function up()
{
    Schema::table('events', function (Blueprint $table) {
        $table->timestamp('cancelled_at')->nullable();
        $table->unsignedBigInteger('cancelled_by')->nullable();
        $table->text('cancel_reason')->nullable();

        // Foreign key constraint
        $table->foreign('cancelled_by')->references('id')->on('users')->onDelete('set null');
    });
}

public function down()
{
    Schema::table('events', function (Blueprint $table) {
        $table->dropForeign(['cancelled_by']);
        $table->dropColumn(['cancelled_at', 'cancelled_by', 'cancel_reason']);
    });
}
};
