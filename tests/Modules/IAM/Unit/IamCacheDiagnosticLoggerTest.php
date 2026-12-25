<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamCacheDiagnosticLogger;
use App\Modules\IAM\Application\Services\IamMongoLogService;

final class IamCacheDiagnosticLoggerTest extends IamUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->bootBaseContainer([
            'app' => [
                'env' => 'testing',
            ],
            'audit' => [
                'collections' => [
                    'diagnostic_events' => $this->mongoCollectionPrefix.'diagnostic_events',
                ],
            ],
            'iam' => [
                'cache_observability' => [
                    'enabled' => true,
                    'sample_rate' => 1,
                ],
            ],
        ]);
        $this->mockMongoDbConnection();
    }

    public function test_disabled_observability_does_not_write_diagnostic_events(): void
    {
        config([
            'iam.cache_observability.enabled' => false,
        ]);

        $logger = new IamCacheDiagnosticLogger(new IamMongoLogService);
        $collection = $this->mongoCollection((string) config('audit.collections.diagnostic_events'));
        $collection->deleteMany([]);

        $logger->recordHit('permission', ['cache_key' => 'test-iam-perm-eff-secret']);

        self::assertNull($collection->findOne([]));
    }

    public function test_enabled_observability_writes_sanitized_diagnostic_event(): void
    {
        $logger = new IamCacheDiagnosticLogger(new IamMongoLogService);
        $collection = $this->mongoCollection((string) config('audit.collections.diagnostic_events'));
        $collection->deleteMany([]);

        $logger->recordInvalidationCompleted([
            ['type' => 'user', 'identifier' => 'user-1'],
        ], 'manual', 'corr-1');

        $document = $collection->findOne(['action' => 'iam.cache.permission_cache.invalidation_completed']);

        self::assertNotNull($document);
        self::assertSame('diagnostic', $document['event_type']);
        self::assertSame('corr-1', $document['correlation_id']);
        self::assertSame('manual', $document['metadata']['reason']);
    }

    public function test_raw_cache_key_is_stored_only_as_fingerprint(): void
    {
        $logger = new IamCacheDiagnosticLogger(new IamMongoLogService);
        $collection = $this->mongoCollection((string) config('audit.collections.diagnostic_events'));
        $collection->deleteMany([]);

        $logger->recordMiss('permission', [
            'cache_key' => 'test-iam-perm-eff-user@example.test',
            'password' => 'Secret123!',
        ]);

        $document = $collection->findOne(['action' => 'iam.cache.permission.miss']);

        self::assertNotNull($document);
        self::assertArrayHasKey('cache_key_fingerprint', (array) $document['metadata']);
        self::assertArrayNotHasKey('cache_key', (array) $document['metadata']);
        self::assertArrayNotHasKey('password', (array) $document['metadata']);
    }
}
