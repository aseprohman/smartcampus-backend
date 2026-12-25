<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class IamAuditLoggerServiceTest extends IamUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->bootBaseContainer();
        $this->bootSqliteDatabase();
        $this->bindRequest();
    }

    public function test_log_persists_summary_event_and_redacts_sensitive_metadata(): void
    {
        $actorId = '11111111-1111-4111-8111-111111111111';
        $entityId = '22222222-2222-4222-8222-222222222222';

        DB::shouldReceive('afterCommit')->andReturnUsing(static function (callable $callback): void {
            $callback();
        });

        $event = (new IamAuditLoggerService)->log(
            action: 'iam.user.updated',
            actorId: $actorId,
            entityType: 'iam_user',
            entityId: $entityId,
            metadata: [
                'password' => 'plain',
                'nested' => [
                    'token' => 'secret-token',
                ],
            ],
        );

        self::assertSame('iam.user.updated', $event->action);
        self::assertSame('33333333-3333-4333-8333-333333333333', $event->correlation_id);
        self::assertSame('127.0.0.1', $event->ip_address);
        self::assertSame('[redacted]', $event->metadata['metadata']['password']);
        self::assertSame('[redacted]', $event->metadata['metadata']['nested']['token']);
    }

    private function bindRequest(): void
    {
        $request = Request::create('/iam/audit', 'POST', [], [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_USER_AGENT' => 'Audit Test Agent',
        ]);
        $request->headers->set('X-Request-Id', '33333333-3333-4333-8333-333333333333');

        $this->container->instance('request', $request);
    }
}
