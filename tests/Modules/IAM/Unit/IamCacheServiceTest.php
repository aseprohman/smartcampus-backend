<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamCacheService;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

final class IamCacheServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private IamCacheService $service;

    private object $database;

    protected function setUp(): void
    {
        parent::setUp();

        $container = new Container;
        $container->instance('config', new ConfigRepository([
            'app' => [
                'env' => 'testing',
            ],
            'iam' => [
                'cache_ttl' => 300,
                'permission_cache_ttl' => 300,
                'login_snapshot_cache_ttl_minutes' => 15,
            ],
            'audit' => [
                'queue' => [
                    'connection' => 'redis',
                    'queue' => 'audit',
                ],
            ],
        ]));

        $this->database = new class
        {
            public int $transactionLevel = 0;

            /**
             * @var array<int, callable>
             */
            public array $afterCommitCallbacks = [];

            public function transactionLevel(): int
            {
                return $this->transactionLevel;
            }

            public function beginTransaction(): void
            {
                $this->transactionLevel++;
            }

            public function afterCommit(callable $callback): void
            {
                $this->afterCommitCallbacks[] = $callback;
            }

            public function commit(): void
            {
                $this->transactionLevel = max(0, $this->transactionLevel - 1);

                if ($this->transactionLevel > 0) {
                    return;
                }

                $callbacks = $this->afterCommitCallbacks;
                $this->afterCommitCallbacks = [];

                foreach ($callbacks as $callback) {
                    $callback();
                }
            }

            public function rollBack(): void
            {
                $this->transactionLevel = max(0, $this->transactionLevel - 1);

                if ($this->transactionLevel === 0) {
                    $this->afterCommitCallbacks = [];
                }
            }
        };

        $container->instance('db', $this->database);

        Container::setInstance($container);
        Facade::setFacadeApplication($container);
        Cache::swap(new CacheRepository(new ArrayStore));
        DB::swap($this->database);

        $this->service = new IamCacheService;
    }

    public function test_key_patterns_define_compact_cache_surface(): void
    {
        $patterns = $this->service->cacheKeyPatterns();

        self::assertSame('iam:login:{uid}', $patterns['login_snapshot']);
        self::assertSame('iam:routes:catalog', $patterns['route_catalog']);
        self::assertArrayHasKey('login_rate_limit', $patterns);
        self::assertArrayHasKey('command_lock', $patterns);
        self::assertArrayHasKey('job_idempotency', $patterns);
    }

    public function test_user_login_snapshot_is_read_through_by_uid(): void
    {
        $resolverCalls = 0;

        $first = $this->service->rememberUserLoginSnapshot(
            'user-uid-1',
            function () use (&$resolverCalls): array {
                $resolverCalls++;

                return [
                    'uid' => 'user-uid-1',
                    'user_id' => '1',
                    'username' => 'user-one',
                    'permissions' => ['iam.user.index'],
                    'roles' => ['operator'],
                    'scopes' => [],
                    'menus' => [],
                    'summary' => ['permission_codes' => ['iam.user.index']],
                    'cached_at' => now()->toISOString(),
                ];
            }
        );

        $second = $this->service->rememberUserLoginSnapshot(
            'user-uid-1',
            function () use (&$resolverCalls): array {
                $resolverCalls++;

                return [
                    'uid' => 'user-uid-1',
                    'user_id' => '1',
                    'username' => 'changed',
                    'permissions' => [],
                    'roles' => [],
                    'scopes' => [],
                    'menus' => [],
                    'summary' => ['permission_codes' => []],
                    'cached_at' => now()->toISOString(),
                ];
            }
        );

        self::assertSame(1, $resolverCalls);
        self::assertSame($first, $second);
        self::assertSame('iam:login:user-uid-1', $this->service->userLoginCacheKey('user-uid-1'));
    }

    public function test_user_login_snapshot_uses_dedicated_login_snapshot_ttl_config(): void
    {
        config()->set('iam.login_snapshot_cache_ttl_minutes', 2);
        config()->set('iam.permission_cache_ttl', 999);

        Cache::shouldReceive('has')
            ->once()
            ->with('iam:login:user-ttl-check')
            ->andReturn(false);
        Cache::shouldReceive('remember')
            ->once()
            ->with(
                'iam:login:user-ttl-check',
                120,
                Mockery::type(\Closure::class)
            )
            ->andReturnUsing(static fn (string $key, int $ttl, \Closure $resolver): array => $resolver());

        $result = $this->service->rememberUserLoginSnapshot(
            'user-ttl-check',
            static fn (): array => [
                'uid' => 'user-ttl-check',
                'permissions' => ['iam.user.index'],
                'summary' => ['permission_codes' => ['iam.user.index']],
            ]
        );

        self::assertSame('user-ttl-check', $result['uid']);
    }

    public function test_route_catalog_cache_uses_single_global_key(): void
    {
        $resolverCalls = 0;

        $first = $this->service->rememberRouteCatalog(function () use (&$resolverCalls): array {
            $resolverCalls++;

            return [
                'GET:api/master/hari' => [
                    'method' => 'GET',
                    'uri_pattern' => 'api/master/hari',
                    'permission_code' => 'master.hari.index',
                    'permission_id' => '1',
                ],
            ];
        });

        $second = $this->service->rememberRouteCatalog(function () use (&$resolverCalls): array {
            $resolverCalls++;

            return [];
        });

        self::assertSame('iam:routes:catalog', $this->service->routeCatalogCacheKey());
        self::assertSame(1, $resolverCalls);
        self::assertSame($first, $second);
    }

    public function test_find_permission_in_login_snapshot_uses_root_permissions_and_normalizes_code(): void
    {
        Cache::put('iam:login:user-uid-findperm', [
            'uid' => 'user-uid-findperm',
            'permissions' => ['iam.user.index', 'master.kota.show'],
            'summary' => ['permission_codes' => []],
            'cached_at' => '2026-06-09T10:00:00+07:00',
        ], 300);

        $result = $this->service->findPermissionInLoginSnapshot('user-uid-findperm', ' MASTER.KOTA.SHOW ');

        self::assertSame([
            'uid' => 'user-uid-findperm',
            'permission_code' => 'master.kota.show',
            'cached_at' => '2026-06-09T10:00:00+07:00',
            'ttl' => null,
            'status' => true,
            'found' => true,
        ], $result);
    }

    public function test_find_permission_in_login_snapshot_falls_back_to_summary_permission_codes(): void
    {
        Cache::put('iam:login:user-uid-summary', [
            'uid' => 'user-uid-summary',
            'permissions' => [],
            'summary' => ['permission_codes' => ['akademik.mahasiswa.index']],
            'cached_at' => '2026-06-09T10:00:00+07:00',
        ], 300);

        $result = $this->service->findPermissionInLoginSnapshot('user-uid-summary', 'AKADEMIK.MAHASISWA.INDEX');

        self::assertTrue($result['status']);
        self::assertTrue($result['found']);
        self::assertSame('akademik.mahasiswa.index', $result['permission_code']);
    }

    public function test_find_permission_in_login_snapshot_returns_inactive_status_when_cache_is_missing(): void
    {
        $result = $this->service->findPermissionInLoginSnapshot('missing-uid', 'iam.user.index');

        self::assertSame([
            'uid' => 'missing-uid',
            'permission_code' => 'iam.user.index',
            'cached_at' => null,
            'ttl' => null,
            'status' => false,
            'found' => false,
        ], $result);
    }

    public function test_find_permission_in_login_snapshot_handles_invalid_payload(): void
    {
        Cache::put('iam:login:user-uid-invalid', 'not-an-array', 300);

        $result = $this->service->findPermissionInLoginSnapshot('user-uid-invalid', 'iam.user.index');

        self::assertTrue($result['status']);
        self::assertFalse($result['found']);
        self::assertNull($result['cached_at']);
        self::assertNull($result['ttl']);
    }

    public function test_delete_current_user_permission_cache_keys_forgets_login_snapshot_key(): void
    {
        $this->service->rememberUserLoginSnapshot('user-uid-5', static fn (): array => [
            'uid' => 'user-uid-5',
            'permissions' => ['iam.user.index'],
            'summary' => ['permission_codes' => ['iam.user.index']],
        ]);

        $keys = $this->service->currentUserPermissionCacheKeys('user-uid-5');

        self::assertTrue(Cache::has($keys['login_snapshot']));

        $result = $this->service->deleteCurrentUserPermissionCacheKeys('user-uid-5');

        self::assertSame('iam:login:user-uid-5', $result['login_snapshot_key']);
        self::assertTrue($result['login_snapshot_existed']);
        self::assertTrue($result['login_snapshot_deleted']);
        self::assertSame(1, $result['deleted_count']);
        self::assertFalse(Cache::has($keys['login_snapshot']));
    }

    public function test_dispatch_permission_invalidation_executes_after_commit(): void
    {
        $this->service->rememberUserLoginSnapshot('user-99', static fn (): array => [
            'uid' => 'user-99',
            'summary' => ['permission_codes' => ['iam.user.index']],
        ]);
        self::assertTrue(Cache::has('iam:login:user-99'));

        $this->database->beginTransaction();
        $this->service->dispatchPermissionInvalidationJob('corr-1', [
            ['type' => 'user', 'identifier' => 'user-99'],
        ]);

        self::assertTrue(Cache::has('iam:login:user-99'));

        $this->database->commit();

        self::assertFalse(Cache::has('iam:login:user-99'));
    }

    public function test_user_invalidation_is_deferred_until_commit_and_skipped_on_rollback(): void
    {
        $this->service->rememberUserLoginSnapshot('user-after-commit', static fn (): array => [
            'uid' => 'user-after-commit',
            'summary' => ['permission_codes' => ['iam.user.index']],
        ]);

        $this->database->beginTransaction();
        $this->service->invalidateUser('user-after-commit');

        self::assertTrue(Cache::has('iam:login:user-after-commit'));

        $this->database->rollBack();

        self::assertTrue(Cache::has('iam:login:user-after-commit'));

        $this->database->beginTransaction();
        $this->service->invalidateUser('user-after-commit');
        $this->database->commit();

        self::assertFalse(Cache::has('iam:login:user-after-commit'));
    }

    public function test_route_catalog_invalidation_is_deferred_until_commit(): void
    {
        Cache::put('iam:routes:catalog', ['GET:api/master/hari' => ['permission_code' => 'master.hari.index']], 300);

        $this->database->beginTransaction();
        $this->service->invalidateRoutePermissions();

        self::assertTrue(Cache::has('iam:routes:catalog'));

        $this->database->commit();

        self::assertFalse(Cache::has('iam:routes:catalog'));
    }
}
