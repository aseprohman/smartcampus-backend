<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamRedisKeyFactory;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Container\Container;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IamRedisKeyFactoryTest extends TestCase
{
    #[DataProvider('environmentCodes')]
    public function test_environment_mapping_uses_expected_prefix_codes(string $environment, string $expected): void
    {
        $container = new Container;
        $container->instance('config', new ConfigRepository([
            'app' => [
                'env' => $environment,
            ],
        ]));
        Container::setInstance($container);

        $factory = new IamRedisKeyFactory;

        self::assertSame($expected, $factory->environmentCode());
    }

    public function test_user_login_snapshot_key_uses_uid_without_environment_prefix(): void
    {
        $factory = $this->makeFactory('testing');

        self::assertSame('iam:login:user-uid-1', $factory->userLoginSnapshotKey('user-uid-1'));
    }

    public function test_login_rate_limit_key_uses_hashes_instead_of_raw_identifier_or_ip(): void
    {
        $factory = $this->makeFactory('testing');

        $key = $factory->loginRateLimitKey('user@example.test', '127.0.0.1');

        self::assertStringStartsWith('test-iam-rate-login-', $key);
        self::assertStringNotContainsString('user@example.test', $key);
        self::assertStringNotContainsString('127.0.0.1', $key);
    }

    public function test_route_catalog_key_uses_single_global_key(): void
    {
        $factory = $this->makeFactory('testing');

        self::assertSame('iam:routes:catalog', $factory->routeCatalogKey());
    }

    public function test_command_lock_key_uses_standardized_slug_prefix(): void
    {
        $factory = $this->makeFactory('testing');

        self::assertSame(
            'test-iam-lock-cmd-cleanup-expired-oauth-tokens',
            $factory->commandLockKey('cleanup-expired-oauth-tokens')
        );
    }

    public function test_job_idempotency_key_includes_correlation_id_and_context_hash(): void
    {
        $factory = $this->makeFactory('testing');

        $key = $factory->jobIdempotency('invalidate-perm-cache', 'corr-1', [
            'targets' => [
                ['type' => 'user', 'identifier' => 'user-1'],
            ],
        ]);

        self::assertStringStartsWith('test-iam-idem-invalidate-perm-cache-corr-1-', $key);
    }

    public function test_sso_state_key_uses_standardized_prefix(): void
    {
        $factory = $this->makeFactory('testing');

        self::assertSame('test-iam-sso-state-state-123', $factory->ssoStateKey('state-123'));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function environmentCodes(): array
    {
        return [
            'local' => ['local', 'local'],
            'development' => ['development', 'dev'],
            'staging' => ['staging', 'stg'],
            'production' => ['production', 'prod'],
            'testing' => ['testing', 'test'],
        ];
    }

    private function makeFactory(string $environment): IamRedisKeyFactory
    {
        $container = new Container;
        $container->instance('config', new ConfigRepository([
            'app' => [
                'env' => $environment,
            ],
        ]));
        Container::setInstance($container);

        return new IamRedisKeyFactory;
    }
}
