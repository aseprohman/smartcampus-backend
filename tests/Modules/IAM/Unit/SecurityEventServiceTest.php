<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class SecurityEventServiceTest extends IamUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->bootBaseContainer();
        $this->bootSqliteDatabase();
        $this->bindRequest();
    }

    public function test_log_persists_security_event_and_redacts_sensitive_metadata(): void
    {
        $actorId = '44444444-4444-4444-8444-444444444444';

        DB::shouldReceive('afterCommit')->andReturnUsing(static function (callable $callback): void {
            $callback();
        });

        $event = (new SecurityEventService)->log(
            eventType: 'login',
            action: 'iam.auth.login',
            status: 'failed',
            actorId: $actorId,
            metadata: [
                'refresh_token' => 'plain-refresh',
                'details' => [
                    'otp' => '123456',
                ],
            ],
        );

        self::assertSame('login', $event->event_type);
        self::assertSame('failed', $event->status);
        self::assertSame('55555555-5555-4555-8555-555555555555', $event->correlation_id);
        self::assertSame('127.0.0.1', $event->ip_address);
        self::assertSame('[redacted]', $event->metadata['refresh_token']);
        self::assertSame('[redacted]', $event->metadata['details']['otp']);
    }

    private function bindRequest(): void
    {
        $request = Request::create('/iam/security', 'POST', [], [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_USER_AGENT' => 'Security Test Agent',
        ]);
        $request->headers->set('X-Request-Id', '55555555-5555-4555-8555-555555555555');

        $this->container->instance('request', $request);
    }
}
