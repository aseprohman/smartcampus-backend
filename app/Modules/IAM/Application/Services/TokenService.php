<?php

namespace App\Modules\IAM\Application\Services;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Application\Exceptions\BusinessRuleException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Domain\Contracts\OAuthClientRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use DateTimeImmutable;
use Defuse\Crypto\Crypto;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Laravel\Passport\Bridge\AccessToken as PassportAccessTokenEntity;
use Laravel\Passport\Bridge\AccessTokenRepository as PassportAccessTokenRepository;
use Laravel\Passport\Bridge\Client as PassportBridgeClient;
use Laravel\Passport\Bridge\RefreshToken as PassportRefreshTokenEntity;
use Laravel\Passport\Bridge\RefreshTokenRepository as PassportRefreshTokenRepository;
use Laravel\Passport\Bridge\Scope as PassportBridgeScope;
use Laravel\Passport\Client as PassportClient;
use Laravel\Passport\ClientRepository as PassportClientRepository;
use Laravel\Passport\Passport;
use Laravel\Passport\RefreshToken as PassportRefreshToken;
use Laravel\Passport\Token as PassportToken;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser as JwtParser;
use League\OAuth2\Server\CryptKey;
use Throwable;

final class TokenService
{
    // Legacy IAM token service. Passport is the runtime OAuth token source of truth.

    public function __construct(
        private readonly TransactionManagerInterface $transactions,
        private readonly OAuthClientRepositoryInterface $clients,
        private readonly PassportClientRepository $passportClients,
        private readonly PassportAccessTokenRepository $passportAccessTokens,
        private readonly PassportRefreshTokenRepository $passportRefreshTokens,
        private readonly Encrypter $encrypter,
    ) {}

    /**
     * @deprecated Runtime OAuth token issuance must use PassportTokenIssuer.
     * This method is retained temporarily for legacy compatibility only.
     * Do not call from login, refresh, logout, or primary revoke flows.
     *
     * @return array{
     *     family_id:string,
     *     access_token_id:string,
     *     refresh_token_id:string,
     *     plain_access_token:string,
     *     plain_refresh_token:string,
     *     access_token_expires_at:?string,
     *     refresh_token_expires_at:?string,
     *     access_token_model:PassportToken,
     *     refresh_token_model:PassportRefreshToken
     * }
     */
    public function issuePair(
        IamUsers $user,
        OAuthClient $client,
        array $context = [],
        array $scopes = [],
        string $grantType = 'password'
    ): array {
        $context = $this->resolveContext($context);
        $passportClient = $this->resolvePassportPasswordGrantClient();

        return $this->transactions->run(function () use ($user, $passportClient, $context, $scopes, $grantType): array {
            return $this->issuePairForPassportClient(
                $user,
                $passportClient,
                $this->normalizeScopes($scopes),
                $context,
                $grantType
            );
        });
    }

    /**
     * @deprecated Runtime OAuth token issuance must use PassportTokenIssuer.
     * This method is retained temporarily for legacy compatibility only.
     * Do not call from login, refresh, logout, or primary revoke flows.
     *
     * @return array{
     *     family_id:string,
     *     access_token_id:string,
     *     refresh_token_id:string,
     *     plain_access_token:string,
     *     plain_refresh_token:string,
     *     access_token_expires_at:?string,
     *     refresh_token_expires_at:?string,
     *     access_token_model:PassportToken,
     *     refresh_token_model:PassportRefreshToken
     * }
     */
    public function refresh(string $plainRefreshToken, array $context = []): array
    {
        $context = $this->resolveContext($context);
        $payload = $this->decryptRefreshTokenPayload($plainRefreshToken);

        return $this->transactions->run(function () use ($payload, $context): array {
            $refreshToken = Passport::refreshToken()->newQuery()->find($payload['refresh_token_id']);

            if (! $refreshToken instanceof PassportRefreshToken) {
                throw new ApiException('Refresh token not found.', 401, ErrorCode::UNAUTHENTICATED->value);
            }

            $accessToken = Passport::token()->newQuery()->find($payload['access_token_id']);

            if (! $accessToken instanceof PassportToken) {
                $refreshToken->forceFill(['revoked' => true])->save();

                throw new ApiException('Refresh token is no longer valid.', 401, ErrorCode::UNAUTHENTICATED->value);
            }

            if ((string) $payload['client_id'] !== (string) $accessToken->client_id) {
                $refreshToken->forceFill(['revoked' => true])->save();
                $accessToken->forceFill(['revoked' => true])->save();

                throw new ApiException('Refresh token is no longer valid.', 401, ErrorCode::UNAUTHENTICATED->value);
            }

            if ($context['client_id'] !== null) {
                $client = $this->clients->findActiveByClientId($context['client_id']);

                if (! $client instanceof OAuthClient) {
                    throw new BusinessRuleException('Refresh token client mismatch.', [], ErrorCode::CONFLICT->value);
                }
            }

            if ($refreshToken->revoked || $accessToken->revoked || $this->isRefreshPayloadExpired($payload) || $this->isTokenExpired($refreshToken->expires_at) || $this->isTokenExpired($accessToken->expires_at)) {
                $refreshToken->forceFill(['revoked' => true])->save();
                $accessToken->forceFill(['revoked' => true])->save();

                throw new ApiException('Refresh token is no longer valid.', 401, ErrorCode::UNAUTHENTICATED->value);
            }

            $user = IamUsers::query()
                ->wherePassportIdentifier((string) $accessToken->user_id)
                ->first();

            if (! $user instanceof IamUsers) {
                $refreshToken->forceFill(['revoked' => true])->save();
                $accessToken->forceFill(['revoked' => true])->save();

                throw new ApiException('Refresh token is no longer valid.', 401, ErrorCode::UNAUTHENTICATED->value);
            }

            $passportClient = Passport::client()->newQuery()->find($accessToken->client_id);

            if (! $passportClient instanceof PassportClient || $passportClient->revoked) {
                $refreshToken->forceFill(['revoked' => true])->save();
                $accessToken->forceFill(['revoked' => true])->save();

                throw new ApiException('Refresh token is no longer valid.', 401, ErrorCode::UNAUTHENTICATED->value);
            }

            $refreshToken->forceFill(['revoked' => true])->save();
            $accessToken->forceFill(['revoked' => true])->save();

            return $this->issuePairForPassportClient(
                $user,
                $passportClient,
                $this->normalizeScopes((array) ($payload['scopes'] ?? [])),
                $context,
                'refresh_token'
            );
        });
    }

    /**
     * @deprecated Runtime OAuth token issuance must use PassportTokenIssuer.
     * This method is retained temporarily for legacy compatibility only.
     * Do not call from login, refresh, logout, or primary revoke flows.
     *
     * @return array{type:string, access_token:?PassportToken, refresh_token:?PassportRefreshToken, family:?array<string, string>}
     */
    public function revokeByPlainToken(string $plainToken, array $context = []): array
    {
        $context = $this->resolveContext($context);

        return $this->transactions->run(function () use ($plainToken): array {
            $accessTokenId = $this->extractAccessTokenId($plainToken);

            if ($accessTokenId !== null) {
                $accessToken = Passport::token()->newQuery()->find($accessTokenId);

                if ($accessToken instanceof PassportToken) {
                    $accessToken->forceFill(['revoked' => true])->save();

                    $refreshToken = $accessToken->refreshToken;
                    if ($refreshToken instanceof PassportRefreshToken) {
                        $refreshToken->forceFill(['revoked' => true])->save();
                    }

                    return [
                        'type' => 'access',
                        'access_token' => $accessToken,
                        'refresh_token' => $refreshToken instanceof PassportRefreshToken ? $refreshToken : null,
                        'family' => $refreshToken instanceof PassportRefreshToken ? [
                            'id' => (string) $refreshToken->getKey(),
                        ] : null,
                    ];
                }
            }

            $payload = $this->decryptRefreshTokenPayload($plainToken);
            $refreshToken = Passport::refreshToken()->newQuery()->find($payload['refresh_token_id']);

            if ($refreshToken instanceof PassportRefreshToken) {
                $refreshToken->forceFill(['revoked' => true])->save();

                $accessToken = Passport::token()->newQuery()->find($refreshToken->access_token_id);
                if ($accessToken instanceof PassportToken) {
                    $accessToken->forceFill(['revoked' => true])->save();
                }

                return [
                    'type' => 'refresh',
                    'access_token' => $accessToken instanceof PassportToken ? $accessToken : null,
                    'refresh_token' => $refreshToken,
                    'family' => [
                        'id' => (string) $refreshToken->getKey(),
                    ],
                ];
            }

            throw new ApiException('Token not found.', 404, ErrorCode::NOT_FOUND->value);
        });
    }

    /**
     * @return array{
     *     family_id:string,
     *     access_token_id:string,
     *     refresh_token_id:string,
     *     plain_access_token:string,
     *     plain_refresh_token:string,
     *     access_token_expires_at:?string,
     *     refresh_token_expires_at:?string,
     *     access_token_model:PassportToken,
     *     refresh_token_model:PassportRefreshToken
     * }
     */
    private function issuePairForPassportClient(
        IamUsers $user,
        PassportClient $passportClient,
        array $scopes,
        array $context,
        string $grantType
    ): array {
        $accessTokenId = (string) Str::uuid();
        $refreshTokenId = (string) Str::uuid();
        $accessExpiresAt = now()->addMinutes($this->resolveAccessTokenLifetime($context['remember_me']));
        $refreshExpiresAt = now()->addDays($this->resolveRefreshTokenLifetime($context['remember_me']));
        $scopeEntities = array_map(
            static fn (string $scope): PassportBridgeScope => new PassportBridgeScope($scope),
            $scopes
        );

        $bridgeClient = new PassportBridgeClient(
            (string) $passportClient->getKey(),
            (string) $passportClient->name,
            (array) ($passportClient->redirect_uris ?? []),
            $passportClient->confidential(),
            $passportClient->provider,
            (array) ($passportClient->grant_types ?? [])
        );

        $accessToken = new PassportAccessTokenEntity($user->getPassportIdentifier(), $scopeEntities, $bridgeClient);
        $accessToken->setIdentifier($accessTokenId);
        $accessToken->setExpiryDateTime(DateTimeImmutable::createFromInterface($accessExpiresAt));
        $accessToken->setPrivateKey($this->makeCryptKey('private'));

        $refreshToken = new PassportRefreshTokenEntity;
        $refreshToken->setIdentifier($refreshTokenId);
        $refreshToken->setAccessToken($accessToken);
        $refreshToken->setExpiryDateTime(DateTimeImmutable::createFromInterface($refreshExpiresAt));

        $this->passportAccessTokens->persistNewAccessToken($accessToken);
        $this->passportRefreshTokens->persistNewRefreshToken($refreshToken);

        $accessTokenModel = Passport::token()->newQuery()->findOrFail($accessTokenId);
        $refreshTokenModel = Passport::refreshToken()->newQuery()->findOrFail($refreshTokenId);

        return [
            'family_id' => $refreshTokenId,
            'access_token_id' => $accessTokenId,
            'refresh_token_id' => $refreshTokenId,
            'plain_access_token' => $accessToken->toString(),
            'plain_refresh_token' => $this->encryptRefreshTokenPayload([
                'client_id' => (string) $passportClient->getKey(),
                'refresh_token_id' => $refreshTokenId,
                'access_token_id' => $accessTokenId,
                'scopes' => $scopes,
                'user_id' => $user->getPassportIdentifier(),
                'grant_type' => $grantType,
                'guard' => $context['guard'],
                'expire_time' => $refreshExpiresAt->getTimestamp(),
            ]),
            'access_token_expires_at' => $accessTokenModel->expires_at?->toISOString(),
            'refresh_token_expires_at' => $refreshTokenModel->expires_at?->toISOString(),
            'access_token_model' => $accessTokenModel,
            'refresh_token_model' => $refreshTokenModel,
        ];
    }

    private function resolvePassportPasswordGrantClient(): PassportClient
    {
        $provider = $this->resolvePassportUserProvider();

        $client = Passport::client()->newQuery()
            ->where('revoked', false)
            ->orderByDesc('created_at')
            ->get()
            ->first(function (PassportClient $client) use ($provider): bool {
                return $client->hasGrantType('password')
                    && ($client->provider === null || $client->provider === $provider);
            });

        if ($client instanceof PassportClient) {
            return $client;
        }

        return $this->passportClients->createPasswordGrantClient(
            (string) config('iam.passport.password_client_name', 'Superapps Kampus IAM Password Client'),
            $provider,
            true
        );
    }

    private function resolvePassportUserProvider(): string
    {
        return (string) (
            config('iam.passport.user_provider')
            ?: config('auth.guards.api.provider')
            ?: config('auth.guards.passport.provider')
            ?: config('iam.auth_provider', 'users')
        );
    }

    private function encryptRefreshTokenPayload(array $payload): string
    {
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if (! is_string($json)) {
            throw new ApiException('Unable to create refresh token.', 500, ErrorCode::INTERNAL_ERROR->value);
        }

        return Crypto::encryptWithPassword($json, Passport::tokenEncryptionKey($this->encrypter));
    }

    /**
     * @return array{client_id:string,refresh_token_id:string,access_token_id:string,scopes:array<int, string>,user_id:?string,expire_time:int}
     */
    private function decryptRefreshTokenPayload(string $plainRefreshToken): array
    {
        try {
            $json = Crypto::decryptWithPassword($plainRefreshToken, Passport::tokenEncryptionKey($this->encrypter));
            $payload = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw new ApiException('Refresh token is no longer valid.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        if (! is_array($payload)) {
            throw new ApiException('Refresh token is no longer valid.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        return [
            'client_id' => (string) ($payload['client_id'] ?? ''),
            'refresh_token_id' => (string) ($payload['refresh_token_id'] ?? ''),
            'access_token_id' => (string) ($payload['access_token_id'] ?? ''),
            'scopes' => $this->normalizeScopes((array) ($payload['scopes'] ?? [])),
            'user_id' => Arr::get($payload, 'user_id') !== null ? (string) $payload['user_id'] : null,
            'expire_time' => (int) ($payload['expire_time'] ?? 0),
        ];
    }

    private function extractAccessTokenId(string $plainAccessToken): ?string
    {
        try {
            $token = (new JwtParser(new JoseEncoder))->parse($plainAccessToken);

            return (string) $token->claims()->get('jti');
        } catch (Throwable) {
            return null;
        }
    }

    private function isRefreshPayloadExpired(array $payload): bool
    {
        return (int) ($payload['expire_time'] ?? 0) <= time();
    }

    private function isTokenExpired(mixed $expiresAt): bool
    {
        return $expiresAt !== null && $expiresAt <= now();
    }

    private function resolveAccessTokenLifetime(bool $rememberMe): int
    {
        if ($rememberMe) {
            return (int) config('iam.passport.access_token_ttl_minutes', 1440);
        }

        return (int) config('iam.passport.access_token_ttl_minutes', 1440);
    }

    private function resolveRefreshTokenLifetime(bool $rememberMe): int
    {
        if ($rememberMe) {
            return (int) config('iam.passport.refresh_token_ttl_days', 30);
        }

        return (int) config('iam.passport.refresh_token_ttl_days', 30);
    }

    /**
     * @return array{ip_address:?string,user_agent:?string,guard:string,device_name:?string,remember_me:bool,correlation_id:?string,client_id:?string,device_id:?string,reason:?string}
     */
    private function resolveContext(array $context): array
    {
        $guard = strtolower(trim((string) ($context['guard'] ?? request()?->input('guard', config('auth.defaults.guard', 'web')))));

        return [
            'ip_address' => $this->normalizeNullableString($context['ip_address'] ?? request()?->ip()),
            'user_agent' => $this->normalizeNullableString($context['user_agent'] ?? request()?->userAgent()),
            'guard' => $guard !== '' ? $guard : 'web',
            'device_name' => $this->normalizeNullableString($context['device_name'] ?? request()?->input('device_name')),
            'remember_me' => (bool) ($context['remember_me'] ?? request()?->boolean('remember_me', false) ?? false),
            'correlation_id' => $this->normalizeNullableString($context['correlation_id'] ?? request()?->headers?->get('X-Request-Id')),
            'client_id' => $this->normalizeNullableString($context['client_id'] ?? request()?->input('client_id')),
            'device_id' => $this->normalizeNullableString($context['device_id'] ?? null),
            'reason' => $this->normalizeNullableString($context['reason'] ?? null),
        ];
    }

    /**
     * @param  array<int, mixed>  $scopes
     * @return array<int, string>
     */
    private function normalizeScopes(array $scopes): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn (mixed $scope): string => trim((string) $scope),
            $scopes
        ), static fn (string $scope): bool => $scope !== '')));
    }

    private function makeCryptKey(string $type): CryptKey
    {
        $key = str_replace('\\n', "\n", config("passport.{$type}_key") ?? '');

        if ($key === '') {
            $key = 'file://'.Passport::keyPath('oauth-'.$type.'.key');
        }

        return new CryptKey($key, null, Passport::$validateKeyPermissions);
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
