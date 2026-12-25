<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamActivityLoggerService;
use App\Modules\IAM\Application\Services\IamMongoLogService;
use Illuminate\Http\Request;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class IamActivityLoggerServiceTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'audit.masking' => [
                'password',
                'token',
                'secret',
            ],
        ]);

        $request = Request::create('/api/iam/users', 'GET', [], [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_USER_AGENT' => 'Activity Test Agent',
        ]);
        $request->attributes->set('iam.correlation_id', '66666666-6666-4666-8666-666666666666');
        app()->instance('request', $request);
    }

    public function test_log_writes_activity_document_with_sanitized_payload(): void
    {
        (new IamActivityLoggerService(new IamMongoLogService))->log(
            action: 'iam.user.viewed',
            actorId: '11111111-1111-4111-8111-111111111111',
            entityType: 'user',
            entityId: '22222222-2222-4222-8222-222222222222',
            metadata: [
                'password' => 'plain-secret',
                'nested' => [
                    'token' => 'plain-token',
                ],
                'safe' => 'ok',
            ],
            summary: 'Viewed IAM user',
            message: 'Read-only profile access',
        );

        $document = $this->latestMongoDocumentByKey('activity_logs', [
            'correlation_id' => '66666666-6666-4666-8666-666666666666',
        ]);

        self::assertNotNull($document);
        self::assertMatchesRegularExpression('/^[0-9a-fA-F-]{36}$/', $document['event_id']);
        self::assertSame('activity', $document['event_type']);
        self::assertSame('iam.user.viewed', $document['action']);
        self::assertSame('11111111-1111-4111-8111-111111111111', data_get($document, 'actor.id'));
        self::assertSame('user', data_get($document, 'actor.type'));
        self::assertSame('22222222-2222-4222-8222-222222222222', data_get($document, 'entity.id'));
        self::assertSame('127.0.0.1', data_get($document, 'source.ip_address'));
        self::assertSame('Activity Test Agent', data_get($document, 'source.user_agent'));
        self::assertSame('[redacted]', data_get($document, 'metadata.password'));
        self::assertSame('[redacted]', data_get($document, 'metadata.nested.token'));
        self::assertSame('ok', data_get($document, 'metadata.safe'));
    }

    public function test_log_generates_correlation_id_when_request_attribute_missing(): void
    {
        $request = app('request');
        $request->attributes->remove('iam.correlation_id');
        $request->attributes->remove('correlation_id');

        (new IamActivityLoggerService(new IamMongoLogService))->log(action: 'iam.permission.viewed');

        $document = $this->latestMongoDocumentByKey('activity_logs');

        self::assertNotNull($document);
        self::assertMatchesRegularExpression('/^[0-9a-fA-F-]{36}$/', $document['correlation_id']);
        self::assertSame($document['correlation_id'], $request->attributes->get('iam.correlation_id'));
        self::assertSame($document['correlation_id'], $request->attributes->get('correlation_id'));
    }
}
