<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use App\Modules\IAM\Infrastructure\Eloquent\IamOauthScopes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

final class IAMOAuthScopeSeeder extends Seeder
{
    private const SCOPES = [
        ['code' => 'openid', 'name' => 'OpenID', 'description' => 'OpenID Connect identity scope.', 'is_default' => true],
        ['code' => 'profile', 'name' => 'Profile', 'description' => 'Read the basic profile information.', 'is_default' => true],
        ['code' => 'email', 'name' => 'Email', 'description' => 'Read the email address of the authenticated user.', 'is_default' => true],
        ['code' => 'offline_access', 'name' => 'Offline Access', 'description' => 'Allow refresh token issuance for offline access.', 'is_default' => true],
        ['code' => 'iam.read', 'name' => 'IAM Read', 'description' => 'Read IAM-related resources.', 'is_default' => false],
        ['code' => 'iam.write', 'name' => 'IAM Write', 'description' => 'Write IAM-related resources.', 'is_default' => false],
        ['code' => 'profile.read', 'name' => 'Profile Read', 'description' => 'Read extended user profile information.', 'is_default' => false],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('iam_oauth_scopes')) {
            return;
        }

        foreach (self::SCOPES as $definition) {
            $scope = IamOauthScopes::withTrashed()->firstOrNew([
                'code' => $definition['code'],
            ]);

            $scope->fill([
                'name' => $scope->exists ? $scope->name : $definition['name'],
                'description' => $scope->exists ? $scope->description : $definition['description'],
                'status' => 'active',
                'is_default' => $definition['is_default'],
                'is_system' => true,
                'metadata' => array_merge((array) ($scope->metadata ?? []), [
                    'seeded' => true,
                    'seed_source' => 'app/Modules/IAM/Infrastructure/Database/Seeders/IAMOAuthScopeSeeder.php',
                ]),
                'deleted_at' => null,
            ]);

            $scope->save();
        }
    }
}
