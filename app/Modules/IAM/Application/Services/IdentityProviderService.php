<?php

namespace App\Modules\IAM\Application\Services;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\DTO\CreateIdentityProviderData;
use App\Modules\IAM\Application\DTO\UpdateIdentityProviderData;
use App\Modules\IAM\Domain\Contracts\IdentityProviderRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

final class IdentityProviderService
{
    private const DEFAULT_STATUS = 'disabled';

    public function __construct(
        private readonly IdentityProviderRepositoryInterface $identityProviderRepository,
        private readonly TransactionManagerInterface $transactions,
        private readonly IamAuditLoggerService $auditLogger,
        private readonly SecurityEventService $securityEventService,
        private readonly IamIntegrationEventLoggerService $integrationLogger,
        private readonly SystemRecordGuardService $systemRecords,
    ) {}

    public function create(CreateIdentityProviderData $data, ?string $actorId = null): IamIdentityProviders
    {
        return $this->transactions->run(function () use ($data, $actorId): IamIdentityProviders {
            $this->ensureUniqueCode($data->code);

            $provider = new IamIdentityProviders;
            $provider->code = $this->normalizeCode($data->code);
            $provider->name = $data->name;
            $provider->type = $this->normalizeType($data->type);
            $provider->status = self::DEFAULT_STATUS;
            $provider->issuer_url = $this->normalizeNullableUrl($data->issuerUrl);
            $provider->authorization_url = $this->normalizeNullableUrl($data->authorizationUrl);
            $provider->token_url = $this->normalizeNullableUrl($data->tokenUrl);
            $provider->userinfo_url = $this->normalizeNullableUrl($data->userinfoUrl);
            $provider->jwks_url = $this->normalizeNullableUrl($data->jwksUrl);
            $provider->client_id = $this->normalizeNullableString($data->clientId);
            $provider->client_secret_encrypted = $this->encryptSecret($data->clientSecret);
            $provider->scopes = $this->normalizeStringArray($data->scopes);
            $provider->attribute_mapping = $data->attributeMapping;
            $provider->metadata = $data->metadata;
            $provider->save();

            $this->writeMutationHooks(
                action: 'iam.identity_provider.created',
                actorId: $actorId,
                provider: $provider,
                metadata: [
                    'code' => $provider->code,
                    'type' => $provider->type,
                    'status' => $provider->status,
                ],
                summary: 'Identity provider created',
            );

            return $provider;
        });
    }

    public function update(IamIdentityProviders $provider, UpdateIdentityProviderData $data, ?string $actorId = null): IamIdentityProviders
    {
        return $this->transactions->run(function () use ($provider, $data, $actorId): IamIdentityProviders {
            $this->systemRecords->assertCanUpdate($provider, 'identity_provider');
            $before = $this->snapshot($provider);

            if ($data->code !== null && $data->code !== $provider->code) {
                $this->ensureUniqueCode($data->code, $provider->id);
                $provider->code = $this->normalizeCode($data->code);
            }

            if ($data->name !== null) {
                $provider->name = $data->name;
            }

            if ($data->type !== null) {
                $provider->type = $this->normalizeType($data->type);
            }

            if ($data->status !== null) {
                $provider->status = $this->normalizeStatus($data->status);
            }

            if ($data->issuerUrl !== null) {
                $provider->issuer_url = $this->normalizeNullableUrl($data->issuerUrl);
            }

            if ($data->authorizationUrl !== null) {
                $provider->authorization_url = $this->normalizeNullableUrl($data->authorizationUrl);
            }

            if ($data->tokenUrl !== null) {
                $provider->token_url = $this->normalizeNullableUrl($data->tokenUrl);
            }

            if ($data->userinfoUrl !== null) {
                $provider->userinfo_url = $this->normalizeNullableUrl($data->userinfoUrl);
            }

            if ($data->jwksUrl !== null) {
                $provider->jwks_url = $this->normalizeNullableUrl($data->jwksUrl);
            }

            if ($data->clientId !== null) {
                $provider->client_id = $this->normalizeNullableString($data->clientId);
            }

            if ($data->clientSecret !== null) {
                $provider->client_secret_encrypted = $this->encryptSecret($data->clientSecret);
            }

            if ($data->scopes !== null) {
                $provider->scopes = $this->normalizeStringArray($data->scopes);
            }

            if ($data->attributeMapping !== null) {
                $provider->attribute_mapping = $data->attributeMapping;
            }

            if ($data->metadata !== null) {
                $provider->metadata = $data->metadata;
            }

            $provider->save();

            $this->writeMutationHooks(
                action: 'iam.identity_provider.updated',
                actorId: $actorId,
                provider: $provider,
                metadata: [
                    'code' => $provider->code,
                    'type' => $provider->type,
                    'status' => $provider->status,
                    'changed' => array_keys(array_diff_assoc($provider->getAttributes(), $before)),
                ],
                before: $before,
                summary: 'Identity provider updated',
            );

            return $provider;
        });
    }

    public function enable(IamIdentityProviders $provider, ?string $actorId = null): IamIdentityProviders
    {
        return $this->toggleStatus($provider, 'active', 'iam.identity_provider.enabled', $actorId, 'Identity provider enabled');
    }

    public function disable(IamIdentityProviders $provider, ?string $actorId = null): IamIdentityProviders
    {
        return $this->toggleStatus($provider, self::DEFAULT_STATUS, 'iam.identity_provider.disabled', $actorId, 'Identity provider disabled');
    }

    public function delete(IamIdentityProviders $provider, ?string $actorId = null, ?string $reason = null): IamIdentityProviders
    {
        return $this->transactions->run(function () use ($provider, $actorId, $reason): IamIdentityProviders {
            $this->systemRecords->assertCanDelete($provider, 'identity_provider');
            $before = $this->snapshot($provider);

            if ($provider->linkedIdentities()->exists()) {
                throw new ApiException(
                    'Identity provider with linked identities cannot be deleted.',
                    409,
                    ErrorCode::CONFLICT->value
                );
            }

            $provider->status = self::DEFAULT_STATUS;
            $provider->updated_by = $actorId;
            $provider->deleted_by = $actorId;
            $provider->save();
            $provider->delete();

            /** @var IdentityProvider $fresh */
            $fresh = IamIdentityProviders::query()->withTrashed()->findOrFail($provider->getKey());

            $this->writeMutationHooks(
                action: 'iam.identity_provider.deleted',
                actorId: $actorId,
                provider: $fresh,
                metadata: [
                    'code' => $fresh->code,
                    'status' => $fresh->status,
                    'reason' => $reason,
                ],
                before: $before,
                summary: 'Identity provider deleted',
            );

            return $fresh;
        });
    }

    public function restore(IamIdentityProviders $provider, ?string $actorId = null, ?string $reason = null): IamIdentityProviders
    {
        return $this->transactions->run(function () use ($provider, $actorId, $reason): IamIdentityProviders {
            $this->systemRecords->assertCanUpdate($provider, 'identity_provider');
            $before = $this->snapshot($provider);

            if ($provider->trashed()) {
                $provider->restore();
            }

            $provider->status = self::DEFAULT_STATUS;
            $provider->updated_by = $actorId;
            $provider->deleted_by = null;
            $provider->save();

            $this->writeMutationHooks(
                action: 'iam.identity_provider.restored',
                actorId: $actorId,
                provider: $provider->refresh(),
                metadata: [
                    'code' => $provider->code,
                    'status' => $provider->status,
                    'reason' => $reason,
                ],
                before: $before,
                summary: 'Identity provider restored',
            );

            return $provider->refresh();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function test(array $payload): array
    {
        $provider = $this->resolveProviderForTest($payload);

        if ($provider !== null) {
            $payload = array_merge($provider->getAttributes(), $payload);
        }

        $issuerUrl = $this->normalizeNullableUrl($payload['issuer_url'] ?? null);
        $authorizationUrl = $this->normalizeNullableUrl($payload['authorization_url'] ?? null);
        $tokenUrl = $this->normalizeNullableUrl($payload['token_url'] ?? null);
        $userinfoUrl = $this->normalizeNullableUrl($payload['userinfo_url'] ?? null);
        $jwksUrl = $this->normalizeNullableUrl($payload['jwks_url'] ?? null);
        $result = [
            'ok' => false,
            'mode' => 'direct_endpoints',
            'provider' => [
                'identity_provider_id' => $payload['identity_provider_id'] ?? null,
                'code' => $payload['code'] ?? null,
                'type' => $payload['type'] ?? null,
            ],
            'checks' => [
                'issuer_url' => $issuerUrl !== null,
                'authorization_url' => $authorizationUrl !== null,
                'token_url' => $tokenUrl !== null,
                'userinfo_url' => $userinfoUrl !== null,
                'jwks_url' => $jwksUrl !== null,
            ],
            'details' => [],
        ];

        if ($issuerUrl !== null) {
            $result['mode'] = 'oidc_discovery';

            try {
                $discovery = $this->discoverOidcConfiguration($issuerUrl);
                $result['checks']['openid_configuration'] = true;
                $result['details']['discovery'] = Arr::only($discovery, [
                    'issuer',
                    'authorization_endpoint',
                    'token_endpoint',
                    'userinfo_endpoint',
                    'jwks_uri',
                ]);

                $jwksUrl = $jwksUrl ?? ($discovery['jwks_uri'] ?? null);
                $authorizationUrl = $authorizationUrl ?? ($discovery['authorization_endpoint'] ?? null);
                $tokenUrl = $tokenUrl ?? ($discovery['token_endpoint'] ?? null);
                $userinfoUrl = $userinfoUrl ?? ($discovery['userinfo_endpoint'] ?? null);
            } catch (Throwable $throwable) {
                $result['details']['openid_configuration_error'] = $throwable->getMessage();
            }
        }

        $result['checks']['jwks_reachable'] = $jwksUrl !== null ? $this->isReachableJsonEndpoint($jwksUrl) : false;
        $result['checks']['authorization_configured'] = $authorizationUrl !== null;
        $result['checks']['token_configured'] = $tokenUrl !== null;
        $result['checks']['userinfo_configured'] = $userinfoUrl !== null;
        $result['ok'] = $result['checks']['jwks_reachable'] || ! empty($result['details']['discovery']);

        $providerCode = $this->normalizeNullableString($result['provider']['code'] ?? null);
        $correlationId = $this->requestCorrelationId();

        if (array_key_exists('discovery', $result['details']) || array_key_exists('openid_configuration_error', $result['details'])) {
            $this->integrationLogger->log(
                action: 'iam.identity_provider.discovery.fetch',
                status: array_key_exists('discovery', $result['details']) ? 'success' : 'failed',
                providerCode: $providerCode,
                correlationId: $correlationId,
                metadata: [
                    'direction' => 'outbound',
                    'operation' => 'discovery',
                    'endpoint_type' => 'openid_configuration',
                    'related_entity' => [
                        'id' => $result['provider']['identity_provider_id'] ?? null,
                        'type' => 'identity_provider',
                    ],
                    'error' => $result['details']['openid_configuration_error'] ?? null,
                ],
            );
        }

        $this->integrationLogger->log(
            action: $result['ok']
                ? 'iam.identity_provider.test_connection.success'
                : 'iam.identity_provider.test_connection.failed',
            status: $result['ok'] ? 'success' : 'failed',
            providerCode: $providerCode,
            correlationId: $correlationId,
            metadata: [
                'direction' => 'outbound',
                'operation' => 'test_connection',
                'endpoint_type' => $result['mode'],
                'http_status' => $result['checks']['jwks_reachable'] ? 200 : null,
                'retry_count' => 0,
                'related_entity' => [
                    'id' => $result['provider']['identity_provider_id'] ?? null,
                    'type' => 'identity_provider',
                ],
                'error' => $result['details']['openid_configuration_error'] ?? null,
            ],
        );

        return $result;
    }

    private function toggleStatus(
        IamIdentityProviders $provider,
        string $status,
        string $action,
        ?string $actorId,
        string $summary,
    ): IamIdentityProviders {
        return $this->transactions->run(function () use ($provider, $status, $action, $actorId, $summary): IamIdentityProviders {
            $this->systemRecords->assertCanUpdate($provider, 'identity_provider');
            $before = $this->snapshot($provider);
            $provider->status = $status;
            $provider->save();

            $this->writeMutationHooks(
                action: $action,
                actorId: $actorId,
                provider: $provider,
                metadata: [
                    'code' => $provider->code,
                    'status' => $provider->status,
                ],
                before: $before,
                summary: $summary,
            );

            return $provider;
        });
    }

    private function ensureUniqueCode(string $code, ?string $exceptId = null): void
    {
        $normalized = $this->normalizeCode($code);
        $existing = $this->identityProviderRepository->findByCode($normalized);

        if ($existing === null) {
            return;
        }

        if ($exceptId !== null && (string) $existing->getKey() === $exceptId) {
            return;
        }

        throw ValidationException::withMessages([
            'code' => ['The identity provider code has already been taken.'],
        ]);
    }

    private function normalizeCode(string $code): string
    {
        return strtolower(trim($code));
    }

    private function normalizeType(string $type): string
    {
        return strtolower(trim($type));
    }

    private function normalizeStatus(?string $status): string
    {
        $candidate = strtolower(trim((string) ($status ?? '')));

        return $candidate !== '' ? $candidate : self::DEFAULT_STATUS;
    }

    private function normalizeNullableUrl(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function normalizeStringArray(?array $values): array
    {
        if ($values === null) {
            return [];
        }

        $normalized = [];

        foreach ($values as $value) {
            $candidate = trim((string) $value);

            if ($candidate === '') {
                continue;
            }

            $normalized[$candidate] = true;
        }

        return array_values(array_keys($normalized));
    }

    private function encryptSecret(mixed $secret): ?string
    {
        $secret = $this->normalizeNullableString($secret);

        return $secret === null ? null : Crypt::encryptString($secret);
    }

    private function resolveProviderForTest(array $payload): ?IamIdentityProviders
    {
        if (! empty($payload['identity_provider_id'])) {
            $provider = $this->identityProviderRepository->findById((string) $payload['identity_provider_id']);

            if ($provider instanceof IamIdentityProviders) {
                return $provider;
            }
        }

        if (! empty($payload['code'])) {
            $provider = $this->identityProviderRepository->findByCode($this->normalizeCode((string) $payload['code']));

            if ($provider instanceof IamIdentityProviders) {
                return $provider;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function discoverOidcConfiguration(string $issuerUrl): array
    {
        $endpoint = rtrim($issuerUrl, '/').'/.well-known/openid-configuration';
        $response = Http::acceptJson()
            ->timeout(8)
            ->retry(0, 0)
            ->get($endpoint);

        if (! $response->ok()) {
            throw ValidationException::withMessages([
                'issuer_url' => ['Unable to fetch OpenID Connect discovery document.'],
            ]);
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw ValidationException::withMessages([
                'issuer_url' => ['OpenID Connect discovery document is invalid.'],
            ]);
        }

        return $payload;
    }

    private function isReachableJsonEndpoint(string $url): bool
    {
        $request = Http::acceptJson()
            ->timeout(8)
            ->retry(0, 0);

        try {
            return $request->get($url)->ok();
        } catch (Throwable) {
            return false;
        }
    }

    private function writeMutationHooks(
        string $action,
        ?string $actorId,
        IamIdentityProviders $provider,
        array $metadata = [],
        ?array $before = null,
        ?string $summary = null,
    ): void {
        $after = $this->snapshot($provider);

        $this->auditLogger->log(
            action: $action,
            actorId: $actorId,
            entityType: 'identity_provider',
            entityId: $provider->id,
            before: $before,
            after: $after,
            metadata: $metadata,
            summary: $summary,
        );

        $this->securityEventService->log(
            eventType: 'identity_provider',
            action: $action,
            actorId: $actorId,
            entityType: 'identity_provider',
            entityId: $provider->id,
            metadata: $metadata,
            summary: $summary,
        );
    }

    private function snapshot(IamIdentityProviders $provider): array
    {
        return Arr::except($provider->getAttributes(), ['client_secret_encrypted']);
    }

    private function requestCorrelationId(): ?string
    {
        $request = request();

        foreach ([
            $request?->attributes?->get('iam.correlation_id'),
            $request?->attributes?->get('correlation_id'),
            $request?->headers?->get('X-Request-Id'),
            $request?->headers?->get('X-Correlation-Id'),
        ] as $candidate) {
            $normalized = trim((string) $candidate);

            if ($normalized !== '') {
                return $normalized;
            }
        }

        return null;
    }
}
