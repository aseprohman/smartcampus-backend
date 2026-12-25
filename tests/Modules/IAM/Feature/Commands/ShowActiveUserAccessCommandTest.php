<?php

namespace Tests\Modules\IAM\Feature\Commands;

use App\Modules\IAM\Application\Services\IamCacheService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Artisan;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class ShowActiveUserAccessCommandTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('cache.default', 'array');
        Cache::store('array')->flush();
    }

    public function test_it_displays_only_routes_allowed_by_the_cached_permissions(): void
    {
        $user = $this->createUser([
            'username' => 'active-cache-user',
            'email' => 'active-cache-user@example.test',
        ]);
        $cache = app(IamCacheService::class);

        Cache::put($cache->userLoginCacheKey((string) $user->uid), [
            'permissions' => ['mahasiswa.me.context.show'],
            'summary' => ['permission_codes' => ['mahasiswa.me.schedule.index']],
            'cached_at' => '2026-08-05T10:00:00+07:00',
        ], 300);
        Cache::put($cache->routeCatalogCacheKey(), [
            'GET:api/mahasiswa/me/context' => [
                'method' => 'GET',
                'uri_pattern' => 'api/mahasiswa/me/context',
                'permission_code' => 'mahasiswa.me.context.show',
            ],
            'GET:api/mahasiswa/me/schedule' => [
                'method' => 'GET',
                'uri_pattern' => 'api/mahasiswa/me/schedule',
                'permission_code' => 'mahasiswa.me.schedule.index',
            ],
            'DELETE:api/system/users/{user}' => [
                'method' => 'DELETE',
                'uri_pattern' => 'api/system/users/{user}',
                'permission_code' => 'iam.user.delete',
            ],
        ], 300);

        self::assertCount(2, $cache->activeAccessFromCache((string) $user->uid)['routes']);

        $exitCode = Artisan::call('iam:cache:access', [
            'username' => 'ACTIVE-CACHE-USER',
            '--json' => true,
        ]);
        $output = Artisan::output();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('"permission_count":2', $output);
        self::assertStringContainsString('api/mahasiswa/me/context', $output);
        self::assertStringContainsString('api/mahasiswa/me/schedule', $output);
        self::assertStringNotContainsString('api/system/users/{user}', $output);
    }

    public function test_it_fails_when_login_snapshot_cache_is_missing(): void
    {
        $this->createUser([
            'username' => 'uncached-user',
            'email' => 'uncached-user@example.test',
        ]);

        $this->artisan('iam:cache:access', [
            'username' => 'uncached-user',
            '--json' => true,
        ])
            ->expectsOutputToContain('"login_snapshot_cached":false')
            ->assertFailed();
    }
}
