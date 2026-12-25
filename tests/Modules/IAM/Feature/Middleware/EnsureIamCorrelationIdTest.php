<?php

namespace Tests\Modules\IAM\Feature\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class EnsureIamCorrelationIdTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'iam.correlation', 'request.id'])->get('/_test/iam-correlation', function (Request $request) {
            return response()->json([
                'correlation_id' => $request->attributes->get('correlation_id'),
                'iam_correlation_id' => $request->attributes->get('iam.correlation_id'),
            ]);
        });
    }

    public function test_request_without_header_returns_generated_request_id(): void
    {
        $response = $this->getJson('/_test/iam-correlation');

        $response->assertOk();

        $requestId = $response->headers->get('X-Request-Id');

        self::assertIsString($requestId);
        self::assertMatchesRegularExpression('/^[0-9a-fA-F-]{36}$/', $requestId);
        self::assertSame($requestId, $response->headers->get('X-Correlation-Id'));
        self::assertSame($requestId, $response->json('correlation_id'));
        self::assertSame($requestId, $response->json('iam_correlation_id'));
    }

    public function test_request_with_valid_header_preserves_it(): void
    {
        $header = '11111111-1111-4111-8111-111111111111';

        $response = $this->withHeaders([
            'X-Request-Id' => $header,
        ])->getJson('/_test/iam-correlation');

        $response->assertOk();
        $response->assertHeader('X-Request-Id', $header);
        $response->assertHeader('X-Correlation-Id', $header);
        self::assertSame($header, $response->json('correlation_id'));
        self::assertSame($header, $response->json('iam_correlation_id'));
    }

    public function test_too_long_header_is_replaced_with_generated_uuid(): void
    {
        $response = $this->withHeaders([
            'X-Request-Id' => str_repeat('a', 80),
        ])->getJson('/_test/iam-correlation');

        $response->assertOk();

        $requestId = $response->headers->get('X-Request-Id');

        self::assertIsString($requestId);
        self::assertMatchesRegularExpression('/^[0-9a-fA-F-]{36}$/', $requestId);
        self::assertNotSame(str_repeat('a', 80), $requestId);
        self::assertSame($requestId, $response->headers->get('X-Correlation-Id'));
    }
}
