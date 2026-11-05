<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ROLES = [
        'admin',
        'cbma_student',
        'instructor_admin',
        'super_admin',
        'guest',
        'working',
        'non_working',
        'sub_admin',
        'secretary',
        'business',
    ];

    public function up(): void
    {
        if (Schema::hasTable('users')) {
            if (! Schema::hasColumn('users', 'franchise_approved_at')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->timestamp('franchise_approved_at')->nullable()->after('last_login_at');
                });
            }

            $this->updateRoleEnum(self::ROLES);
        }

        if (Schema::hasTable('franchise_applications')) {
            Schema::table('franchise_applications', function (Blueprint $table) {
                if (! Schema::hasColumn('franchise_applications', 'business_user_id')) {
                    $table->foreignId('business_user_id')
                        ->nullable()
                        ->after('user_id')
                        ->constrained('users')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('franchise_applications', 'provisioned_at')) {
                    $table->timestamp('provisioned_at')->nullable()->after('approved_at');
                }

                if (! Schema::hasColumn('franchise_applications', 'provisioned_by')) {
                    $table->foreignId('provisioned_by')
                        ->nullable()
                        ->after('provisioned_at')
                        ->constrained('users')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('franchise_applications')) {
            Schema::table('franchise_applications', function (Blueprint $table) {
                if (Schema::hasColumn('franchise_applications', 'provisioned_by')) {
                    $table->dropConstrainedForeignId('provisioned_by');
                }
                if (Schema::hasColumn('franchise_applications', 'business_user_id')) {
                    $table->dropConstrainedForeignId('business_user_id');
                }
                if (Schema::hasColumn('franchise_applications', 'provisioned_at')) {
                    $table->dropColumn('provisioned_at');
                }
            });
        }

        if (Schema::hasTable('users')) {
            DB::table('users')->where('role', 'business')->update(['role' => 'guest']);

            $withoutBusiness = array_values(array_diff(self::ROLES, ['business']));
            $this->updateRoleEnum($withoutBusiness);

            if (Schema::hasColumn('users', 'franchise_approved_at')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->dropColumn('franchise_approved_at');
                });
            }
        }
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
