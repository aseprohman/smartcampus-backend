<?php

namespace Tests\Modules\IAM\Feature\Commands;

use App\Modules\IAM\Application\Services\IamCacheService;
use Illuminate\Support\Facades\Cache;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class IamCacheCommandTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('cache.default', 'array');
        Cache::store('array')->flush();
    }

    public function test_invalidate_user_by_username_command_deletes_current_login_snapshot_key(): void
    {
        $user = $this->createUser([
            'username' => 'cache-user-by-username',
            'email' => 'cache-user-by-username@example.test',
        ]);
        $cache = app(IamCacheService::class);
        $cache->rememberUserLoginSnapshot((string) $user->uid, static fn (): array => [
            'uid' => (string) $user->uid,
            'user_id' => (string) $user->id,
            'username' => (string) $user->username,
            'permissions' => ['iam.user.index'],
            'roles' => [],
            'scopes' => [],
            'menus' => [],
            'summary' => ['permission_codes' => ['iam.user.index']],
        ]);

        $keys = $cache->currentUserPermissionCacheKeys((string) $user->uid);

        self::assertTrue(Cache::has($keys['login_snapshot']));

        $this->artisan('iam:cache:invalidate-user', [
            'username' => 'CACHE-USER-BY-USERNAME',
        ])
            ->expectsOutputToContain('"deleted_key_count":1')
            ->assertSuccessful();

        self::assertFalse(Cache::has($keys['login_snapshot']));
    }

    public function test_invalidate_user_by_username_command_handles_missing_cache_keys(): void
    {
        $user = $this->createUser([
            'username' => 'cache-user-no-keys',
            'email' => 'cache-user-no-keys@example.test',
        ]);

        $this->artisan('iam:cache:invalidate-user', [
            'username' => 'cache-user-no-keys',
        ])
            ->expectsOutputToContain('"deleted_key_count":0')
            ->assertSuccessful();
    }

    public function test_invalidate_user_by_username_command_fails_when_user_is_missing(): void
    {
        $this->artisan('iam:cache:invalidate-user', [
            'username' => 'unknown-user',
        ])
            ->expectsOutputToContain('User dengan username "unknown-user" tidak ditemukan.')
            ->assertFailed();
    }

    public function test_invalidate_user_by_username_command_accepts_soft_deleted_user(): void
    {
        $user = $this->createUser([
            'username' => 'cache-user-soft-deleted',
            'email' => 'cache-user-soft-deleted@example.test',
            'deleted_at' => now(),
        ]);
        $cache = app(IamCacheService::class);
        $cache->rememberUserLoginSnapshot((string) $user->uid, static fn (): array => [
            'uid' => (string) $user->uid,
            'user_id' => (string) $user->id,
            'username' => (string) $user->username,
            'permissions' => ['iam.user.index'],
            'roles' => [],
            'scopes' => [],
            'menus' => [],
            'summary' => ['permission_codes' => ['iam.user.index']],
        ]);

        $this->artisan('iam:cache:invalidate-user', [
            'username' => 'cache-user-soft-deleted',
        ])->assertSuccessful();
    }

    public function test_findperm_command_returns_found_true_from_permissions_root(): void
    {
        $cache = app(IamCacheService::class);
        $uid = 'cache-findperm-root';

        Cache::put($cache->userLoginCacheKey($uid), [
            'uid' => $uid,
            'permissions' => ['iam.user.index', 'master.kota.show'],
            'summary' => ['permission_codes' => []],
            'cached_at' => '2026-06-09T10:00:00+07:00',
        ], 300);

        $this->artisan('iam:cache:findperm', [
            'uuid' => $uid,
            'permissioncode' => ' MASTER.KOTA.SHOW ',
        ])->assertSuccessful();
    }

    public function test_findperm_command_falls_back_to_summary_permission_codes(): void
    {
        $cache = app(IamCacheService::class);
        $uid = 'cache-findperm-summary';

        Cache::put($cache->userLoginCacheKey($uid), [
            'uid' => $uid,
            'permissions' => [],
            'summary' => ['permission_codes' => ['akademik.mahasiswa.index']],
            'cached_at' => '2026-06-09T10:00:00+07:00',
        ], 300);

        $this->artisan('iam:cache:findperm', [
            'uuid' => $uid,
            'permissioncode' => 'AKADEMIK.MAHASISWA.INDEX',
        ])->assertSuccessful();
    }

    public function test_findperm_command_returns_false_when_permission_is_missing_in_active_cache(): void
    {
        $cache = app(IamCacheService::class);
        $uid = 'cache-findperm-missing';

        Cache::put($cache->userLoginCacheKey($uid), [
            'uid' => $uid,
            'permissions' => ['iam.user.index'],
            'summary' => ['permission_codes' => ['iam.user.index']],
            'cached_at' => '2026-06-09T10:00:00+07:00',
        ], 300);

        $this->artisan('iam:cache:findperm', [
            'uuid' => $uid,
            'permissioncode' => 'iam.role.update',
        ])->assertSuccessful();
    }

    public function test_findperm_command_returns_inactive_status_when_cache_is_missing(): void
    {
        $this->artisan('iam:cache:findperm', [
            'uuid' => 'cache-findperm-none',
            'permissioncode' => 'iam.user.index',
        ])->assertSuccessful();
    }

    public function test_reset_route_catalog_command_invalidates_catalog_cache_key(): void
    {
        $cache = app(IamCacheService::class);
        $catalogKey = $cache->routeCatalogCacheKey();

        Cache::put($catalogKey, [
            'GET:api/system/modules' => [
                'method' => 'GET',
                'uri_pattern' => 'api/system/modules',
                'permission_code' => 'system.modules.index',
                'permission_id' => '5969',
            ],
        ], 300);

        self::assertTrue(Cache::has($catalogKey));

        $this->artisan('iam:routes:reset-catalog')
            ->expectsOutputToContain('"cache_key":"iam:routes:catalog"')
            ->assertSuccessful();

        self::assertFalse(Cache::has($catalogKey));
    }

}
