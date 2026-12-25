<?php

namespace Tests\Modules\IAM\Unit;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\DTO\LoginData;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Infrastructure\OAuth\PassportTokenIssuer;
use Illuminate\Contracts\Logging\Log as LogContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Passport\Client as PassportClient;
use Laravel\Passport\Passport;
use Mockery;

final class PassportTokenIssuerTest extends IamUnitTestCase
{
    private const PASSWORD_CLIENT_ID = '11111111-1111-4111-8111-111111111111';

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootBaseContainer([
            'iam' => [
                'passport' => [
                    'password_client_id' => self::PASSWORD_CLIENT_ID,
                    'password_client_secret' => 'passport-password-client-secret',
                    'user_provider' => 'passport_users',
                ],
            ],
            'passport' => [
                'path' => 'api/iam/oauth',
            ],
        ]);
        $this->bootLiveDatabase();
        $this->container->instance('app', $this->container);
        $this->createPassportPasswordGrantClient();
    }

    public function test_issue_password_grant_token_sends_internal_request_and_returns_result(): void
    {
        $data = new LoginData(
            identifier: 'admin@example.test',
            password: 'Secret123!',
        );

        $client = $this->makeClient();

        App::shouldReceive('handle')
            ->once()
            ->with(Mockery::on(function (Request $request): bool {
                self::assertSame('/api/iam/oauth/token', $request->getPathInfo());
                self::assertSame('POST', $request->getMethod());
                self::assertSame('application/json', $request->headers->get('Accept'));
                self::assertSame('corr-123', $request->headers->get('X-Request-Id'));
                self::assertSame('password', $request->request->get('grant_type'));
                self::assertSame(self::PASSWORD_CLIENT_ID, $request->request->get('client_id'));
                self::assertSame('passport-password-client-secret', $request->request->get('client_secret'));
                self::assertSame('admin@example.test', $request->request->get('username'));
                self::assertSame('Secret123!', $request->request->get('password'));
                self::assertSame('openid profile', $request->request->get('scope'));

                return true;
            }))
            ->andReturn(new JsonResponse([
                'token_type' => 'Bearer',
                'access_token' => 'access-token-value',
                'refresh_token' => 'refresh-token-value',
                'expires_in' => 3600,
            ], 200));

        $result = (new PassportTokenIssuer)->issuePasswordGrantToken(
            $data,
            $client,
            ['correlation_id' => 'corr-123'],
            ['openid', 'profile', 'openid']
        );

        self::assertSame('Bearer', $result->tokenType);
        self::assertSame('access-token-value', $result->accessToken);
        self::assertSame('refresh-token-value', $result->refreshToken);
        self::assertSame(3600, $result->expiresIn);
    }

    public function test_refresh_token_sends_internal_request_and_returns_result(): void
    {
        App::shouldReceive('handle')
            ->once()
            ->with(Mockery::on(function (Request $request): bool {
                self::assertSame('/api/iam/oauth/token', $request->getPathInfo());
                self::assertSame('refresh_token', $request->request->get('grant_type'));
                self::assertSame(self::PASSWORD_CLIENT_ID, $request->request->get('client_id'));
                self::assertSame('passport-password-client-secret', $request->request->get('client_secret'));
                self::assertSame('refresh-token-value', $request->request->get('refresh_token'));
                self::assertSame('offline_access', $request->request->get('scope'));

                return true;
            }))
            ->andReturn(new JsonResponse([
                'token_type' => 'Bearer',
                'access_token' => 'new-access-token',
                'refresh_token' => 'new-refresh-token',
                'expires_in' => 1800,
            ], 200));

        $result = (new PassportTokenIssuer)->refreshToken('refresh-token-value', ['offline_access']);

        self::assertSame('Bearer', $result->tokenType);
        self::assertSame('new-access-token', $result->accessToken);
        self::assertSame('new-refresh-token', $result->refreshToken);
        self::assertSame(1800, $result->expiresIn);
    }

    public function test_invalid_grant_maps_to_safe_invalid_credentials_error(): void
    {
        App::shouldReceive('handle')
            ->once()
            ->andReturn(new JsonResponse([
                'error' => 'invalid_grant',
                'error_description' => 'The provided authorization grant is invalid.',
            ], 400));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Invalid credentials.');

        try {
            (new PassportTokenIssuer)->refreshToken('bad-refresh-token');
        } catch (ApiException $exception) {
            self::assertSame(401, $exception->statusCode());
            self::assertSame(ErrorCode::UNAUTHENTICATED->value, $exception->errorCode());

            throw $exception;
        }
    }

    public function test_missing_passport_client_configuration_throws_safe_api_error(): void
    {
        $this->container['config']->set('iam.passport.password_client_id', null);
        $this->container['config']->set('iam.passport.password_client_secret', null);
        $logger = $this->spyLogger();

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('OAuth token issuance is unavailable.');

        try {
            (new PassportTokenIssuer)->refreshToken('refresh-token-value');
        } catch (ApiException $exception) {
            self::assertSame(503, $exception->statusCode());
            self::assertSame(ErrorCode::SERVICE_UNAVAILABLE->value, $exception->errorCode());
            $logger->shouldHaveReceived('warning')
                ->once()
                ->withArgs(function (string $message, array $context): bool {
                    self::assertSame('IAM password grant client is unavailable.', $message);
                    self::assertSame('config_missing_secret', $context['reason']);

                    return true;
                });

            throw $exception;
        }
    }

    public function test_missing_runtime_client_throws_generic_error_and_logs_reason(): void
    {
        $logger = $this->spyLogger();
        DB::table('oauth_clients')->where('id', self::PASSWORD_CLIENT_ID)->delete();

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('OAuth token issuance is unavailable.');

        try {
            (new PassportTokenIssuer)->refreshToken('refresh-token-value');
        } catch (ApiException $exception) {
            self::assertSame(503, $exception->statusCode());
            self::assertSame(ErrorCode::SERVICE_UNAVAILABLE->value, $exception->errorCode());
            $logger->shouldHaveReceived('warning')
                ->once()
                ->withArgs(function (string $message, array $context): bool {
                    self::assertSame('IAM password grant client is unavailable.', $message);
                    self::assertSame('client_missing', $context['reason']);

                    return true;
                });

            throw $exception;
        }
    }

    public function test_revoked_runtime_client_throws_generic_error_and_logs_reason(): void
    {
        $logger = $this->spyLogger();
        DB::table('oauth_clients')->where('id', self::PASSWORD_CLIENT_ID)->update([
            'revoked' => true,
            'updated_at' => now(),
        ]);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('OAuth token issuance is unavailable.');

        try {
            (new PassportTokenIssuer)->refreshToken('refresh-token-value');
        } catch (ApiException $exception) {
            self::assertSame(503, $exception->statusCode());
            self::assertSame(ErrorCode::SERVICE_UNAVAILABLE->value, $exception->errorCode());
            $logger->shouldHaveReceived('warning')
                ->once()
                ->withArgs(function (string $message, array $context): bool {
                    self::assertSame('client_revoked', $context['reason']);

                    return true;
                });

            throw $exception;
        }
    }

    public function test_client_without_password_grant_throws_generic_error_and_logs_reason(): void
    {
        $logger = $this->spyLogger();
        DB::table('oauth_clients')->where('id', self::PASSWORD_CLIENT_ID)->update([
            'grant_types' => json_encode(['authorization_code']),
            'updated_at' => now(),
        ]);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('OAuth token issuance is unavailable.');

        try {
            (new PassportTokenIssuer)->refreshToken('refresh-token-value');
        } catch (ApiException $exception) {
            self::assertSame(503, $exception->statusCode());
            self::assertSame(ErrorCode::SERVICE_UNAVAILABLE->value, $exception->errorCode());
            $logger->shouldHaveReceived('warning')
                ->once()
                ->withArgs(function (string $message, array $context): bool {
                    self::assertSame('client_wrong_grant', $context['reason']);

                    return true;
                });

            throw $exception;
        }
    }

    private function makeClient(): OAuthClient
    {
        $client = new OAuthClient;
        $client->client_id = 'client-123';
        $client->name = 'Test Client';
        $client->type = 'public';
        $client->status = 'active';

        return $client;
    }

    private function createPassportPasswordGrantClient(): PassportClient
    {
        DB::table('oauth_clients')->insert([
            'id' => self::PASSWORD_CLIENT_ID,
            'owner_type' => null,
            'owner_id' => null,
            'name' => 'IAM Test Password Client',
            'secret' => 'hashed-or-plain-secret',
            'provider' => 'passport_users',
            'redirect_uris' => json_encode([]),
            'grant_types' => json_encode(['password', 'refresh_token']),
            'revoked' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        /** @var PassportClient $client */
        $client = Passport::client()->newQuery()->findOrFail(self::PASSWORD_CLIENT_ID);

        return $client;
    }

    private function spyLogger(): object
    {
        $logger = Mockery::mock(LogContract::class);
        $logger->shouldIgnoreMissing();

        $this->container->instance('log', $logger);
        Log::swap($logger);

        return $logger;
    }
}
