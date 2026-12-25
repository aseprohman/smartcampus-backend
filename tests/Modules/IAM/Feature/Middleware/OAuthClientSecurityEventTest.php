<?php

namespace Tests\Modules\IAM\Feature\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class OAuthClientSecurityEventTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['audit.defer_until_commit' => false]);

        Route::middleware(['api', 'force.json', 'iam.correlation', 'request.id', 'security.headers', 'iam.oauth-client'])
            ->post('/_test/iam/oauth-client-required', function (Request $request) {
                return response()->json([
                    'client_id' => $request->attributes->get('oauth_client_id'),
                ]);
            })
            ->name('test.iam.oauth-client-required');
    }

    public function test_missing_oauth_client_is_logged_without_changing_validation_response(): void
    {
        $response = $this->postJson('/_test/iam/oauth-client-required', [], [
            'X-Request-Id' => '93000000-0000-4000-8000-000000000001',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.client_id.0', 'The client id field is required.');

        $event = $this->latestMongoDocumentByKey('security_events', [
            'correlation_id' => '93000000-0000-4000-8000-000000000001',
        ]);

        self::assertNotNull($event);
        self::assertSame('oauth_client', $event['event_type']);
        self::assertSame('iam.oauth_client.missing', $event['action']);
        self::assertSame('failed', $event['status']);
        self::assertSame('93000000-0000-4000-8000-000000000001', $event['correlation_id']);
    }

    public function test_invalid_oauth_client_is_logged_without_changing_auth_response(): void
    {
        $response = $this->postJson('/_test/iam/oauth-client-required', [
            'client_id' => 'public-client-demo',
        ], [
            'X-Request-Id' => '93000000-0000-4000-8000-000000000002',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Invalid OAuth client.');

        $event = $this->latestMongoDocumentByKey('security_events', [
            'correlation_id' => '93000000-0000-4000-8000-000000000002',
        ]);

        self::assertNotNull($event);
        self::assertSame('oauth_client', $event['event_type']);
        self::assertSame('iam.oauth_client.invalid', $event['action']);
        self::assertSame('failed', $event['status']);
        self::assertSame('93000000-0000-4000-8000-000000000002', $event['correlation_id']);
        self::assertSame('public-client-demo', data_get($event, 'metadata.client_id'));
    }
}
