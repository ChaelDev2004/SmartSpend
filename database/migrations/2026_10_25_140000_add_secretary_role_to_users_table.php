<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ROLES = [
        'admin',
        'dean',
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
        $this->updateRoleEnum(self::ROLES);
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            DB::table('users')->where('role', 'secretary')->update(['role' => 'guest']);
        }

        $this->updateRoleEnum(array_values(array_diff(self::ROLES, ['secretary'])));
    }

    private function updateRoleEnum(array $roles): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        $quoted = implode(',', array_map(fn ($role) => "'" . str_replace("'", "''", $role) . "'", $roles));

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM({$quoted}) NOT NULL DEFAULT 'guest'");
        }
    }
};
