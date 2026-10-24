<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ROLES_WITHOUT_FA = [
        'admin',
        'dean',
        'cbma_student',
        'instructor_admin',
        'super_admin',
        'guest',
        'working',
        'non_working',
        'sub_admin',
    ];

    private const ROLES_WITH_FA = [
        'admin',
        'dean',
        'cbma_student',
        'instructor_admin',
        'super_admin',
        'guest',
        'working',
        'non_working',
        'franchising_admin',
        'sub_admin',
    ];

    public function up(): void
    {
        if (Schema::hasTable('users')) {
            DB::table('users')->where('role', 'franchising_admin')->update(['role' => 'working']);
        }

        $this->updateRoleEnum(self::ROLES_WITHOUT_FA);
    }

    public function down(): void
    {
        $this->updateRoleEnum(self::ROLES_WITH_FA);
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
