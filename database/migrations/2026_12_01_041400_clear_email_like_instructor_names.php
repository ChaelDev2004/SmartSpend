<?php

use App\Support\PersonName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roles = ['instructor_admin', 'instructor'];

        DB::table('users')
            ->whereIn('role', $roles)
            ->orderBy('id')
            ->chunkById(100, function ($users): void {
                foreach ($users as $user) {
                    $name = (string) ($user->name ?? '');
                    if (! PersonName::looksLikeEmail($name) && strcasecmp($name, (string) $user->email) !== 0) {
                        continue;
                    }

                    DB::table('users')->where('id', $user->id)->update([
                        'name' => 'Instructor',
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Irreversible cleanup — original email-like names are not restored.
    }
};
