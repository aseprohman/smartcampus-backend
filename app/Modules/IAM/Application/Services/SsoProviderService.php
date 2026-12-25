<?php

namespace App\Modules\IAM\Application\Services;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\DTO\SsoAuthorizationStartResult;
use App\Modules\IAM\Application\DTO\SsoCallbackData;
use App\Modules\IAM\Application\DTO\SsoUserInfoData;
use App\Modules\IAM\Application\DTO\StartSsoLoginData;
use App\Modules\IAM\Domain\Contracts\IdentityProviderRepositoryInterface;
use App\Modules\IAM\Domain\Contracts\OAuthClientRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Infrastructure\OAuth\PassportTokenIssuer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class SsoProviderService
{
    private const RESERVED_AUTHORIZATION_PARAMETERS = [
        'response_type',
        'client_id',
        'redirect_uri',
        'scope',
        'state',
        'nonce',
        'code_challenge',
        'code_challenge_method',
    ];

    public function __construct(
        private readonly IdentityProviderRepositoryInterface $providers,
        private readonly OAuthClientRepositoryInterface $clients,
        private readonly LinkedIdentityService $linkedIdentities,
        private readonly SessionService $sessions,
        private readonly PassportTokenIssuer $passportTokens,
        private readonly AuthenticatedTokenResponseBuilder $authResponses,
        private readonly IamAuditLoggerService $auditLogger,
        private readonly SecurityEventService $securityEvents,
        private readonly IamRedisKeyFactory $redisKeys,
    ) {}

    public function startAuthorization(string $providerCode, StartSsoLoginData $data, array $context = []): SsoAuthorizationStartResult
    {
        $provider = $this->resolveProvider($providerCode);
        $redirectUri = $this->resolveRedirectUri($provider, $data);
        $returnUrl = $this->resolveReturnUrl($provider, $data);
        $correlationId = $this->resolveCorrelationId($context);

        $state = $this->randomUrlSafeString(48);
        $nonce = $this->randomUrlSafeString(48);
        $codeVerifier = $this->randomUrlSafeString(96);
        $codeChallenge = $this->codeChallenge($codeVerifier);
        $ttlSeconds = (int) config('iam.sso.state_ttl_seconds', 600);
        $expiresAt = now()->addSeconds($ttlSeconds);

        $payload = [
            'provider_id' => (string) $provider->id,
            'provider_code' => (string) $provider->code,
            'provider_type' => (string) $provider->type,
            'nonce_hash' => hash('sha256', $nonce),
            'code_verifier_encrypted' => Crypt::encryptString($codeVerifier),
            'redirect_uri' => $redirectUri,
            'return_url' => $returnUrl,
            'client_id' => $data->clientId,
            'platform' => $data->platform,
            'device_name' => $data->deviceName,
            'correlation_id' => $correlationId,
            'request_fingerprint' => $this->requestFingerprint($context),
            'created_at' => now()->toISOString(),
            'expires_at' => $expiresAt->toISOString(),
        ];

        Cache::put($this->stateCacheKey($state), $payload, $ttlSeconds);

        $authorizationUrl = $this->buildAuthorizationUrl(
            provider: $provider,
            redirectUri: $redirectUri,
            state: $state,
            nonce: $nonce,
            codeChallenge: $codeChallenge,
        );

        $this->securityEvents->log(
            eventType: 'sso_authorization_started',
            action: 'sso_authorization_started',
            status: 'success',
            actorId: null,
            entityType: 'identity_provider',
            entityId: (string) $provider->id,
            metadata: [
                'provider_code' => $provider->code,
                'client_id' => $data->clientId,
                'platform' => $data->platform,
                'device_name' => $data->deviceName,
                'state_cache_key' => $this->stateCacheKey($state),
                'redirect_uri' => $redirectUri,
                'return_url' => $returnUrl,
                'request_fingerprint' => $payload['request_fingerprint'],
            ],
            summary: 'SSO authorization flow started'
        );

        return new SsoAuthorizationStartResult(
            providerCode: (string) $provider->code,
            authorizationUrl: $authorizationUrl,
            state: $state,
            stateExpiresIn: $ttlSeconds,
            correlationId: $correlationId,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function handleCallback(string $providerCode, SsoCallbackData $data, array $context = []): array
    {
        $provider = $this->resolveProvider($providerCode);

        if ($data->error !== null) {
            $this->securityEvents->log(
                eventType: 'sso_login_failed',
                action: 'sso_callback_error',
                status: 'failed',
                actorId: null,
                entityType: 'identity_provider',
                entityId: (string) $provider->id,
                metadata: [
                    'provider_code' => $provider->code,
                    'error' => $data->error,
                    'error_description' => $data->errorDescription,
                ],
                summary: 'SSO provider returned an error'
            );

            throw new ApiException(
                'SSO provider returned an error.',
                401,
                ErrorCode::UNAUTHENTICATED->value,
                ['provider' => [$data->errorDescription ?? $data->error]]
            );
        }

        $statePayload = $this->consumeState($provider, $data->state);
        $tokenPayload = $this->exchangeAuthorizationCode($provider, $data, $statePayload);
        $identity = $this->resolveUserInfo($provider, $tokenPayload, $statePayload);
        $user = $this->linkedIdentities->resolveUser($provider, $identity);
        $client = $this->resolveOauthClient($data->clientId ?? ($statePayload['client_id'] ?? null));

        $context = array_merge($context, [
            'guard' => $data->guard ?? 'api',
            'device_name' => $data->deviceName ?? ($statePayload['device_name'] ?? null),
            'remember_me' => $data->rememberMe,
            'correlation_id' => $context['correlation_id'] ?? ($statePayload['correlation_id'] ?? null),
            'client_id' => $data->clientId ?? ($statePayload['client_id'] ?? null),
        ]);

        $user->last_login_at = now();
        if ($identity->emailVerified && $identity->email !== null && $user->email_verified_at === null) {
            $user->email_verified_at = now();
        }
        $user->save();

        $sessionResult = $this->sessions->createSession($user, $client, $context);
        $tokenResult = $this->passportTokens->issueAuthenticatedUserToken(
            user: $user,
            client: $client,
            context: $context,
            scopes: $this->resolveScopesForClient($client),
            grantType: 'sso'
        );

        $this->auditLogger->log(
            action: 'auth.sso.login',
            actorId: (string) $user->id,
            entityType: 'identity_provider',
            entityId: (string) $provider->id,
            metadata: [
                'provider_code' => $provider->code,
                'client_id' => $context['client_id'],
                'session_id' => $sessionResult['session']->id,
                'linked_email' => $identity->email,
            ],
            summary: 'SSO login completed'
        );

        $this->securityEvents->log(
            eventType: 'sso_login_success',
            action: 'sso_login_success',
            status: 'success',
            actorId: (string) $user->id,
            entityType: 'identity_provider',
            entityId: (string) $provider->id,
            metadata: [
                'provider_code' => $provider->code,
                'client_id' => $context['client_id'],
                'session_id' => $sessionResult['session']->id,
            ],
            summary: 'SSO login succeeded'
        );

        return $this->authResponses->build(
            user: $user,
            tokenResult: $tokenResult,
            session: $sessionResult['session'],
            extra: [
                'provider' => [
                    'code' => (string) $provider->code,
                ],
                'return_url' => $data->returnUrl ?? ($statePayload['return_url'] ?? null),
            ],
        );
    }

    public function stateCacheKey(string $state): string
    {
        return $this->redisKeys->ssoStateKey($state);
    }

    /**
     * @param  array<string, mixed>  $statePayload
     * @return array<string, mixed>
     */
    private function exchangeAuthorizationCode(IamIdentityProviders $provider, SsoCallbackData $data, array $statePayload): array
    {
        $tokenUrl = $this->normalizeNullableString($provider->token_url);
        $providerClientId = $this->normalizeNullableString($provider->client_id);
        $providerClientSecret = $this->decryptProviderSecret($provider);
        $codeVerifier = Crypt::decryptString((string) $statePayload['code_verifier_encrypted']);
        $redirectUri = (string) $statePayload['redirect_uri'];

        if ($tokenUrl === null || $providerClientId === null || $providerClientSecret === null) {
            throw new ApiException('SSO provider is not fully configured.', 422, ErrorCode::VALIDATION_ERROR->value);
        }

        $response = Http::asForm()
            ->acceptJson()
            ->timeout(10)
            ->post($tokenUrl, [
                'grant_type' => 'authorization_code',
                'code' => $data->code,
                'client_id' => $providerClientId,
                'client_secret' => $providerClientSecret,
                'redirect_uri' => $redirectUri,
                'code_verifier' => $codeVerifier,
            ]);

        if (! $response->ok()) {
            $this->securityEvents->log(
                eventType: 'sso_login_failed',
                action: 'sso_token_exchange_failed',
                status: 'failed',
                actorId: null,
                entityType: 'identity_provider',
                entityId: (string) $provider->id,
                metadata: [
                    'provider_code' => $provider->code,
                    'response_status' => $response->status(),
                ],
                summary: 'SSO token exchange failed'
            );

            throw new ApiException('SSO token exchange failed.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new ApiException('SSO token exchange failed.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $tokenPayload
     * @param  array<string, mixed>  $statePayload
     */
    private function resolveUserInfo(IamIdentityProviders $provider, array $tokenPayload, array $statePayload): SsoUserInfoData
    {
        $payload = [];

        if (is_string($tokenPayload['id_token'] ?? null) && $tokenPayload['id_token'] !== '') {
            $payload = $this->decodeJwtPayload((string) $tokenPayload['id_token']);
            $this->assertIdTokenClaims($provider, $payload, $statePayload);
        }

        if (($payload['sub'] ?? null) === null) {
            $payload = array_merge($payload, $this->fetchUserInfoPayload($provider, $tokenPayload));
        }

        $userInfo = SsoUserInfoData::fromArray($payload);

        if ($userInfo->subject === '') {
            throw new ApiException('SSO user information is invalid.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        return $userInfo;
    }

    /**
     * @return array<string, mixed>
     */
    private function consumeState(IamIdentityProviders $provider, string $state): array
    {
        $payload = Cache::pull($this->stateCacheKey($state));

        if (! is_array($payload)) {
            throw new ApiException('SSO state is not valid.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        if (($payload['provider_id'] ?? null) !== (string) $provider->id || ($payload['provider_code'] ?? null) !== (string) $provider->code) {
            throw new ApiException('SSO state is not valid.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        $expiresAt = isset($payload['expires_at']) ? Carbon::parse((string) $payload['expires_at']) : null;

        if (! $expiresAt instanceof Carbon || $expiresAt->isPast()) {
            throw new ApiException('SSO state is expired.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        return $payload;
    }

    private function assertIdTokenClaims(IamIdentityProviders $provider, array $payload, array $statePayload): void
    {
        $issuer = $this->normalizeNullableString($payload['iss'] ?? null);
        $expectedIssuer = $this->normalizeNullableString($provider->issuer_url);
        $audience = $payload['aud'] ?? null;
        $nonce = $this->normalizeNullableString($payload['nonce'] ?? null);
        $expectedClientId = $this->normalizeNullableString($provider->client_id);
        $expectedNonceHash = (string) ($statePayload['nonce_hash'] ?? '');

        if ($expectedIssuer !== null && $issuer !== null && rtrim($issuer, '/') !== rtrim($expectedIssuer, '/')) {
            throw new ApiException('SSO identity token issuer is invalid.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        $audiences = is_array($audience) ? array_map('strval', $audience) : [trim((string) $audience)];

        if ($expectedClientId !== null && ! in_array($expectedClientId, $audiences, true)) {
            throw new ApiException('SSO identity token audience is invalid.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        if ($expectedNonceHash !== '' && ($nonce === null || hash('sha256', $nonce) !== $expectedNonceHash)) {
            throw new ApiException('SSO identity token nonce is invalid.', 401, ErrorCode::UNAUTHENTICATED->value);
        }
    }

    /**
     * @param  array<string, mixed>  $tokenPayload
     * @return array<string, mixed>
     */
    private function fetchUserInfoPayload(IamIdentityProviders $provider, array $tokenPayload): array
    {
        $userinfoUrl = $this->normalizeNullableString($provider->userinfo_url);
        $accessToken = $this->normalizeNullableString($tokenPayload['access_token'] ?? null);

        if ($userinfoUrl === null || $accessToken === null) {
            return [];
        }

        $response = Http::acceptJson()
            ->withToken($accessToken)
            ->timeout(10)
            ->get($userinfoUrl);

        if (! $response->ok()) {
            return [];
        }

        $payload = $response->json();

        return is_array($payload) ? $payload : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJwtPayload(string $jwt): array
    {
        $segments = explode('.', $jwt);

        if (count($segments) < 2) {
            return [];
        }

        $payload = json_decode(base64_decode(strtr($segments[1], '-_', '+/')) ?: '', true);

        return is_array($payload) ? $payload : [];
    }

    private function decryptProviderSecret(IamIdentityProviders $provider): ?string
    {
        $encrypted = $this->normalizeNullableString($provider->client_secret_encrypted);

        if ($encrypted === null) {
            return null;
        }

        return Crypt::decryptString($encrypted);
    }

    private function resolveOauthClient(?string $clientId): ?OAuthClient
    {
        $normalized = $this->normalizeNullableString($clientId);

        if ($normalized === null) {
            return null;
        }

        $client = $this->clients->findActiveByClientId($normalized);

        return $client instanceof OAuthClient ? $client : null;
    }

    /**
     * @return array<int, string>
     */
    private function resolveScopesForClient(?OAuthClient $client): array
    {
        if (! $client instanceof OAuthClient) {
            return [];
        }

        $scopes = $client->getAttribute('scopes');

        if (is_array($scopes) && $scopes !== []) {
            return array_values(array_filter(array_map('strval', $scopes), static fn (string $value): bool => $value !== ''));
        }

        return [];
    }

    private function resolveProvider(string $providerCode): IamIdentityProviders
    {
        $normalized = strtolower(trim($providerCode));

        if ($normalized === '') {
            throw new ApiException('Provider code is required.', 422, ErrorCode::VALIDATION_ERROR->value, [
                'provider_code' => ['The provider code field is required.'],
            ]);
        }

        $provider = $this->providers->findActiveByCode($normalized);

        if (! $provider instanceof IamIdentityProviders) {
            throw new ApiException('Identity provider not found.', 404, ErrorCode::NOT_FOUND->value);
        }

        return $provider;
    }

    private function resolveRedirectUri(IamIdentityProviders $provider, StartSsoLoginData $data): string
    {
        $redirectUri = $data->redirectUri
            ?? $this->normalizeNullableString(data_get($provider->metadata, 'callback_url'))
            ?? url('/api/iam/sso/callback?provider_code='.$provider->code);

        $this->assertRedirectUriAllowed($provider, $redirectUri, 'redirect_uri');

        return $redirectUri;
    }

    private function resolveReturnUrl(IamIdentityProviders $provider, StartSsoLoginData $data): ?string
    {
        $returnUrl = $data->returnUrl;

        if ($returnUrl === null) {
            return null;
        }

        $this->assertRedirectUriAllowed($provider, $returnUrl, 'return_url');

        return $returnUrl;
    }

    private function assertRedirectUriAllowed(IamIdentityProviders $provider, string $value, string $field): void
    {
        $allowed = array_values(array_filter(array_map(
            fn (mixed $candidate): string => trim((string) $candidate),
            (array) data_get($provider->metadata, $field === 'return_url' ? 'allowed_return_urls' : 'allowed_redirect_uris', [])
        ), static fn (string $candidate): bool => $candidate !== ''));

        if ($allowed === []) {
            return;
        }

        foreach ($allowed as $candidate) {
            if ($candidate === $value) {
                return;
            }
        }

        throw new ApiException(
            "The {$field} is not allowed for this identity provider.",
            422,
            ErrorCode::VALIDATION_ERROR->value,
            [$field => ["The {$field} is not allowed for this identity provider."]]
        );
    }

    private function buildAuthorizationUrl(
        IamIdentityProviders $provider,
        string $redirectUri,
        string $state,
        string $nonce,
        string $codeChallenge,
    ): string {
        $authorizationEndpoint = $this->normalizeNullableString($provider->authorization_url);
        $providerClientId = $this->normalizeNullableString($provider->client_id);

        if ($authorizationEndpoint === null) {
            throw new ApiException(
                'Identity provider authorization URL is not configured.',
                422,
                ErrorCode::VALIDATION_ERROR->value,
                ['provider_code' => ['Identity provider authorization URL is not configured.']]
            );
        }

        if ($providerClientId === null) {
            throw new ApiException(
                'Identity provider client ID is not configured.',
                422,
                ErrorCode::VALIDATION_ERROR->value,
                ['provider_code' => ['Identity provider client ID is not configured.']]
            );
        }

        $parameters = array_merge([
            'response_type' => 'code',
            'client_id' => $providerClientId,
            'redirect_uri' => $redirectUri,
            'scope' => implode(' ', $this->resolveScopes($provider)),
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ], $this->resolveProviderSpecificAuthorizationParameters($provider));

        return $authorizationEndpoint.(str_contains($authorizationEndpoint, '?') ? '&' : '?').http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @return array<int, string>
     */
    private function resolveScopes(IamIdentityProviders $provider): array
    {
        $scopes = is_array($provider->scopes) ? $provider->scopes : [];
        $normalized = array_values(array_filter(array_map(
            fn (mixed $scope): string => trim((string) $scope),
            $scopes
        ), static fn (string $scope): bool => $scope !== ''));

        return $normalized !== [] ? array_values(array_unique($normalized)) : ['openid', 'email', 'profile'];
    }

    /**
     * @return array<string, scalar>
     */
    private function resolveProviderSpecificAuthorizationParameters(IamIdentityProviders $provider): array
    {
        $parameters = [];

        foreach ((array) data_get($provider->metadata, 'authorization_params', []) as $key => $value) {
            $normalizedKey = strtolower(trim((string) $key));

            if ($normalizedKey === '' || in_array($normalizedKey, self::RESERVED_AUTHORIZATION_PARAMETERS, true)) {
                continue;
            }

            if (is_scalar($value) || $value === null) {
                $normalizedValue = $this->normalizeNullableString($value);

                if ($normalizedValue !== null) {
                    $parameters[$normalizedKey] = $normalizedValue;
                }
            }
        }

        return $parameters;
    }

    private function randomUrlSafeString(int $length): string
    {
        return substr(rtrim(strtr(base64_encode(random_bytes($length)), '+/', '-_'), '='), 0, $length);
    }

    private function codeChallenge(string $codeVerifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
    }

    private function requestFingerprint(array $context): string
    {
        $input = implode('|', [
            (string) ($context['ip_address'] ?? ''),
            (string) ($context['user_agent'] ?? ''),
        ]);

        return hash('sha256', $input);
    }

    private function resolveCorrelationId(array $context): string
    {
        $correlationId = $this->normalizeNullableString($context['correlation_id'] ?? null);

        return $correlationId ?? (string) Str::uuid();
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
