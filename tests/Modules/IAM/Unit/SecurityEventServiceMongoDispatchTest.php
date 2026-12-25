<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamMongoLogService;
use App\Modules\IAM\Application\Services\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class SecurityEventServiceMongoDispatchTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->bindRequest();
    }

    public function test_log_writes_sanitized_mongo_detail_after_commit(): void
    {
        DB::beginTransaction();

        (new SecurityEventService(new IamMongoLogService))->log(
            eventType: 'permission',
            action: 'iam.permission.denied',
            status: 'blocked',
            actorId: '44444444-4444-4444-8444-444444444444',
            metadata: [
                'otp' => '123456',
                'details' => [
                    'secret' => 'private',
                ],
            ],
        );

        self::assertNull($this->latestMongoDocumentByKey('security_events', [
            'correlation_id' => '55555555-5555-4555-8555-555555555555',
        ]));

        DB::commit();

        $document = $this->latestMongoDocumentByKey('security_events', [
            'correlation_id' => '55555555-5555-4555-8555-555555555555',
        ]);

        self::assertNotNull($document);
        self::assertSame('iam.permission.denied', $document['action']);
        self::assertSame('[redacted]', data_get($document, 'metadata.otp'));
        self::assertSame('[redacted]', data_get($document, 'metadata.details.secret'));
    }

    private function bindRequest(): void
    {
        $request = Request::create('/iam/security', 'POST', [], [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_USER_AGENT' => 'Security Dispatch Test Agent',
        ]);
        $request->headers->set('X-Request-Id', '55555555-5555-4555-8555-555555555555');

        app()->instance('request', $request);
    }
}
