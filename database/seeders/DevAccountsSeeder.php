<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DevAccountsSeeder extends Seeder
{
    /**
     * Shared password for all local/dev role accounts.
     */
    public const PASSWORD = 'password';

    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Super Admin Dev',
                'email' => 'superadmin@dev.test',
                'role' => 'super_admin',
            ],
            [
                'name' => 'Admin Dev',
                'email' => 'admin@dev.test',
                'role' => 'admin',
            ],
            [
                'name' => 'Dean Dev',
                'email' => 'dean@dev.test',
                'role' => 'dean',
            ],
            [
                'name' => 'Sub Admin Dev',
                'email' => 'subadmin@dev.test',
                'role' => 'sub_admin',
            ],
            [
                'name' => 'Secretary Dev',
                'email' => 'secretary@dev.test',
                'role' => 'secretary',
            ],
            [
                'name' => 'Instructor Dev',
                'email' => 'instructor@dev.test',
                'role' => 'instructor_admin',
            ],
            [
                'name' => 'Student Dev',
                'email' => 'student@dev.test',
                'role' => 'cbma_student',
                'student_id' => 'STU-DEV-001',
            ],
            [
                'name' => 'Working Dev',
                'email' => 'working@dev.test',
                'role' => 'working',
            ],
            [
                'name' => 'Non Working Dev',
                'email' => 'nonworking@dev.test',
                'role' => 'non_working',
            ],
            [
                'name' => 'Guest Dev',
                'email' => 'guest@dev.test',
                'role' => 'guest',
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make(self::PASSWORD),
                    'role' => $account['role'],
                    'status' => 'active',
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'student_id' => $account['student_id'] ?? null,
                    'phone' => '09000000000',
                ]
            );
        }

        $this->command?->info('Dev accounts seeded. Password for all: ' . self::PASSWORD);
        $this->command?->table(
            ['Role', 'Email'],
            collect($accounts)->map(fn ($a) => [$a['role'], $a['email']])->all()
        );
    }
}
