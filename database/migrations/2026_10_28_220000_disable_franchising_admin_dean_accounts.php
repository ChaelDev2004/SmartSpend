<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ROLES_WITHOUT_DEAN = [
        'admin',
        'cbma_student',
        'instructor_admin',
        'super_admin',
        'guest',
        'working',
        'non_working',
        'sub_admin',
        'secretary',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $disabledIds = DB::table('users')
            ->whereIn('role', ['dean', 'franchising_admin'])
            ->pluck('id');

        if ($disabledIds->isNotEmpty()) {
            DB::table('users')
                ->whereIn('id', $disabledIds)
                ->update([
                    'role' => 'guest',
                    'is_active' => 0,
                    'status' => 'inactive',
                    'updated_at' => now(),
                ]);

            if (Schema::hasTable('personal_access_tokens')) {
                DB::table('personal_access_tokens')
                    ->where('tokenable_type', 'App\\Models\\User')
                    ->whereIn('tokenable_id', $disabledIds)
                    ->delete();
            }
        }

        $this->updateRoleEnum(self::ROLES_WITHOUT_DEAN);
    }

    public function down(): void
    {
        $withDean = array_values(array_unique(array_merge(self::ROLES_WITHOUT_DEAN, ['dean'])));
        $this->updateRoleEnum($withDean);
    }

    private function updateRoleEnum(array $roles): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        if ($driver !== 'mysql') {
            return;
        }

        $quoted = implode(',', array_map(
            fn ($role) => "'" . str_replace("'", "''", $role) . "'",
            $roles
        ));

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM({$quoted}) NOT NULL DEFAULT 'guest'");
    }
};
