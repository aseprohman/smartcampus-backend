<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamRequestContextFactory;
use Illuminate\Http\Request;
use Laravel\Passport\Token as PassportToken;

final class IamRequestContextFactoryTest extends IamUnitTestCase
{
    public function test_auth_context_matches_expected_shape(): void
    {
        $factory = new IamRequestContextFactory;
        $request = Request::create('/api/iam/auth/login', 'POST', [
            'guard' => 'api',
            'device_name' => 'Pixel',
            'remember_me' => true,
            'client_id' => 'client-1',
        ]);
        $request->server->set('REMOTE_ADDR', '127.0.0.1');
        $request->headers->set('User-Agent', 'PHPUnit');
        $request->attributes->set('iam.correlation_id', 'corr-1');

        self::assertSame([
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'guard' => 'api',
            'device_name' => 'Pixel',
            'remember_me' => true,
            'correlation_id' => 'corr-1',
            'client_id' => 'client-1',
        ], $factory->auth($request));
    }

    public function test_logout_context_includes_session_and_token_fields(): void
    {
        $factory = new IamRequestContextFactory;
        $request = Request::create('/api/iam/auth/logout', 'POST', [
            'session_token' => 'session-token',
            'refresh_token' => 'refresh-token',
            'access_token' => 'access-token',
        ]);
        $request->attributes->set('iam.correlation_id', 'corr-2');
        $request->attributes->set('iam.session', (object) ['id' => 'session-1']);

        $context = $factory->logout($request);

        self::assertSame('session-token', $context['session_token']);
        self::assertSame('session-1', $context['session_id']);
        self::assertSame('refresh-token', $context['refresh_token']);
        self::assertSame('access-token', $context['access_token']);
        self::assertSame('corr-2', $context['correlation_id']);
    }

    public function test_token_context_uses_fallback_access_token_attribute(): void
    {
        $factory = new IamRequestContextFactory;
        $request = Request::create('/api/iam/oauth/tokens/revoke', 'POST');
        $token = new PassportToken;
        $request->attributes->set('iam.access_token', $token);

        $context = $factory->token($request);

        self::assertSame($token, $context['current_access_token']);
    }

    public function test_sso_context_uses_correlation_attribute_and_excludes_sensitive_headers(): void
    {
        $factory = new IamRequestContextFactory;
        $request = Request::create('/api/iam/sso/callback', 'GET');
        $request->attributes->set('correlation_id', 'corr-3');
        $request->headers->set('Authorization', 'Bearer secret');

        $context = $factory->sso($request);

        self::assertSame('127.0.0.1', $context['ip_address']);
        self::assertSame('corr-3', $context['correlation_id']);
        self::assertArrayNotHasKey('authorization', $context);
    }
}
