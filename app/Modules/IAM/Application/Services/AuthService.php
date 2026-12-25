<?php

namespace App\Modules\IAM\Application\Services;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Application\Exceptions\BusinessRuleException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\DTO\LoginData;
use App\Modules\IAM\Application\DTO\VerifyMfaData;
use App\Modules\IAM\Domain\Contracts\OAuthClientRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamMfaChallenges;
use App\Modules\IAM\Infrastructure\Eloquent\IamMfaMethods;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Infrastructure\Eloquent\IamSessions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\OAuth\PassportTokenIssuer;
use App\Modules\IAM\Infrastructure\OAuth\PassportTokenRevoker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Laravel\Passport\Token as PassportToken;

final class AuthService
{
    public function __construct(
        private readonly TransactionManagerInterface $transactions,
        private readonly OAuthClientRepositoryInterface $clients,
        private readonly SessionService $sessions,
        private readonly PassportTokenIssuer $passportTokens,
        private readonly PassportTokenRevoker $tokenRevoker,
        private readonly AuthenticatedTokenResponseBuilder $authResponses,
        private readonly IamAuditLoggerService $auditLogger,
        private readonly SecurityEventService $securityEvents,
        private readonly IamLoginRateLimiter $loginRateLimiter,
        private readonly IamMongoLogService $mongoLogs,
        private readonly PermissionService $permissions,
        private readonly UserPermissionCacheInvalidationService $permissionCacheInvalidator,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function login(LoginData $data, array $context = []): array
    {
        $context = $this->resolveContext($context, $data->guard, $data->clientId, $data->deviceName, $data->rememberMe);
        $client = $this->resolveClient($data->clientId);
        $context['resolved_client_id'] = $client?->id;

        //$this->assertLoginRateLimit($data, $context);

        $user = $this->resolveUser($data);

        if (! $user instanceof IamUsers) {

            //$this->incrementLoginRateLimit($data, $context);

            $this->recordLoginAttempt($data, $context, null, 'failed', 'invalid_credentials');
            $this->logSecurityEvent('login', 'failed', null, null, null, [
                'identifier_type' => $data->identifierType,
                'client_id' => $context['client_id'],
                'reason' => 'invalid_credentials',
            ], 'failed');

            throw new ApiException('Invalid credentials.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        $this->assertLoginIsAllowed($user, $data, $context);

        if (! Hash::check($data->password, (string) $user->password_hash)) {
            //$this->incrementLoginRateLimit($data, $context);
            $this->recordLoginAttempt($data, $context, $user, 'failed', 'invalid_credentials');
            $this->logSecurityEvent('login', 'failed', $user, null, null, [
                'identifier_type' => $data->identifierType,
                'client_id' => $context['client_id'],
                'reason' => 'invalid_credentials',
            ], 'failed');

            throw new ApiException('Invalid credentials.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        //$this->clearLoginRateLimit($data, $context);

        $mfaMethod = $this->resolveMfaMethod($user);

        if ($this->shouldRequireMfa($mfaMethod)) {
            $challengeResult = $this->transactions->run(function () use ($user, $client, $context, $mfaMethod, $data): array {
                $challengeCode = (string) random_int(100000, 999999);
                $challengeToken = bin2hex(random_bytes(32));

                $challenge = new IamMfaChallenges;
                $challenge->id_iam_users = $user->id;
                $challenge->id_iam_mfa_methods = $mfaMethod->id;
                $challenge->id_oauth_clients = $client?->id;
                $challenge->token_hash = hash('sha256', $challengeToken);
                $challenge->challenge_type = $mfaMethod->method_type;
                $challenge->status = 'pending';
                $challenge->attempt_count = 0;
                $challenge->max_attempts = (int) config('iam.mfa_max_attempts', 5);
                $challenge->issued_at = now();
                $challenge->expires_at = now()->addMinutes((int) config('iam.mfa_challenge_ttl_minutes', 10));
                $challenge->used_at = null;
                $challenge->consumed_at = null;
                $challenge->revoked_at = null;
                $challenge->correlation_id = $context['correlation_id'];
                $challenge->metadata = $this->sanitizeMetadata([
                    'guard' => $context['guard'],
                    'remember_me' => $context['remember_me'],
                    'client_id' => $client?->id,
                    'device_name' => $context['device_name'],
                    'code_hash' => Hash::make($challengeCode),
                    'method_type' => $mfaMethod->method_type,
                    'channel' => $mfaMethod->channel,
                    'identifier' => $mfaMethod->identifier,
                    'login_identifier' => $data->identifier,
                    'login_identifier_type' => $data->identifierType,
                ]);
                $challenge->save();

                return [
                    'challenge' => $challenge,
                    'challenge_token' => $challengeToken,
                ];
            });

            $this->recordLoginAttempt($data, $context, $user, 'succeeded', 'mfa_required', [
                'mfa_required' => true,
                'mfa_method_id' => $mfaMethod->id,
            ]);

            $this->logAuditEvent('auth.login', 'success', $user, null, null, [
                'client_id' => $context['client_id'],
                'guard' => $context['guard'],
                'mfa_required' => true,
            ]);

            $this->logSecurityEvent('login', 'mfa_challenge_issued', $user, null, null, [
                'client_id' => $context['client_id'],
                'guard' => $context['guard'],
                'mfa_method_id' => $mfaMethod->id,
            ], 'success');

            return [
                'status' => 'mfa_required',
                'user' => $this->serializeUser($user),
                'token_type' => null,
                'access_token' => null,
                'refresh_token' => null,
                'expires_in' => null,
                'challenge' => [
                    'id' => $challengeResult['challenge']->id,
                    'challenge_token' => $challengeResult['challenge_token'],
                    'challenge_type' => $challengeResult['challenge']->challenge_type,
                    'expires_at' => $challengeResult['challenge']->expires_at?->toISOString(),
                    'mfa_method' => [
                        'id' => $mfaMethod->id,
                        'method_type' => $mfaMethod->method_type,
                        'channel' => $mfaMethod->channel,
                        'label' => $mfaMethod->label,
                    ],
                ],
                'session' => null,
            ];
        }

        $result = $this->transactions->run(function () use ($user, $client, $data, $context): array {
            $user->last_login_at = now();
            $user->save();

            $sessionResult = $this->sessions->createSession($user, $client, $context);

            $tokenResult = $this->passportTokens->issueFirstPartyPasswordGrantToken(
                data: $data,
                client: $client,
                context: $context,
                scopes: $this->resolveScopesForClient($client),
            );

            $this->recordLoginAttempt($data, $context, $user, 'succeeded', 'authenticated', [
                'mfa_required' => false,
                'token_issued' => $tokenResult !== null,
                'session_id' => $sessionResult['session']->id,
            ]);

            $this->logAuditEvent('auth.login', 'success', $user, null, null, [
                'client_id' => $context['client_id'],
                'guard' => $context['guard'],
                'token_issued' => $tokenResult !== null,
            ]);

            $this->logSecurityEvent('login', 'success', $user, null, null, [
                'client_id' => $context['client_id'],
                'guard' => $context['guard'],
                'session_id' => $sessionResult['session']->id,
                'token_issued' => $tokenResult !== null,
            ], 'success');

            Artisan::call('iam:cache:invalidate-user', ['username' => $user->username]);

            $response = $this->authResponses->build(
                user: $user,
                tokenResult: $tokenResult,
                session: $sessionResult['session'],
            );

            $this->permissions->userLoginSnapshotForUser($user);

            return $response;
        });

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function verifyMfa(VerifyMfaData $data, array $context = []): array
    {
        $context = $this->resolveContext($context, $data->guard, $data->clientId, $data->deviceName, $data->rememberMe);
        $challengeHash = hash('sha256', $data->challengeToken);

        $challenge = IamMfaChallenges::query()
            ->with(['user', 'mfaMethod', 'client'])
            ->where('token_hash', $challengeHash)
            ->lockForUpdate()
            ->first();

        if (! $challenge instanceof IamMfaChallenges || $challenge->status !== 'pending' || $challenge->revoked_at !== null || $challenge->expires_at <= now()) {
            $this->recordLoginAttemptFromChallenge($data, $context, null, 'failed', 'challenge_invalid');
            $this->logSecurityEvent('mfa', 'verification_failed', null, null, null, [
                'reason' => 'challenge_invalid',
                'client_id' => $context['client_id'],
            ], 'failed');

            throw new ApiException('MFA challenge is not valid.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        if ($challenge->id_oauth_clients !== null && $context['client_id'] !== null && (string) $challenge->id_oauth_clients !== (string) $context['client_id']) {
            throw new ApiException('MFA challenge client mismatch.', 409, ErrorCode::CONFLICT->value);
        }

        $codeHash = (string) data_get($challenge->metadata, 'code_hash', '');

        if ($codeHash === '' || ! Hash::check($data->code, $codeHash)) {
            $challenge->attempt_count = (int) $challenge->attempt_count + 1;

            if ($challenge->max_attempts !== null && $challenge->attempt_count >= $challenge->max_attempts) {
                $challenge->status = 'revoked';
                $challenge->revoked_at = now();
            }

            $challenge->save();

            $this->recordLoginAttemptFromChallenge($data, $context, $challenge->user, 'failed', 'invalid_code', [
                'challenge_id' => $challenge->id,
                'attempt_count' => $challenge->attempt_count,
            ]);
            $this->logSecurityEvent('mfa', 'verification_failed', $challenge->user, null, null, [
                'challenge_id' => $challenge->id,
                'reason' => 'invalid_code',
                'attempt_count' => $challenge->attempt_count,
            ], 'failed');

            throw new ApiException('MFA code is invalid.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        $result = $this->transactions->run(function () use ($challenge, $context, $data): array {
            $challenge->status = 'consumed';
            $challenge->used_at = now();
            $challenge->consumed_at = now();
            $challenge->revoked_at = null;
            $challenge->save();

            $user = $challenge->user;
            if (! $user instanceof IamUsers) {
                throw new ApiException('MFA challenge user not found.', 404, ErrorCode::NOT_FOUND->value);
            }

            $client = $challenge->client instanceof OAuthClient ? $challenge->client : $this->resolveClient($context['client_id']);
            $context['resolved_client_id'] = $client?->id;

            $user->last_login_at = now();
            $user->save();

            $sessionResult = $this->sessions->createSession($user, $client, $context);

            if ($data->password === '') {
                throw new ApiException(
                    'Password is required to complete MFA verification.',
                    422,
                    ErrorCode::VALIDATION_ERROR->value,
                    ['password' => ['The password field is required.']]
                );
            }

            $tokenResult = $this->passportTokens->issueFirstPartyPasswordGrantToken(
                data: new LoginData(
                    identifier: $this->resolveMfaLoginIdentifier($challenge, $user),
                    identifierType: $this->resolveMfaLoginIdentifierType($challenge),
                    password: $data->password,
                    rememberMe: $data->rememberMe,
                    clientId: $data->clientId,
                    deviceName: $data->deviceName,
                    guard: $data->guard,
                ),
                client: $client,
                context: $context,
                scopes: $this->resolveScopesForClient($client),
            );

            $this->recordLoginAttemptFromChallenge($data, $context, $user, 'succeeded', 'mfa_verified', [
                'challenge_id' => $challenge->id,
                'token_issued' => $tokenResult !== null,
                'session_id' => $sessionResult['session']->id,
            ]);

            $this->logAuditEvent('auth.mfa.verify', 'success', $user, null, null, [
                'client_id' => $context['client_id'],
                'guard' => $context['guard'],
                'token_issued' => $tokenResult !== null,
            ]);

            $this->logSecurityEvent('mfa', 'verified', $user, null, null, [
                'challenge_id' => $challenge->id,
                'client_id' => $context['client_id'],
                'guard' => $context['guard'],
                'token_issued' => $tokenResult !== null,
            ], 'success');

            return $this->authResponses->build(
                user: $user,
                tokenResult: $tokenResult,
                session: $sessionResult['session'],
                extra: [
                    'challenge' => [
                        'id' => $challenge->id,
                        'challenge_token' => $data->challengeToken,
                    ],
                ],
            );
        });

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function logout(array $context = []): array
    {
        $context = $this->resolveContext($context, null, $context['client_id'] ?? null, $context['device_name'] ?? null, (bool) ($context['remember_me'] ?? false));
        //dd($context);
        $logoutUid = $this->resolveLogoutUid($context);
        
        $result = [
            'session' => null,
            'tokens' => [],
        ];

        if (($context['current_session'] ?? null) instanceof IamSessions) {
            $result['session'] = $this->sessions->revoke($context['current_session'], $context, 'logout');
        } elseif (! empty($context['session_id'])) {
            $result['session'] = $this->sessions->revoke((string) $context['session_id'], $context, 'logout');
        } elseif (! empty($context['session_token'])) {
            try {
                $result['session'] = $this->sessions->revokeByPlainToken((string) $context['session_token'], $context, 'logout');
            } catch (InvalidArgumentException) {
                throw new ApiException('Session not found.', 404, ErrorCode::NOT_FOUND->value);
            }
        }

        if (($context['current_access_token'] ?? null) instanceof PassportToken) {
            $result['tokens'][] = $this->tokenRevoker->revokeAccessToken($context['current_access_token']);
        }

        if (! empty($context['access_token'])) {
            $result['tokens'][] = $this->tokenRevoker->revokeAccessToken((string) $context['access_token']);
        }

        if ($result['session'] instanceof IamSessions || $result['tokens'] !== []) {
            $this->logAuditEvent('auth.logout', 'success', null, null, null, [
                'client_id' => $context['client_id'],
                'guard' => $context['guard'],
            ]);
            $this->logSecurityEvent('session', 'logout', null, null, null, [
                'client_id' => $context['client_id'],
                'guard' => $context['guard'],
            ], 'success');

            $this->permissionCacheInvalidator->invalidateByUid($logoutUid);
        }

        return $result;
    }

    private function resolveLogoutUid(array $context): ?string
    {
        $currentUser = $context['current_user'] ?? null;

        if ($currentUser instanceof IamUsers) {
            return $this->normalizeNullableString((string) $currentUser->uid);
        }

        $currentSession = $context['current_session'] ?? null;

        if ($currentSession instanceof IamSessions) {
            $currentSession->loadMissing('user');

            if ($currentSession->user instanceof IamUsers) {
                return $this->normalizeNullableString((string) $currentSession->user->uid);
            }
        }

        $sessionId = $this->normalizeNullableString($context['session_id'] ?? null);

        if ($sessionId !== null) {
            $session = IamSessions::query()
                ->with('user')
                ->find($sessionId);

            if ($session instanceof IamSessions && $session->user instanceof IamUsers) {
                return $this->normalizeNullableString((string) $session->user->uid);
            }
        }

        $currentAccessToken = $context['current_access_token'] ?? null;

        if ($currentAccessToken instanceof PassportToken) {
            $tokenUserId = $this->normalizeNullableString($currentAccessToken->user_id);

            if ($tokenUserId !== null) {
                $user = IamUsers::query()->find($tokenUserId);

                if ($user instanceof IamUsers) {
                    return $this->normalizeNullableString((string) $user->uid);
                }
            }
        }

        return null;
    }

    private function resolveUser(LoginData $data): ?IamUsers
    {
        $identifier = strtolower(trim($data->identifier));

        if ($identifier === '') {
            return null;
        }

        return IamUsers::query()
            ->with(['mfaMethods'])
            ->where(function (Builder $query) use ($identifier): void {
                $query->whereRaw('LOWER(username) = ?', [$identifier])
                    ->orWhereRaw('LOWER(email) = ?', [$identifier]);
            })
            ->first();
    }

    private function resolveClient(?string $clientId): ?OAuthClient
    {
        if ($clientId === null || $clientId === '') {
            return null;
        }

        $client = $this->clients->findActiveByClientId($clientId);

        if ($client instanceof OAuthClient) {
            return $client;
        }

        throw new BusinessRuleException('Invalid OAuth client.', [], ErrorCode::CONFLICT->value);
    }

    private function resolveMfaMethod(IamUsers $user): ?IamMfaMethods
    {
        if (! $this->isMfaEnabled()) {
            return null;
        }

        return IamMfaMethods::query()
            ->forUser($user->id)
            ->active()
            ->verified()
            ->orderByDesc('is_primary')
            ->orderByDesc('verified_at')
            ->first();
    }

    private function isMfaEnabled(): bool
    {
        return (bool) config('iam.mfa_enabled', false);
    }

    private function shouldRequireMfa(?IamMfaMethods $mfaMethod): bool
    {
        return $mfaMethod instanceof IamMfaMethods
            && $this->isMfaEnabled()
            && (bool) config('iam.mfa_required', false);
    }

    private function assertLoginIsAllowed(IamUsers $user, LoginData $data, array $context): void
    {
        if ($user->locked_at !== null) {
            $this->recordLoginAttempt($data, $context, $user, 'failed', 'user_locked');
            throw new ApiException('User account is locked.', 423, ErrorCode::FORBIDDEN->value);
        }

        if ($user->status !== 'active') {
            $this->recordLoginAttempt($data, $context, $user, 'failed', 'user_inactive');
            throw new ApiException('User account is not active.', 403, ErrorCode::FORBIDDEN->value);
        }

    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function recordLoginAttempt(
        LoginData $data,
        array $context,
        ?IamUsers $user,
        string $status,
        string $failureReason,
        array $metadata = [],
        ?\DateTimeInterface $lockedUntil = null
    ): array {
        $document = [
            'event_id' => (string) Str::uuid(),
            'correlation_id' => $context['correlation_id'] ?? (string) Str::uuid(),
            'module' => 'IAM',
            'identifier' => $data->identifier,
            'identifier_type' => $data->identifierType,
            'event_type' => 'login',
            'action' => 'login',
            'status' => $status,
            'summary' => 'IAM login attempt '.($status === 'succeeded' ? 'succeeded' : 'failed'),
            'message' => $failureReason,
            'attempted_at' => now(),
            'created_at' => now(),
            'occurred_at' => now(),
            'actor' => [
                'id' => $user?->id !== null ? (string) $user->id : null,
                'type' => $user !== null ? 'user' : null,
            ],
            'source' => [
                'ip_address' => $context['ip_address'],
                'user_agent' => $context['user_agent'],
            ],
            'metadata' => $this->sanitizeMetadata(array_merge($metadata, [
                'guard' => $context['guard'],
                'remember_me' => $context['remember_me'],
                'reason' => $failureReason,
                'client_id' => $this->resolveLoginAttemptClientId($context),
                'expires_at' => now()->addMinutes((int) config('iam.login_attempt_ttl_minutes', 30))->toISOString(),
                'locked_until_at' => $lockedUntil?->format(DATE_ATOM),
            ])),
        ];

        $this->mongoLogs->writeLoginAttempt($document);

        return $document;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function recordLoginAttemptFromChallenge(
        VerifyMfaData $data,
        array $context,
        ?IamUsers $user,
        string $status,
        string $failureReason,
        array $metadata = []
    ): array {
        $document = [
            'event_id' => (string) Str::uuid(),
            'correlation_id' => $context['correlation_id'] ?? (string) Str::uuid(),
            'module' => 'IAM',
            'identifier' => $user?->email ?? 'mfa-challenge',
            'identifier_type' => 'mfa',
            'event_type' => 'mfa',
            'action' => 'mfa',
            'status' => $status,
            'summary' => 'IAM MFA attempt '.($status === 'succeeded' ? 'succeeded' : 'failed'),
            'message' => $failureReason,
            'attempted_at' => now(),
            'created_at' => now(),
            'occurred_at' => now(),
            'actor' => [
                'id' => $user?->id !== null ? (string) $user->id : null,
                'type' => $user !== null ? 'user' : null,
            ],
            'source' => [
                'ip_address' => $context['ip_address'],
                'user_agent' => $context['user_agent'],
            ],
            'metadata' => $this->sanitizeMetadata(array_merge($metadata, [
                'guard' => $context['guard'],
                'remember_me' => $context['remember_me'],
                'reason' => $failureReason,
                'client_id' => $this->resolveLoginAttemptClientId($context),
                'expires_at' => now()->addMinutes((int) config('iam.login_attempt_ttl_minutes', 30))->toISOString(),
            ])),
        ];

        $this->mongoLogs->writeLoginAttempt($document);

        return $document;
    }

    private function incrementLoginRateLimit(LoginData $data, array $context): void
    {
        $this->loginRateLimiter->hit(
            identifier: Str::lower(trim($data->identifier)),
            ipAddress: $this->rateLimitIpAddress($context),
        );
    }

    private function clearLoginRateLimit(LoginData $data, array $context): void
    {
        $this->loginRateLimiter->clear(
            identifier: Str::lower(trim($data->identifier)),
            ipAddress: $this->rateLimitIpAddress($context),
        );
    }

    private function assertLoginRateLimit(LoginData $data, array $context): void
    {
        $identifier = Str::lower(trim($data->identifier));
        $ipAddress = $this->rateLimitIpAddress($context);

        if (! $this->loginRateLimiter->tooManyAttempts($identifier, $ipAddress)) {
            return;
        }

        $lockedUntil = now()->addSeconds($this->loginRateLimiter->availableIn($identifier, $ipAddress))->toISOString();
        $this->loginRateLimiter->recordBlocked($identifier, $ipAddress, $context['correlation_id'] ?? null);

        throw new ApiException(
            message: 'Too many login attempts. Please try again later.',
            statusCode: 429,
            errorCode: 'LOGIN_RATE_LIMITED',
            errors: [
                'locked_until' => $lockedUntil,
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function rateLimitIpAddress(array $context): string
    {
        return (string) ($context['ip_address'] ?? 'unknown');
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{ip_address:?string,user_agent:?string,guard:string,device_name:?string,remember_me:bool,correlation_id:?string,client_id:?string,session_token:?string,session_id:?string,refresh_token:?string,access_token:?string,current_access_token:mixed,current_session:mixed,current_user:mixed}
     */
    private function resolveContext(
        array $context,
        ?string $guard = null,
        ?string $clientId = null,
        ?string $deviceName = null,
        ?bool $rememberMe = null
    ): array {
        return [
            'ip_address' => $this->normalizeNullableString($context['ip_address'] ?? null),
            'user_agent' => $this->normalizeNullableString($context['user_agent'] ?? null),
            'guard' => 'api',
            'device_name' => $this->normalizeNullableString($deviceName ?? $context['device_name'] ?? null),
            'remember_me' => (bool) ($rememberMe ?? $context['remember_me'] ?? false),
            'correlation_id' => $this->normalizeNullableString($context['correlation_id'] ?? null),
            'client_id' => $this->normalizeNullableString($clientId ?? $context['client_id'] ?? null),
            'session_token' => $this->normalizeNullableString($context['session_token'] ?? null),
            'session_id' => $this->normalizeNullableString($context['session_id'] ?? null),
            'refresh_token' => $this->normalizeNullableString($context['refresh_token'] ?? null),
            'access_token' => $this->normalizeNullableString($context['access_token'] ?? null),
            'current_access_token' => $context['current_access_token'] ?? null,
            'current_session' => $context['current_session'] ?? null,
            'current_user' => $context['current_user'] ?? null,
            'resolved_client_id' => $this->normalizeNullableString($context['resolved_client_id'] ?? null),
        ];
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

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    private function sanitizeMetadata(array $metadata): array
    {
        $result = [];

        foreach ($metadata as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if ($value === null) {
                continue;
            }

            if (Str::contains($normalizedKey, ['password', 'token', 'secret', 'otp'])) {
                $result[$key] = '[redacted]';

                continue;
            }

            $result[$key] = is_array($value) ? $this->sanitizeMetadata($value) : $value;
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>|null  $tokenResult
     */
    private function serializeUser(IamUsers $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'status' => $user->status,
            'must_change_password' => (bool) $user->must_change_password,
            'last_login_at' => $user->last_login_at?->toISOString(),
            'locked_at' => $user->locked_at?->toISOString(),
        ];
    }

    private function expiresInFromTokenResult(?array $tokenResult): ?int
    {
        $expiresAt = $tokenResult['access_token_expires_at'] ?? null;

        if (! is_string($expiresAt) || $expiresAt === '') {
            return null;
        }

        $timestamp = strtotime($expiresAt);

        if ($timestamp === false) {
            return null;
        }

        return max($timestamp - now()->getTimestamp(), 0);
    }

    private function resolveMfaLoginIdentifier(IamMfaChallenges $challenge, IamUsers $user): string
    {
        $identifier = $this->normalizeNullableString(data_get($challenge->metadata, 'login_identifier'));

        if ($identifier !== null) {
            return $identifier;
        }

        return (string) $user->username;
    }

    private function resolveMfaLoginIdentifierType(IamMfaChallenges $challenge): string
    {
        $identifierType = strtolower((string) data_get($challenge->metadata, 'login_identifier_type', 'username'));

        return in_array($identifierType, ['username', 'email'], true) ? $identifierType : 'username';
    }

    private function resolveLoginAttemptClientId(array $context): ?string
    {
        $resolvedClientId = $this->normalizeNullableString($context['resolved_client_id'] ?? null);

        if ($resolvedClientId !== null) {
            return $resolvedClientId;
        }

        $clientId = $this->normalizeNullableString($context['client_id'] ?? null);

        if ($clientId === null) {
            return null;
        }

        $client = $this->clients->findActiveByClientId($clientId);

        return $client instanceof OAuthClient ? (string) $client->id : null;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function logAuditEvent(string $action, string $status, ?IamUsers $actor, ?string $entityType, ?string $entityId, array $metadata): void
    {
        $this->auditLogger->log(
            action: $action,
            actorId: $actor?->id,
            entityType: $entityType,
            entityId: $entityId,
            metadata: $metadata,
            status: $status,
            summary: Str::headline(str_replace(['.', '_'], ' ', $action))
        );
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function logSecurityEvent(string $eventType, string $action, ?IamUsers $actor, ?string $entityType, ?string $entityId, array $metadata, string $status = 'success'): void
    {
        $this->securityEvents->log(
            eventType: $eventType,
            action: $action,
            status: $status,
            actorId: $actor?->id,
            entityType: $entityType,
            entityId: $entityId,
            metadata: $metadata,
            summary: Str::headline(str_replace(['.', '_'], ' ', $action))
        );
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
