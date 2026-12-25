<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

final class IAMOAuthClientSeeder extends Seeder
{
    private const CLIENTS = [
        [
            'id' => '9aeac19c-5f89-4a7c-9fd6-0ad4fcb2fd10',
            'code' => 'web',
            'name' => 'Web Portal',
            'provider' => 'passport_users',
            'grant_types' => ['authorization_code', 'refresh_token'],
            'redirect_uris' => ['WEB_CALLBACK'],
            'secret_env_keys' => [
                'IAM_OAUTH_WEB_CLIENT_SECRET',
                'IAM_WEB_CLIENT_SECRET',
                'IAM_OAUTH_CLIENT_WEB_SECRET',
            ],
        ],
        [
            'id' => '7c2c2cd1-29fb-4705-b0f0-9dc4f213f49b',
            'code' => 'mobile',
            'name' => 'Mobile App',
            'provider' => 'passport_users',
            'grant_types' => ['authorization_code', 'refresh_token'],
            'redirect_uris' => ['MOBILE_CALLBACK'],
            'secret_env_keys' => [
                'IAM_OAUTH_MOBILE_CLIENT_SECRET',
                'IAM_MOBILE_CLIENT_SECRET',
                'IAM_OAUTH_CLIENT_MOBILE_SECRET',
            ],
        ],
        [
            'id' => '8fdd295f-373e-4421-94fb-9b0f503d17de',
            'code' => 'admin',
            'name' => 'Admin Portal',
            'provider' => 'passport_users',
            'grant_types' => ['authorization_code', 'refresh_token'],
            'redirect_uris' => ['ADMIN_CALLBACK'],
            'secret_env_keys' => [
                'IAM_OAUTH_ADMIN_CLIENT_SECRET',
                'IAM_ADMIN_CLIENT_SECRET',
                'IAM_OAUTH_CLIENT_ADMIN_SECRET',
            ],
        ],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('oauth_clients')) {
            return;
        }

        foreach (self::CLIENTS as $definition) {
            $this->seedClient($definition);
        }
    }

    /**
     * @param array{
     *     id: string,
     *     code: string,
     *     name: string,
     *     provider: string,
     *     grant_types: array<int, string>,
     *     redirect_uris: array<int, string>,
     *     secret_env_keys: array<int, string>
     * } $definition
     */
    private function seedClient(array $definition): void
    {
        $client = OAuthClient::query()->firstOrNew([
            'id' => $definition['id'],
        ]);

        $clientSecret = $this->resolveClientSecret($definition['code'], $definition['secret_env_keys']);

        $appUrl = $this->appUrl();

        $client->fill([
            'id' => $definition['id'],
            'name' => $definition['name'],
            'secret' => $clientSecret,
            'provider' => $definition['provider'],
            'grant_types' => $definition['grant_types'],
            'redirect_uris' => $this->resolvePlaceholders($definition['redirect_uris'], $appUrl),
            'revoked' => false,
        ]);

        $client->saveOrFail();
    }

    /**
     * @param array<int, string> $envKeys
     */
    private function resolveClientSecret(string $clientId, array $envKeys): string
    {
        foreach ($envKeys as $envKey) {
            $value = trim((string) env($envKey, ''));

            if ($value !== '') {
                return $value;
            }
        }

        return $this->derivedFallbackSecret($clientId);
    }

    private function derivedFallbackSecret(string $clientId): string
    {
        $seed = trim((string) config('app.key', ''));

        if ($seed === '') {
            $seed = trim((string) config('app.name', 'smartkampus'));
        }

        return hash_hmac('sha256', 'iam.oauth.client.' . $clientId, $seed);
    }

    private function appUrl(): string
    {
        $url = trim((string) config('app.url', ''));

        return $url !== '' ? rtrim($url, '/') : 'http://localhost';
    }

    /**
     * @param array<int, string> $values
     * @return array<int, string>
     */
    private function resolvePlaceholders(array $values, string $appUrl): array
    {
        $resolved = [];

        foreach ($values as $value) {
            $resolved[] = match ($value) {
                'APP_URL' => $appUrl,
                'WEB_CALLBACK' => $appUrl . '/auth/callback',
                'MOBILE_CALLBACK' => $appUrl . '/oauth/mobile/callback',
                'ADMIN_CALLBACK' => $appUrl . '/admin/auth/callback',
                default => $value,
            };
        }

        return $resolved;
    }
}
