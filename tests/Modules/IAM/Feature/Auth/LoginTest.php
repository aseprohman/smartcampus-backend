<?php

namespace Tests\Modules\IAM\Feature\Auth;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\IamLoginRateLimiter;
use App\Modules\IAM\Application\Services\PermissionService;
use App\Modules\IAM\Infrastructure\Eloquent\IamLoginAttempts;
use App\Modules\IAM\Infrastructure\Eloquent\IamMfaChallenges;
use App\Modules\IAM\Infrastructure\Eloquent\IamMfaMethods;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamSecurityEvents;
use App\Modules\IAM\Infrastructure\Eloquent\IamSessions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LoginTest extends IamFeatureTestCase
{
    public function test_login_success_issues_session_and_token_pair(): void
    {
        $sessionCountBefore = IamSessions::query()->count();
        $accessTokenCountBefore = Token::query()->count();
        $refreshTokenCountBefore = RefreshToken::query()->count();
        $loginAttemptCountBefore = IamLoginAttempts::query()->count();
        $securityEventCountBefore = IamSecurityEvents::query()->count();

        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'admin',
            'email' => 'admin@example.test',
        ]);
        $permissionCode = 'iam.dashboard.index.'.Str::lower(Str::random(6));
        $permissionId = (string) Str::uuid();
        $roleId = (string) Str::uuid();

        IamPermissions::query()->insert([
            'id' => $permissionId,
            'code' => $permissionCode,
            'name' => 'Dashboard access',
            'status' => 'active',
            'is_system' => false,
            'is_assignable' => true,
            'metadata' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        IamRoles::query()->insert([
            'id' => $roleId,
            'code' => 'role_'.Str::lower(Str::random(6)),
            'name' => 'Login Role',
            'status' => 'active',
            'is_system' => false,
            'is_assignable' => true,
            'metadata' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        IamUserRoles::query()->insert([
            'id' => (string) Str::uuid(),
            'user_id' => (string) $user->id,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        IamRolePermissions::query()->insert([
            'id' => (string) Str::uuid(),
            'role_id' => $roleId,
            'permission_id' => $permissionId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $client = $this->createClient([
            'client_id' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
            'name' => 'Portal Client',
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => 'ADMIN',
            'identifier_type' => 'username',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
            'guard' => 'API',
            'device_name' => 'MacBook',
        ], [
            'X-Request-Id' => '11111111-1111-1111-1111-111111111111',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Login processed successfully.')
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.session.guard', 'api')
            ->assertJsonPath('meta.correlation_id', '11111111-1111-1111-1111-111111111111');

        self::assertIsString($response->json('data.session.id'));
        self::assertNotSame('', (string) $response->json('data.session.id'));
        self::assertNull($response->json('data.session.token'));
        self::assertSame('Bearer', $response->json('data.token_type'));
        self::assertIsString($response->json('data.access_token'));
        self::assertNotSame('', (string) $response->json('data.access_token'));
        self::assertIsString($response->json('data.refresh_token'));
        self::assertNotSame('', (string) $response->json('data.refresh_token'));
        self::assertIsInt($response->json('data.expires_in'));
        $response->assertJsonMissingPath('data.permissions');
        $response->assertJsonMissingPath('data.roles');
        $response->assertJsonMissingPath('data.scopes');
        self::assertNull($response->json('data.tokens'));

        self::assertSame($sessionCountBefore + 1, IamSessions::query()->count());
        self::assertSame($accessTokenCountBefore + 1, Token::query()->count());
        self::assertSame($refreshTokenCountBefore + 1, RefreshToken::query()->count());
        self::assertSame($loginAttemptCountBefore + 1, IamLoginAttempts::query()->count());
        self::assertSame('succeeded', IamLoginAttempts::query()->latest('created_at')->firstOrFail()->status);
        self::assertSame($securityEventCountBefore + 1, IamSecurityEvents::query()->count());

        $mongoLoginAttempt = $this->latestMongoDocumentByKey('login_attempts', [
            'correlation_id' => '11111111-1111-1111-1111-111111111111',
        ]);

        self::assertIsArray($mongoLoginAttempt);
        self::assertSame($mongoLoginAttempt['_id'], $mongoLoginAttempt['event_id']);
        self::assertSame('11111111-1111-1111-1111-111111111111', $mongoLoginAttempt['correlation_id']);
        self::assertSame('login', $mongoLoginAttempt['name']);
        self::assertSame('succeeded', $mongoLoginAttempt['status']);
        self::assertSame('authenticated', $mongoLoginAttempt['reason']);
        self::assertSame('admin', $mongoLoginAttempt['identifier']);
        self::assertSame('username', $mongoLoginAttempt['identifier_type']);
        self::assertSame((string) $user->id, (string) $mongoLoginAttempt['user_id']);
        self::assertSame('api', $mongoLoginAttempt['guard']);
        self::assertFalse($mongoLoginAttempt['remember_me']);
        self::assertSame((string) $response->json('data.session.id'), (string) $mongoLoginAttempt['session_id']);
        self::assertFalse($mongoLoginAttempt['mfa_required']);
        self::assertArrayNotHasKey('metadata', $mongoLoginAttempt);
        self::assertArrayNotHasKey('summary', $mongoLoginAttempt);
        self::assertArrayNotHasKey('message', $mongoLoginAttempt);
        self::assertArrayNotHasKey('created_at', $mongoLoginAttempt);
        self::assertArrayNotHasKey('updated_at', $mongoLoginAttempt);
        self::assertArrayNotHasKey('occurred_at', $mongoLoginAttempt);

        $permissionSummary = app(PermissionService::class)->authorizationSummary((string) $user->id);
        $cacheService = app(IamCacheService::class);
        $cacheKey = $cacheService->userLoginCacheKey((string) $user->uid);

        self::assertTrue(Cache::has($cacheKey));
        $loginSnapshot = Cache::get($cacheKey);
        self::assertIsArray($loginSnapshot);
        self::assertArrayHasKey('mahasiswa', $loginSnapshot);
        self::assertArrayHasKey('dosenstaff', $loginSnapshot);
        self::assertArrayHasKey('pmbcalon', $loginSnapshot);
        self::assertContains($permissionCode, $permissionSummary['permission_codes'] ?? []);
    }

    public function test_login_failure_with_invalid_credentials_returns_standard_unauthenticated_response(): void
    {
        $loginAttemptCountBefore = IamLoginAttempts::query()->count();
        $securityEventCountBefore = IamSecurityEvents::query()->count();
        $this->provisionPassportPasswordGrantClient();

        $this->createUser([
            'username' => 'member',
            'email' => 'member@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'member-client-app',
            'name' => 'Member Client',
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => 'member',
            'identifier_type' => 'username',
            'password' => 'WrongPassword!',
            'client_id' => $client->client_id,
        ], [
            'X-Request-Id' => '22222222-2222-2222-2222-222222222222',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Invalid credentials.')
            ->assertJsonPath('code', ErrorCode::UNAUTHENTICATED->value)
            ->assertJsonPath('meta.correlation_id', '22222222-2222-2222-2222-222222222222')
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('file')
            ->assertJsonMissingPath('line');

        self::assertSame($loginAttemptCountBefore + 1, IamLoginAttempts::query()->count());
        self::assertSame('failed', IamLoginAttempts::query()->latest('created_at')->firstOrFail()->status);
        self::assertSame($securityEventCountBefore + 1, IamSecurityEvents::query()->count());

        $mongoLoginAttempt = $this->latestMongoDocumentByKey('login_attempts', [
            'correlation_id' => '22222222-2222-2222-2222-222222222222',
        ]);

        self::assertIsArray($mongoLoginAttempt);
        self::assertSame('failed', $mongoLoginAttempt['status']);
        self::assertSame('invalid_credentials', $mongoLoginAttempt['reason']);
        self::assertSame('member', $mongoLoginAttempt['identifier']);
        self::assertSame('username', $mongoLoginAttempt['identifier_type']);
        self::assertSame('api', $mongoLoginAttempt['guard']);
        self::assertFalse($mongoLoginAttempt['remember_me']);
        self::assertArrayNotHasKey('metadata', $mongoLoginAttempt);

        $rateLimiter = app(IamLoginRateLimiter::class);
        $rateLimitKey = $rateLimiter->key('member', '127.0.0.1');

        self::assertStringContainsString('-iam-rate-login-', $rateLimitKey);
        self::assertSame(1, $rateLimiter->attempts('member', '127.0.0.1'));
        self::assertStringNotContainsString('member', $rateLimitKey);
    }

    public function test_login_with_invalid_password_grant_client_returns_generic_service_unavailable_response(): void
    {
        config([
            'iam.passport.password_client_id' => '55555555-5555-4555-8555-555555555555',
            'iam.passport.password_client_secret' => 'missing-password-client-secret',
        ]);

        $user = $this->createUser([
            'username' => 'ops-admin',
            'email' => 'ops-admin@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => '44444444-4444-4444-8444-444444444444',
            'name' => 'Ops Client',
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'identifier_type' => 'username',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ], [
            'X-Request-Id' => '44444444-4444-4444-4444-444444444444',
        ]);

        $response->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'OAuth token issuance is unavailable.')
            ->assertJsonPath('code', ErrorCode::SERVICE_UNAVAILABLE->value)
            ->assertJsonPath('meta.correlation_id', '44444444-4444-4444-4444-444444444444')
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('exception');
    }

    public function test_login_with_verified_mfa_method_stays_authenticated_when_mfa_is_not_required(): void
    {
        config([
            'iam.mfa_enabled' => true,
            'iam.mfa_required' => false,
        ]);
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'mfa-optional',
            'email' => 'mfa-optional@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'mfa-optional-client',
            'name' => 'MFA Optional Client',
        ]);

        $method = new IamMfaMethods;
        $method->id = (string) Str::uuid();
        $method->user_id = (string) $user->id;
        $method->method_type = 'totp';
        $method->label = 'Primary TOTP';
        $method->channel = 'app';
        $method->identifier = 'mfa-optional@example.test';
        $method->status = 'active';
        $method->is_primary = true;
        $method->verified_at = now();
        $method->metadata = [];
        $method->save();

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => 'mfa-optional',
            'identifier_type' => 'username',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ], [
            'X-Request-Id' => '33333333-3333-3333-3333-333333333333',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.challenge', null)
            ->assertJsonPath('data.session.guard', 'api')
            ->assertJsonMissingPath('data.permissions')
            ->assertJsonMissingPath('data.roles')
            ->assertJsonMissingPath('data.scopes');

        self::assertSame(0, IamMfaChallenges::query()->count());
        self::assertNotNull($response->json('data.session.id'));
    }

    public function test_login_with_verified_mfa_method_returns_challenge_when_mfa_is_required(): void
    {
        config([
            'iam.mfa_enabled' => true,
            'iam.mfa_required' => true,
        ]);

        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'mfa-required',
            'email' => 'mfa-required@example.test',
        ]);

        $client = $this->createClient([
            'client_id' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
            'name' => 'MFA Client',
        ]);

        $methodId = (string) Str::uuid();

        $method = new IamMfaMethods;
        $method->id = $methodId;
        $method->user_id = (string) $user->id;
        $method->method_type = 'totp';
        $method->label = 'Primary TOTP';
        $method->channel = 'app';
        $method->identifier = 'mfa-required@example.test';
        $method->status = 'active';
        $method->is_primary = true;
        $method->verified_at = now();
        $method->metadata = [];
        $method->save();

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => 'mfa-required',
            'identifier_type' => 'username',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ], [
            'X-Request-Id' => '44444444-4444-4444-4444-444444444444',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'mfa_required')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.challenge.id', fn (mixed $value): bool => is_string($value) && $value !== '')
            ->assertJsonPath('data.challenge.challenge_token', fn (mixed $value): bool => is_string($value) && $value !== '')
            ->assertJsonPath('data.challenge.expires_at', fn (mixed $value): bool => is_string($value) && $value !== '')
            ->assertJsonPath('data.challenge.mfa_method.id', $methodId)
            ->assertJsonPath('data.challenge.mfa_method.method_type', 'totp')
            ->assertJsonPath('data.session', null)
            ->assertJsonPath('data.token_type', null)
            ->assertJsonPath('data.access_token', null)
            ->assertJsonPath('data.refresh_token', null)
            ->assertJsonPath('data.expires_in', null)
            ->assertJsonMissingPath('data.permissions')
            ->assertJsonMissingPath('data.roles')
            ->assertJsonMissingPath('data.scopes')
            ->assertJsonPath('data.tokens', null);

        self::assertSame(1, IamMfaChallenges::query()->count());
        self::assertSame('pending', IamMfaChallenges::query()->firstOrFail()->status);

        $mongoLoginAttempt = $this->latestMongoDocumentByKey('login_attempts', [
            'correlation_id' => '44444444-4444-4444-4444-444444444444',
        ]);

        self::assertIsArray($mongoLoginAttempt);
        self::assertSame('login', $mongoLoginAttempt['name']);
        self::assertSame('succeeded', $mongoLoginAttempt['status']);
        self::assertSame('mfa_required', $mongoLoginAttempt['reason']);
        self::assertSame('mfa-required', $mongoLoginAttempt['identifier']);
        self::assertSame('username', $mongoLoginAttempt['identifier_type']);
        self::assertTrue($mongoLoginAttempt['mfa_required']);
    }

    public function test_login_success_with_username_identifier_without_identifier_type(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'autodetect-user',
            'email' => 'autodetect-user@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'autodetect-username-client',
            'name' => 'Autodetect Username Client',
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => 'AUTODETECT-USER',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.username', 'autodetect-user')
            ->assertJsonPath('data.user.email', 'autodetect-user@example.test');
    }

    public function test_login_success_with_email_identifier_without_identifier_type(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'autodetect-email-user',
            'email' => 'autodetect-email@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'autodetect-email-client',
            'name' => 'Autodetect Email Client',
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => 'AUTODETECT-EMAIL@EXAMPLE.TEST',
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.username', 'autodetect-email-user')
            ->assertJsonPath('data.user.email', 'autodetect-email@example.test');
    }

    public function test_login_failure_with_invalid_email_without_identifier_type_returns_standard_unauthenticated_response(): void
    {
        $loginAttemptCountBefore = IamLoginAttempts::query()->count();
        $securityEventCountBefore = IamSecurityEvents::query()->count();
        $this->provisionPassportPasswordGrantClient();

        $this->createUser([
            'username' => 'email-member',
            'email' => 'email-member@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'email-member-client',
            'name' => 'Email Member Client',
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => 'EMAIL-MEMBER@EXAMPLE.TEST',
            'password' => 'WrongPassword!',
            'client_id' => $client->client_id,
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Invalid credentials.')
            ->assertJsonPath('code', ErrorCode::UNAUTHENTICATED->value);

        self::assertSame($loginAttemptCountBefore + 1, IamLoginAttempts::query()->count());
        self::assertSame('failed', IamLoginAttempts::query()->latest('created_at')->firstOrFail()->status);
        self::assertSame($securityEventCountBefore + 1, IamSecurityEvents::query()->count());
    }

    public function test_login_blocks_inactive_user_and_records_failed_attempt(): void
    {
        $loginAttemptCountBefore = IamLoginAttempts::query()->count();
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'inactive-member',
            'email' => 'inactive-member@example.test',
            'status' => 'inactive',
        ]);
        $client = $this->createClient([
            'client_id' => 'inactive-member-client',
            'name' => 'Inactive Member Client',
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->email,
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'User account is not active.')
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);

        self::assertSame($loginAttemptCountBefore + 1, IamLoginAttempts::query()->count());
        self::assertSame('failed', IamLoginAttempts::query()->latest('created_at')->firstOrFail()->status);
    }

    public function test_login_blocks_locked_user_and_records_failed_attempt(): void
    {
        $loginAttemptCountBefore = IamLoginAttempts::query()->count();
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'locked-member',
            'email' => 'locked-member@example.test',
            'locked_at' => now(),
        ]);
        $client = $this->createClient([
            'client_id' => 'locked-member-client',
            'name' => 'Locked Member Client',
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
            'client_id' => $client->client_id,
        ]);

        $response->assertStatus(423)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'User account is locked.')
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);

        self::assertSame($loginAttemptCountBefore + 1, IamLoginAttempts::query()->count());
        self::assertSame('failed', IamLoginAttempts::query()->latest('created_at')->firstOrFail()->status);
    }

    public function test_login_with_must_change_password_stays_compact_and_uses_api_guard(): void
    {
        $this->provisionPassportPasswordGrantClient();

        $user = $this->createUser([
            'username' => 'must-change-user',
            'email' => 'must-change-user@example.test',
            'must_change_password' => true,
        ]);

        $response = $this->postJson('/api/iam/auth/login', [
            'identifier' => $user->username,
            'password' => 'Secret123!',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.must_change_password', true)
            ->assertJsonPath('data.session.guard', 'api')
            ->assertJsonMissingPath('data.permissions')
            ->assertJsonMissingPath('data.roles')
            ->assertJsonMissingPath('data.scopes');
    }
}
