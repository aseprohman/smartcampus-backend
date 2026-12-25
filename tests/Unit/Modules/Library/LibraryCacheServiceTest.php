<?php

namespace Tests\Unit\Modules\Library;

use App\Modules\Library\Application\Services\LibraryCacheService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

final class LibraryCacheServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::setDefaultDriver('array');
    }

    public function test_catalog_cache_is_reused_and_invalidated_after_successful_commit(): void
    {
        $service = app(LibraryCacheService::class);
        $id = (string) Str::uuid();
        $calls = 0;
        $resolver = static function () use (&$calls): int {
            return ++$calls;
        };

        self::assertSame(1, $service->rememberCatalog($id, $resolver));
        self::assertSame(1, $service->rememberCatalog($id, $resolver));
        $service->forgetCatalog($id);
        self::assertSame(2, $service->rememberCatalog($id, $resolver));
    }

    public function test_lookup_invalidation_advances_version_even_when_version_key_does_not_exist(): void
    {
        $service = app(LibraryCacheService::class);
        $resource = 'test-'.Str::lower(Str::random(10));
        $calls = 0;
        $resolver = static function () use (&$calls): int {
            return ++$calls;
        };

        self::assertSame(1, $service->rememberLookup($resource, ['keyword' => 'book'], $resolver));
        self::assertSame(1, $service->rememberLookup($resource, ['keyword' => 'book'], $resolver));
        $service->invalidateLookup($resource);
        self::assertSame(2, $service->rememberLookup($resource, ['keyword' => 'book'], $resolver));
    }
}
