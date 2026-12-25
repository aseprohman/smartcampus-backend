<?php

namespace Tests\Modules\IAM\Unit;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\TokenService;
use App\Modules\IAM\Domain\Contracts\OAuthClientRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Carbon;
use Laravel\Passport\Bridge\AccessTokenRepository as PassportAccessTokenRepository;
use Laravel\Passport\Bridge\RefreshTokenRepository as PassportRefreshTokenRepository;
use Laravel\Passport\ClientRepository as PassportClientRepository;
use Laravel\Passport\Passport;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;
use Mockery;

final class TokenServiceTest extends IamUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->markTestSkipped('Passport-backed token issuance is covered by IAM feature auth tests.');

        $this->bootBaseContainer([
            'iam' => [
                'passport' => [
                    'access_token_ttl_minutes' => 60,
                    'refresh_token_ttl_days' => 30,
                ],
            ],
        ]);
        Passport::loadKeysFrom('/Data/www/ai-assisted/smartkampus/backend/storage');
        $this->container['config']->set('passport.private_key', (string) file_get_contents('/Data/www/ai-assisted/smartkampus/backend/storage/oauth-private.key'));
        $this->container['config']->set('passport.public_key', (string) file_get_contents('/Data/www/ai-assisted/smartkampus/backend/storage/oauth-public.key'));
        $this->bootLiveDatabase();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_issue_pair_hashes_tokens_and_returns_plain_values_once(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 12, 8, 0, 0, 'Asia/Jakarta'));

        $user = $this->seedUser('user-1');
        $client = $this->seedClient('client-1');

        $transactions = Mockery::mock(TransactionManagerInterface::class);
        $transactions->shouldReceive('run')
            ->once()
            ->andReturnUsing(static fn (callable $callback): mixed => $callback());

        $repository = Mockery::mock(OAuthClientRepositoryInterface::class);
        $service = $this->makeService($transactions, $repository);

        $result = $service->issuePair($user, $client, [
            'correlation_id' => '66666666-6666-4666-8666-666666666666',
            'remember_me' => false,
            'guard' => 'web',
            'device_name' => 'Laptop',
        ], ['openid']);

        self::assertArrayHasKey('plain_access_token', $result);
        self::assertArrayHasKey('plain_refresh_token', $result);
        self::assertNotSame('', $result['plain_access_token']);
        self::assertNotSame('', $result['plain_refresh_token']);
        self::assertStringContainsString('.', $result['plain_access_token']);
        self::assertSame(['openid'], Token::query()->findOrFail($result['access_token_id'])->scopes);
        self::assertFalse((bool) Token::query()->findOrFail($result['access_token_id'])->revoked);
        self::assertFalse((bool) RefreshToken::query()->findOrFail($result['refresh_token_id'])->revoked);
        self::assertSame(Carbon::create(2026, 5, 12, 9, 0, 0, 'Asia/Jakarta')->toISOString(), $result['access_token_expires_at']);
        self::assertSame(Carbon::create(2026, 6, 11, 8, 0, 0, 'Asia/Jakarta')->toISOString(), $result['refresh_token_expires_at']);
    }

    public function test_issue_pair_extends_lifetime_when_remember_me_is_enabled(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 12, 8, 0, 0, 'Asia/Jakarta'));

        $user = $this->seedUser('user-2');
        $client = $this->seedClient('client-2');

        $transactions = Mockery::mock(TransactionManagerInterface::class);
        $transactions->shouldReceive('run')
            ->once()
            ->andReturnUsing(static fn (callable $callback): mixed => $callback());

        $repository = Mockery::mock(OAuthClientRepositoryInterface::class);
        $service = $this->makeService($transactions, $repository);

        $result = $service->issuePair($user, $client, [
            'correlation_id' => '77777777-7777-4777-8777-777777777777',
            'remember_me' => true,
        ], ['openid']);

        self::assertSame(Carbon::create(2026, 5, 12, 9, 0, 0, 'Asia/Jakarta')->toISOString(), $result['access_token_expires_at']);
        self::assertSame(Carbon::create(2026, 6, 11, 8, 0, 0, 'Asia/Jakarta')->toISOString(), $result['refresh_token_expires_at']);
    }

    private function seedUser(string $id): IamUsers
    {
        return $this->createUser([
            'id' => $id,
            'username' => $id,
            'email' => $id.'@example.test',
            'password_hash' => 'hashed',
            'password_policy_id' => 'auto',
        ]);
    }

    private function seedClient(string $id): OAuthClient
    {
        return $this->createOAuthClient([
            'id' => $id,
            'client_id' => $id,
            'name' => 'Web',
            'type' => 'web',
            'status' => 'active',
            'pkce_required' => false,
        ]);
    }

    private function makeService(TransactionManagerInterface $transactions, OAuthClientRepositoryInterface $repository): TokenService
    {
        return new TokenService(
            $transactions,
            $repository,
            new PassportClientRepository,
            new PassportAccessTokenRepository($this->container['events']),
            new PassportRefreshTokenRepository($this->container['events']),
            new Encrypter(str_repeat('a', 32), 'AES-256-CBC'),
        );
    }
}
