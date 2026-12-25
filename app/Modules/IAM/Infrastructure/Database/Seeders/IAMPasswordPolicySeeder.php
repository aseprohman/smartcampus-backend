<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

final class IAMPasswordPolicySeeder extends Seeder
{
    private const DEFAULT_POLICY = [
        'code' => 'default',
        'name' => 'Default Password Policy',
        'description' => 'Baseline active password policy for all new IAM users.',
        'min_length' => 12,
        'max_length' => null,
        'require_uppercase' => true,
        'require_lowercase' => true,
        'require_numbers' => true,
        'require_symbols' => false,
        'password_history_count' => 5,
        'min_age_days' => 0,
        'max_age_days' => null,
        'lockout_attempts' => 5,
        'lockout_duration_minutes' => 30,
    ];

    public function run(): void
    {
        if (! Schema::hasTable('iam_password_policies')) {
            return;
        }

        IamPasswordPolicies::query()
            ->where('code', '!=', self::DEFAULT_POLICY['code'])
            ->update(['is_default' => false]);

        $policy = IamPasswordPolicies::withTrashed()->firstOrNew([
            'code' => self::DEFAULT_POLICY['code'],
        ]);

        $policy->fill([
            'name' => self::DEFAULT_POLICY['name'],
            'description' => self::DEFAULT_POLICY['description'],
            'min_length' => self::DEFAULT_POLICY['min_length'],
            'max_length' => self::DEFAULT_POLICY['max_length'],
            'require_uppercase' => self::DEFAULT_POLICY['require_uppercase'],
            'require_lowercase' => self::DEFAULT_POLICY['require_lowercase'],
            'require_numbers' => self::DEFAULT_POLICY['require_numbers'],
            'require_symbols' => self::DEFAULT_POLICY['require_symbols'],
            'password_history_count' => self::DEFAULT_POLICY['password_history_count'],
            'min_age_days' => self::DEFAULT_POLICY['min_age_days'],
            'max_age_days' => self::DEFAULT_POLICY['max_age_days'],
            'lockout_attempts' => self::DEFAULT_POLICY['lockout_attempts'],
            'lockout_duration_minutes' => self::DEFAULT_POLICY['lockout_duration_minutes'],
            'status' => 'active',
            'is_default' => true,
            'metadata' => [
                'seeded' => true,
                'seed_source' => 'app/Modules/IAM/Infrastructure/Database/Seeders/IAMPasswordPolicySeeder.php',
            ],
            'deleted_at' => null,
        ]);

        $policy->save();
    }
}
