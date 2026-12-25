<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

final class IAMIdentityProviderSeeder extends Seeder
{
    private const PROVIDERS = [
        [
            'code' => 'google',
            'name' => 'Google',
            'type' => 'oidc',
            'issuer_url' => 'https://accounts.google.com',
            'authorization_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token_url' => 'https://oauth2.googleapis.com/token',
            'userinfo_url' => 'https://openidconnect.googleapis.com/v1/userinfo',
            'jwks_url' => 'https://www.googleapis.com/oauth2/v3/certs',
            'default_scopes' => ['openid', 'email', 'profile'],
            'client_id_env' => 'IAM_SSO_GOOGLE_CLIENT_ID',
            'client_secret_env' => 'IAM_SSO_GOOGLE_CLIENT_SECRET',
            'callback_url_env' => 'IAM_SSO_GOOGLE_CALLBACK_URL',
        ],
        [
            'code' => 'microsoft',
            'name' => 'Microsoft',
            'type' => 'oidc',
            'issuer_url' => 'https://login.microsoftonline.com/common/v2.0',
            'authorization_url' => 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize',
            'token_url' => 'https://login.microsoftonline.com/common/oauth2/v2.0/token',
            'userinfo_url' => 'https://graph.microsoft.com/oidc/userinfo',
            'jwks_url' => 'https://login.microsoftonline.com/common/discovery/v2.0/keys',
            'default_scopes' => ['openid', 'email', 'profile'],
            'client_id_env' => 'IAM_SSO_MICROSOFT_CLIENT_ID',
            'client_secret_env' => 'IAM_SSO_MICROSOFT_CLIENT_SECRET',
            'callback_url_env' => 'IAM_SSO_MICROSOFT_CALLBACK_URL',
        ],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('iam_identity_providers')) {
            return;
        }

        foreach (self::PROVIDERS as $definition) {
            $this->seedProvider($definition);
        }
    }

    /**
     * @param array{
     *     code:string,
     *     name:string,
     *     type:string,
     *     issuer_url:string,
     *     authorization_url:string,
     *     token_url:string,
     *     userinfo_url:string,
     *     jwks_url:string,
     *     default_scopes:array<int,string>,
     *     client_id_env:string,
     *     client_secret_env:string,
     *     callback_url_env:string
     * } $definition
     */
    private function seedProvider(array $definition): void
    {
        $provider = IamIdentityProviders::withTrashed()->firstOrNew([
            'code' => $definition['code'],
        ]);

        $clientId = $this->envString($definition['client_id_env']);
        $clientSecret = $this->envString($definition['client_secret_env']);
        $callbackUrl = $this->envString($definition['callback_url_env']);

        $provider->fill([
            'name' => $definition['name'],
            'type' => $definition['type'],
            'status' => 'disabled',
            'issuer_url' => $definition['issuer_url'],
            'authorization_url' => $definition['authorization_url'],
            'token_url' => $definition['token_url'],
            'userinfo_url' => $definition['userinfo_url'],
            'jwks_url' => $definition['jwks_url'],
            'client_id' => $clientId,
            'client_secret_encrypted' => $clientSecret !== null ? Crypt::encryptString($clientSecret) : null,
            'scopes' => $definition['default_scopes'],
            'attribute_mapping' => [
                'subject' => 'sub',
                'email' => 'email',
                'email_verified' => 'email_verified',
                'name' => 'name',
                'avatar_url' => 'picture',
            ],
            'metadata' => [
                'seeded' => true,
                'seed_source' => 'app/Modules/IAM/Infrastructure/Database/Seeders/IAMIdentityProviderSeeder.php',
                'callback_url' => $callbackUrl,
                'authorization_params' => [],
            ],
            'deleted_at' => null,
        ]);

        $provider->save();
    }

    private function envString(string $key): ?string
    {
        $value = trim((string) env($key, ''));

        return $value === '' ? null : $value;
    }
}
