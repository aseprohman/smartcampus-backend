<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamMongoLogService;

final class IamMongoLogServiceTest extends IamUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->bootBaseContainer([
            'audit' => [
                'detail_connection' => 'mongodb',
            ],
        ]);
        $this->bootLiveDatabase();
        $this->arrayCacheMock();
    }

    public function test_upsert_document_redacts_sensitive_fields_before_writing_to_mongo(): void
    {
        $service = new IamMongoLogService;
        $service->upsertDocument($this->mongoCollectionName('job_events'), [
            'event_id' => 'evt-1',
            'correlation_id' => 'corr-1',
            'metadata' => [
                'password' => 'secret',
                'nested' => [
                    'token' => 'plain-token',
                ],
                'count' => 0,
            ],
        ]);

        $document = $this->mongoCollectionByKey('job_events')->findOne(['event_id' => 'evt-1']);
        $payload = json_decode(json_encode($document, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('evt-1', $payload['event_id']);
        self::assertSame('corr-1', $payload['correlation_id']);
        self::assertSame('[redacted]', $payload['metadata']['password']);
        self::assertSame('[redacted]', $payload['metadata']['nested']['token']);
        self::assertSame(0, $payload['metadata']['count']);
    }

    public function test_upsert_document_tolerates_existing_index_with_different_name(): void
    {
        $collection = $this->mongoCollectionByKey('security_events');
        $collection->createIndex(['correlation_id' => 1], ['name' => 'correlation_id_1']);

        $service = new IamMongoLogService;
        $service->writeSecurityEventDetail([
            'event_id' => 'evt-security-1',
            'correlation_id' => 'corr-security-1',
            'event_type' => 'login',
            'action' => 'success',
            'status' => 'success',
            'metadata' => [
                'guard' => 'web',
            ],
        ]);

        $document = $collection->findOne(['event_id' => 'evt-security-1']);
        $payload = json_decode(json_encode($document, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('evt-security-1', $payload['event_id']);
        self::assertSame('corr-security-1', $payload['correlation_id']);
        self::assertSame('login', $payload['event_type']);
        self::assertSame('success', $payload['action']);
    }
}
