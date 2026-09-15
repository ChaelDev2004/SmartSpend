<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // Force drop the table
        Schema::dropIfExists('activity_submissions');

        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        echo "Table activity_submissions dropped forcefully!\n";
    }

    public function down()
    {
        // Nothing to do in down() - we can't recreate dropped table
        // You would need to run migrations again
    }
};
