<?php

namespace Tests\Modules\IAM\Feature\Commands;

use Laravel\Passport\Client as PassportClient;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class EnsurePassportPasswordClientCommandTest extends IamFeatureTestCase
{
    public function test_command_reuses_configured_active_password_grant_client(): void
    {
        $client = $this->provisionPassportPasswordGrantClient('Existing Password Client');

        $this->artisan('iam:passport:ensure-password-client')
            ->expectsOutputToContain('IAM password grant client aktif sudah sinkron dengan config runtime.')
            ->expectsOutputToContain(sprintf('client_id: %s', (string) $client->getKey()))
            ->expectsOutputToContain('Diagnostic snapshot:')
            ->expectsOutputToContain('provider_matches: true')
            ->expectsOutputToContain('Recovery checklist:')
            ->expectsOutputToContain(sprintf('PASSPORT_PASSWORD_CLIENT_ID=%s', (string) $client->getKey()))
            ->expectsOutputToContain(sprintf('PASSPORT_PASSWORD_CLIENT_SECRET=%s', (string) $client->plainSecret))
            ->assertSuccessful();
    }

    public function test_command_creates_password_grant_client_when_missing(): void
    {
        config([
            'iam.passport.password_client_id' => null,
            'iam.passport.password_client_secret' => null,
        ]);

        Passport::client()->newQuery()->where('revoked', false)->delete();

        $beforeCount = Passport::client()->newQuery()->count();

        $this->artisan('iam:passport:ensure-password-client')
            ->expectsOutputToContain('IAM password grant client berhasil dibuat.')
            ->expectsOutputToContain('Diagnostic snapshot:')
            ->expectsOutputToContain('configured_client_id: [missing]')
            ->expectsOutputToContain('Recovery checklist:')
            ->expectsOutputToContain('PASSPORT_PASSWORD_CLIENT_ID=')
            ->expectsOutputToContain('PASSPORT_PASSWORD_CLIENT_SECRET=')
            ->assertSuccessful();

        self::assertGreaterThan($beforeCount, Passport::client()->newQuery()->count());
    }

    public function test_command_rotates_existing_password_grant_client_and_revokes_old_one(): void
    {
        $existing = $this->provisionPassportPasswordGrantClient('Rotated Password Client');

        $this->artisan('iam:passport:ensure-password-client', [
            '--rotate' => true,
        ])
            ->expectsOutputToContain('client aktif lama sudah direvoke')
            ->expectsOutputToContain('Recovery checklist:')
            ->expectsOutputToContain('PASSPORT_PASSWORD_CLIENT_ID=')
            ->expectsOutputToContain('PASSPORT_PASSWORD_CLIENT_SECRET=')
            ->assertSuccessful();

        /** @var PassportClient $oldClient */
        $oldClient = Passport::client()->newQuery()->findOrFail($existing->getKey());
        self::assertTrue((bool) $oldClient->revoked);

        $activeClient = Passport::client()->newQuery()
            ->where('revoked', false)
            ->orderByDesc('created_at')
            ->first();

        self::assertInstanceOf(PassportClient::class, $activeClient);
        self::assertNotSame((string) $existing->getKey(), (string) $activeClient->getKey());
    }

    public function test_command_surfaces_runtime_mismatch_when_configured_client_is_missing(): void
    {
        $activeClient = $this->provisionPassportPasswordGrantClient('Active Password Client');

        config([
            'iam.passport.password_client_id' => '55555555-5555-4555-8555-555555555555',
            'iam.passport.password_client_secret' => 'stale-secret-value',
        ]);

        $this->artisan('iam:passport:ensure-password-client')
            ->expectsOutputToContain('Active password grant client ditemukan')
            ->expectsOutputToContain(sprintf('active_client_id: %s', (string) $activeClient->getKey()))
            ->expectsOutputToContain('configured_client_id: 55555555-5555-4555-8555-555555555555')
            ->expectsOutputToContain('configured_secret_present: true')
            ->expectsOutputToContain('configured_client_exists: false')
            ->expectsOutputToContain('configured_client_lookup_failed: false')
            ->expectsOutputToContain('Recovery checklist:')
            ->expectsOutputToContain('Jalankan ulang dengan --rotate')
            ->assertFailed();
    }
}
