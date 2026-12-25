<?php

namespace Tests\Modules\IAM\Feature;

use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsersMapping;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CacheInvalidationAfterCommitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::swap(new CacheRepository(new ArrayStore));
    }

    public function test_rollback_does_not_delete_user_login_snapshot(): void
    {
        $cache = app(IamCacheService::class);
        $cache->rememberUserLoginSnapshot('rollback-user', static fn (): array => [
            'uid' => 'rollback-user',
            'summary' => ['permission_codes' => ['iam.user.index']],
        ]);

        DB::beginTransaction();

        try {
            $cache->invalidateUser('rollback-user');

            self::assertTrue(Cache::has('iam:login:rollback-user'));
        } finally {
            DB::rollBack();
        }

        self::assertTrue(Cache::has('iam:login:rollback-user'));
    }

    public function test_commit_deletes_route_catalog_after_transaction(): void
    {
        $cache = app(IamCacheService::class);
        Cache::put('iam:routes:catalog', ['GET:api/master/hari' => ['permission_code' => 'master.hari.index']], 300);

        DB::beginTransaction();

        $cache->invalidateRoutePermissions('iam.permission.view');

        self::assertTrue(Cache::has('iam:routes:catalog'));

        DB::commit();

        self::assertFalse(Cache::has('iam:routes:catalog'));
    }

    public function test_mapping_change_invalidates_user_login_snapshot_after_commit(): void
    {
        $user = new IamUsers;
        $user->uid = (string) Str::uuid();
        $user->username = 'mapping-cache-'.Str::lower(Str::random(12));
        $user->email = $user->username.'@example.test';
        $user->password_hash = Hash::make('Secret123!');
        $user->status = 'active';
        $user->user_type = 'user';
        $user->is_system = false;
        $user->is_assignable = true;
        $user->must_change_password = false;
        $user->saveOrFail();

        $mapping = IamUsersMapping::query()->create([
            'id_iam_users' => $user->id,
        ]);

        $cache = app(IamCacheService::class);
        $cacheKey = $cache->userLoginCacheKey((string) $user->uid);
        Cache::put($cacheKey, ['uid' => (string) $user->uid], 300);

        try {
            DB::beginTransaction();

            $mapping->touch();

            self::assertTrue(Cache::has($cacheKey));

            DB::commit();

            self::assertFalse(Cache::has($cacheKey));
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            $mapping->delete();
            $user->forceDelete();
        }
    }
}
