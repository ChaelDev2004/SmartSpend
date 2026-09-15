<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMissingFieldsToDocumentsTable extends Migration
{
    public function up()
    {
        Schema::table('documents', function (Blueprint $table) {
            // First check what columns exist
            $columns = Schema::getColumnListing('documents');

            // Add expires_at (can't reference password since it doesn't exist yet)
            if (!in_array('expires_at', $columns)) {
                $table->timestamp('expires_at')->nullable()->after('is_featured');
            }

            // Add requires_login
            if (!in_array('requires_login', $columns)) {
                $table->boolean('requires_login')->default(false)->after('is_featured');
            }

            // Add password (this will be created now)
            if (!in_array('password', $columns)) {
                $table->string('password')->nullable()->after('viewable_by');
            }

            // Add view_count
            if (!in_array('view_count', $columns)) {
                $table->integer('view_count')->default(0)->after('download_count');
            }
        });
    }

    public function down()
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn(['expires_at', 'requires_login', 'password', 'view_count']);
        });
    }
}
