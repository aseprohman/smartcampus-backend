<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamMongoLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class IamAuditLoggerServiceMongoDispatchTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->bindRequest();
    }

    public function test_log_writes_sanitized_mongo_detail_after_commit(): void
    {
        DB::beginTransaction();

        (new IamAuditLoggerService(new IamMongoLogService))->log(
            action: 'iam.role.updated',
            actorId: '11111111-1111-4111-8111-111111111111',
            entityType: 'role',
            entityId: '22222222-2222-4222-8222-222222222222',
            before: ['name' => 'Before'],
            after: ['name' => 'After'],
            metadata: [
                'password' => 'secret',
                'nested' => [
                    'token' => 'plain-token',
                ],
            ],
        );

        self::assertNull($this->latestMongoDocumentByKey('audit_events', [
            'correlation_id' => '33333333-3333-4333-8333-333333333333',
        ]));

        DB::commit();

        $document = $this->latestMongoDocumentByKey('audit_events', [
            'correlation_id' => '33333333-3333-4333-8333-333333333333',
        ]);

        self::assertNotNull($document);
        self::assertSame('iam.role.updated', $document['action']);
        self::assertSame('[redacted]', data_get($document, 'metadata.password'));
        self::assertSame('[redacted]', data_get($document, 'metadata.nested.token'));
    }

    private function bindRequest(): void
    {
        $request = Request::create('/iam/audit', 'POST', [], [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_USER_AGENT' => 'Audit Dispatch Test Agent',
        ]);
        $request->headers->set('X-Request-Id', '33333333-3333-4333-8333-333333333333');

        app()->instance('request', $request);
    }
}
