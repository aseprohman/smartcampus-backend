<?php

namespace App\Modules\IAM\Infrastructure\OAuth;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\DTO\LoginData;
use App\Modules\IAM\Application\DTO\PassportTokenResult;
use App\Modules\IAM\Application\Services\TokenService;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Laravel\Passport\Client as PassportClient;
use Laravel\Passport\Passport;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class PassportTokenIssuer
{
    /**
     * Backend-mediated first-party login for SPA/mobile.
     * The request payload must never provide the Passport client secret.
     * Server-side config remains the only source of password grant credentials.
     */
    public function issueFirstPartyPasswordGrantToken(
        LoginData $data,
        ?OAuthClient $client = null,
        array $context = [],
        array $scopes = []
    ): PassportTokenResult {
        $this->assertConfiguredPasswordGrantClientIsUsable();

        return $this->issueToken([
            'grant_type' => 'password',
            'username' => $data->identifier,
            'password' => $data->password,
            'scope' => $this->normalizeScopes($scopes),
        ], $context);
    }

    public function issuePasswordGrantToken(
        LoginData $data,
        ?OAuthClient $client = null,
        array $context = [],
        array $scopes = []
    ): PassportTokenResult {
        return $this->issueFirstPartyPasswordGrantToken($data, $client, $context, $scopes);
    }

    public function refreshToken(string $refreshToken, array $scopes = [], array $context = []): PassportTokenResult
    {
        $this->assertConfiguredPasswordGrantClientIsUsable();

        return $this->issueToken([
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
            'scope' => $this->normalizeScopes($scopes),
        ], $context);
    }

    public function issueAuthenticatedUserToken(
        IamUsers $user,
        ?OAuthClient $client = null,
        array $context = [],
        array $scopes = [],
        string $grantType = 'sso'
    ): PassportTokenResult {
        $result = App::make(TokenService::class)->issuePair(
            user: $user,
            client: $client ?? new OAuthClient,
            context: $context,
            scopes: $scopes,
            grantType: $grantType,
        );

        return PassportTokenResult::fromArray([
            'token_type' => 'Bearer',
            'access_token' => $result['plain_access_token'],
            'refresh_token' => $result['plain_refresh_token'],
            'expires_in' => $this->expiresInFromIsoString($result['access_token_expires_at'] ?? null),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $context
     */
    private function issueToken(array $payload, array $context = []): PassportTokenResult
    {
        $request = Request::create($this->tokenPath(), 'POST', array_merge(
            [
                'client_id' => $this->passwordClientId(),
                'client_secret' => $this->passwordClientSecret(),
            ],
            $payload
        ));

        $request->headers->set('Accept', 'application/json');

        $requestId = $this->normalizeNullableString($context['correlation_id'] ?? null);
        if ($requestId !== null) {
            $request->headers->set('X-Request-Id', $requestId);
        }

        try {
            $response = App::handle($request);
        } catch (Throwable) {
            throw $this->serviceUnavailableError();
        }

        $responsePayload = $this->decodeResponsePayload($response);

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            if (is_array($responsePayload) && array_key_exists('access_token', $responsePayload)) {
                return PassportTokenResult::fromArray($responsePayload);
            }

            throw $this->serviceUnavailableError();
        }

        throw $this->mapOAuthFailure($response->getStatusCode(), $responsePayload);
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeResponsePayload(Response $response): array
    {
        $content = (string) $response->getContent();

        if ($content === '') {
            return [];
        }

        $decoded = json_decode($content, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function mapOAuthFailure(int $statusCode, array $payload): ApiException
    {
        $error = (string) ($payload['error'] ?? '');

        if ($error === 'invalid_grant' || $this->looksLikeInvalidCredentials($statusCode, $error)) {
            return new ApiException('Invalid credentials.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        if ($error === 'invalid_client') {
            return $this->serviceUnavailableError();
        }

        if ($statusCode === 429) {
            return new ApiException(
                'OAuth token issuance is temporarily unavailable.',
                429,
                ErrorCode::RATE_LIMITED->value
            );
        }

        if ($statusCode >= 500) {
            return $this->serviceUnavailableError();
        }

        return new ApiException(
            'OAuth token issuance failed.',
            500,
            ErrorCode::INTERNAL_SERVER_ERROR->value
        );
    }

    private function looksLikeInvalidCredentials(int $statusCode, string $error): bool
    {
        return $statusCode === 400 && $error === 'invalid_grant';
    }

    private function passwordClientId(): string
    {
        $clientId = $this->normalizeNullableString(config('iam.passport.password_client_id'));

        if ($clientId === null) {
            throw $this->missingPassportClientError('config_missing_id');
        }

        return $clientId;
    }

    private function passwordClientSecret(): string
    {
        $clientSecret = $this->normalizeNullableString(config('iam.passport.password_client_secret'));

        if ($clientSecret === null) {
            throw $this->missingPassportClientError('config_missing_secret');
        }

        return $clientSecret;
    }

    private function missingPassportClientError(string $reason): ApiException
    {
        $this->logPasswordGrantClientFailure($reason);

        return new ApiException(
            'OAuth token issuance is unavailable.',
            503,
            ErrorCode::SERVICE_UNAVAILABLE->value
        );
    }

    private function serviceUnavailableError(): ApiException
    {
        return new ApiException(
            'OAuth token issuance is unavailable.',
            503,
            ErrorCode::SERVICE_UNAVAILABLE->value
        );
    }

    private function assertConfiguredPasswordGrantClientIsUsable(): PassportClient
    {
        $configuredSecret = $this->normalizeNullableString(config('iam.passport.password_client_secret'));
        if ($configuredSecret === null) {
            throw $this->missingPassportClientError('config_missing_secret');
        }

        $clientId = $this->passwordClientId();
        $passportClient = Passport::client()->newQuery()->find($clientId);

        if (! $passportClient instanceof PassportClient) {
            throw $this->missingPassportClientError('client_missing');
        }

        if ((bool) $passportClient->revoked) {
            throw $this->missingPassportClientError('client_revoked');
        }

        if (! $this->supportsPasswordGrant($passportClient)) {
            throw $this->missingPassportClientError('client_wrong_grant');
        }

        $expectedProvider = $this->normalizeNullableString(config('iam.passport.user_provider'));
        $actualProvider = $this->normalizeNullableString($passportClient->provider ?? null);

        if ($expectedProvider !== null && $actualProvider !== null && $actualProvider !== $expectedProvider) {
            throw $this->missingPassportClientError('client_wrong_provider');
        }

        return $passportClient;
    }

    private function supportsPasswordGrant(PassportClient $client): bool
    {
        if (method_exists($client, 'hasGrantType') && $client->hasGrantType('password')) {
            return true;
        }

        return (bool) ($client->password_client ?? false);
    }

    private function logPasswordGrantClientFailure(string $reason): void
    {
        Log::warning('IAM password grant client is unavailable.', [
            'reason' => $reason,
            'configured_client_id' => $this->normalizeNullableString(config('iam.passport.password_client_id')),
            'provider' => $this->normalizeNullableString(config('iam.passport.user_provider')),
        ]);
    }

    private function tokenPath(): string
    {
        $path = trim((string) config('passport.path', 'oauth'), '/');

        return '/'.$path.'/token';
    }

    /**
     * @param  array<int, mixed>  $scopes
     */
    private function normalizeScopes(array $scopes): string
    {
        $normalized = [];

        foreach ($scopes as $scope) {
            $value = $this->normalizeNullableString($scope);

            if ($value === null || in_array($value, $normalized, true)) {
                continue;
            }

            $normalized[] = $value;
        }

        return implode(' ', $normalized);
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }

    private function expiresInFromIsoString(mixed $value): int
    {
        if (! is_string($value) || trim($value) === '') {
            return 0;
        }

        $timestamp = strtotime($value);

        if ($timestamp === false) {
            return 0;
        }

        return max($timestamp - now()->getTimestamp(), 0);
    }
}
