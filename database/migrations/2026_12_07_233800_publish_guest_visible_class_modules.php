<?php

use App\Models\ClassModule;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('class_modules') || ! Schema::hasTable('member_modules')) {
            return;
        }

        ClassModule::query()
            ->visibleToGuests()
            ->with('classRoom')
            ->each(function (ClassModule $module) {
                $module->syncGuestPublication(optional($module->classRoom)->instructor_id);
            });
    }

    public function down(): void
    {
        // Guest publications stay; instructors can unpublish by changing audience.
    }
};
