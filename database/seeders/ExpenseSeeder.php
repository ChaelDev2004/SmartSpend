<?php

namespace Database\Seeders;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ExpenseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'cbma_student',
            'instructor_admin',
            'super_admin',
            'guest',
            'working',
            'non_working',
            'franchising_admin',
        ];

        $sampleExpenses = [
            ['type' => 'expense', 'category' => 'Food',           'amount' => 250.00,   'notes' => 'Lunch at canteen'],
            ['type' => 'expense', 'category' => 'Transportation', 'amount' => 80.00,    'notes' => 'Jeepney fare'],
            ['type' => 'expense', 'category' => 'Bills',          'amount' => 1500.00,  'notes' => 'Electricity bill'],
            ['type' => 'expense', 'category' => 'Entertainment',  'amount' => 350.00,   'notes' => 'Movie night'],
            ['type' => 'expense', 'category' => 'Travelling',     'amount' => 2000.00,  'notes' => 'Palawan trip'],
            ['type' => 'expense', 'category' => 'Health',         'amount' => 500.00,   'notes' => 'Vitamins'],
            ['type' => 'income',  'category' => 'Salary',         'amount' => 25000.00, 'notes' => 'Monthly salary'],
            ['type' => 'income',  'category' => 'Allowance',      'amount' => 5000.00,  'notes' => 'Monthly allowance'],
            ['type' => 'income',  'category' => 'Freelance',      'amount' => 8000.00,  'notes' => 'Web project'],
        ];

        foreach ($roles as $role) {
            $user = User::firstOrCreate(
                ['email' => "{$role}@example.com"],
                [
                    'name'     => ucfirst(str_replace('_', ' ', $role)),
                    'password' => bcrypt('password'),
                    'role'     => $role,
                ]
            );

            foreach ($sampleExpenses as $i => $data) {
                Expense::create([
                    'user_id'          => $user->id,
                    'type'             => $data['type'],
                    'amount'           => $data['amount'],
                    'category'         => $data['category'],
                    'notes'            => $data['notes'],
                    'transaction_date' => Carbon::now()->subDays($i * 2),
                ]);
            }
        }

        $this->command->info('Expense seeder completed for all roles.');
    }
}
