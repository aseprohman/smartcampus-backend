<?php

namespace App\Modules\IAM\Application\Services;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\CreateOAuthClientData;
use App\Modules\IAM\Application\DTO\UpdateOAuthClientData;
use App\Modules\IAM\Domain\Contracts\OAuthClientRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\AuthCode as PassportAuthCode;
use Laravel\Passport\Client as PassportClient;
use Laravel\Passport\ClientRepository as PassportClientRepository;
use Laravel\Passport\Passport;
use Laravel\Passport\RefreshToken as PassportRefreshToken;
use Laravel\Passport\Token as PassportToken;

final class OAuthClientService
{
    private const DEFAULT_GRANT_TYPES = ['authorization_code'];

    private const ALLOWED_GRANT_TYPES = [
        'authorization_code',
        'client_credentials',
        'password',
        'refresh_token',
        'urn:ietf:params:oauth:grant-type:device_code',
        'urn:ietf:params:oauth:grant-type:jwt-bearer',
    ];

    private const PUBLIC_CLIENT_TYPES = [
        'public',
        'spa',
        'native',
        'mobile',
        'browser',
    ];

    public function __construct(
        private readonly OAuthClientRepositoryInterface $oauthClientRepository,
        private readonly TransactionManagerInterface $transactions,
        private readonly IamAuditLoggerService $auditLogger,
        private readonly SecurityEventService $securityEventService,
        private readonly PassportClientRepository $passportClients,
        private readonly SystemRecordGuardService $systemRecords,
    ) {}

    /**
     * @return array{client: OAuthClient, client_secret: string}
     */
    public function create(CreateOAuthClientData $data, ?string $actorId = null): array
    {
        return $this->transactions->run(function () use ($data, $actorId): array {
            $type = $this->normalizeType($data->type);
            $grantTypes = $this->normalizeGrantTypes($data->grantTypes, true, $type);
            $redirectUris = $this->normalizeStringArray($data->redirectUris);
            $passportClient = $this->createPassportClient($data->name, $grantTypes, $redirectUris, $type);
            $clientSecret = (string) $passportClient->plainSecret;
            $client = OAuthClient::query()->findOrFail((string) $passportClient->getKey());
            $this->syncPassportClient($passportClient, $client, $grantTypes, $redirectUris, $type, false);
            $this->writeMutationHooks(
                action: 'iam.oauth_client.created',
                actorId: $actorId,
                client: $client,
                metadata: [
                    'client_id' => $client->id,
                    'type' => $type,
                    'pkce_required' => $this->enforcePkcePolicy($type, $data->pkceRequired),
                    'scopes' => $this->normalizeStringArray($data->scopes),
                ],
                summary: 'OAuth client created',
            );

            return [
                'client' => $client,
                'client_secret' => $clientSecret,
            ];
        });
    }

    public function activate(OAuthClient $client, ?string $actorId = null, ?string $reason = null): OAuthClient
    {
        return $this->transactions->run(function () use ($client, $actorId, $reason): OAuthClient {
            $this->systemRecords->assertCanUpdate($client, 'oauth_client');
            $before = $this->snapshot($client);

            $passportClient = $this->findPassportClient($client);
            $this->syncPassportClient(
                $passportClient,
                $client,
                $this->normalizeStringArray((array) ($client->grant_types ?? [])),
                $this->normalizeStringArray((array) ($client->redirect_uris ?? [])),
                (string) $client->type,
                false
            );
            $client->refresh();

            $this->writeMutationHooks(
                action: 'iam.oauth_client.activated',
                actorId: $actorId,
                client: $client,
                metadata: [
                    'client_id' => $client->id,
                    'reason' => $reason,
                ],
                before: $before,
                summary: 'OAuth client activated',
            );

            return $client;
        });
    }

    public function deactivate(OAuthClient $client, ?string $actorId = null, ?string $reason = null): OAuthClient
    {
        return $this->transactions->run(function () use ($client, $actorId, $reason): OAuthClient {
            $this->systemRecords->assertCanUpdate($client, 'oauth_client');
            $before = $this->snapshot($client);
            $passportClient = $this->findPassportClient($client);
            $timestamp = now();

            $this->syncPassportClient(
                $passportClient,
                $client,
                $this->normalizeStringArray((array) ($client->grant_types ?? [])),
                $this->normalizeStringArray((array) ($client->redirect_uris ?? [])),
                (string) $client->type,
                true
            );
            $client->refresh();
            $this->revokeRuntimeArtifacts($client, $timestamp, 'deactivated');

            $this->writeMutationHooks(
                action: 'iam.oauth_client.deactivated',
                actorId: $actorId,
                client: $client,
                metadata: [
                    'client_id' => $client->id,
                    'reason' => $reason,
                ],
                before: $before,
                summary: 'OAuth client deactivated',
            );

            return $client;
        });
    }

    public function revoke(OAuthClient $client, ?string $actorId = null, ?string $reason = null): OAuthClient
    {
        return $this->transactions->run(function () use ($client, $actorId, $reason): OAuthClient {
            $this->systemRecords->assertCanUpdate($client, 'oauth_client');
            $before = $this->snapshot($client);
            $passportClient = $this->findPassportClient($client);
            $timestamp = now();

            $this->syncPassportClient(
                $passportClient,
                $client,
                $this->normalizeStringArray((array) ($client->grant_types ?? [])),
                $this->normalizeStringArray((array) ($client->redirect_uris ?? [])),
                (string) $client->type,
                true
            );
            $client->refresh();
            $this->revokeRuntimeArtifacts($client, $timestamp, 'revoked');

            $this->writeMutationHooks(
                action: 'iam.oauth_client.revoked',
                actorId: $actorId,
                client: $client,
                metadata: [
                    'client_id' => $client->id,
                    'reason' => $reason,
                ],
                before: $before,
                summary: 'OAuth client revoked',
            );

            return $client;
        });
    }

    public function delete(OAuthClient $client, ?string $actorId = null, ?string $reason = null): OAuthClient
    {
        return $this->transactions->run(function () use ($client, $actorId, $reason): OAuthClient {
            $this->systemRecords->assertCanDelete($client, 'oauth_client');
            $before = $this->snapshot($client);
            $passportClient = $this->findPassportClient($client);
            $timestamp = now();

            $passportClient->forceFill(['revoked' => true])->save();
            $client->refresh();
            $this->revokeRuntimeArtifacts($client, $timestamp, 'deleted');

            $this->writeMutationHooks(
                action: 'iam.oauth_client.deleted',
                actorId: $actorId,
                client: $client,
                metadata: [
                    'client_id' => $client->id,
                    'reason' => $reason,
                ],
                before: $before,
                summary: 'OAuth client soft deleted',
            );

            return $client;
        });
    }

    public function restore(OAuthClient $client, ?string $actorId = null, ?string $reason = null): OAuthClient
    {
        return $this->transactions->run(function () use ($client, $actorId, $reason): OAuthClient {
            $this->systemRecords->assertCanUpdate($client, 'oauth_client');
            $before = $this->snapshot($client);
            $passportClient = $this->findPassportClient($client);

            $this->syncPassportClient(
                $passportClient,
                $client,
                $this->normalizeStringArray((array) ($client->grant_types ?? [])),
                $this->normalizeStringArray((array) ($client->redirect_uris ?? [])),
                (string) $client->type,
                false
            );
            $client->refresh();

            $this->writeMutationHooks(
                action: 'iam.oauth_client.restored',
                actorId: $actorId,
                client: $client,
                metadata: [
                    'client_id' => $client->id,
                    'reason' => $reason,
                ],
                before: $before,
                summary: 'OAuth client restored',
            );

            return $client;
        });
    }

    public function update(OAuthClient $client, UpdateOAuthClientData $data, ?string $actorId = null): OAuthClient
    {
        return $this->transactions->run(function () use ($client, $data, $actorId): OAuthClient {
            $this->systemRecords->assertCanUpdate($client, 'oauth_client');
            $before = $this->snapshot($client);
            $passportClient = $this->findPassportClient($client);

            if ($data->name !== null) {
                $client->name = $data->name;
            }

            if ($data->name !== null) {
                $client->name = $data->name;
            }

            $type = $data->type !== null ? $this->normalizeType($data->type) : (string) $client->type;
            $grantTypes = $data->grantTypes !== null
                ? $this->normalizeGrantTypes($data->grantTypes, false, $type)
                : $this->normalizeStringArray((array) ($client->grant_types ?? []));
            $redirectUris = $data->redirectUris !== null
                ? $this->normalizeStringArray($data->redirectUris)
                : $this->normalizeStringArray((array) ($client->redirect_uris ?? []));
            $revoked = $data->status !== null
                ? $this->normalizeStatus($data->status, (string) $client->status) !== 'active'
                : (bool) $client->revoked;

            $this->syncPassportClient($passportClient, $client, $grantTypes, $redirectUris, $type, $revoked);
            $client->refresh();

            $this->writeMutationHooks(
                action: 'iam.oauth_client.updated',
                actorId: $actorId,
                client: $client,
                metadata: [
                    'client_id' => $client->id,
                    'type' => $type,
                    'pkce_required' => $this->enforcePkcePolicy($type, (bool) ($data->pkceRequired ?? false)),
                    'scopes' => $data->scopes !== null ? $this->normalizeStringArray($data->scopes) : [],
                    'changed' => array_keys(array_diff_assoc($client->getAttributes(), $before)),
                ],
                before: $before,
                summary: 'OAuth client updated',
            );

            return $client;
        });
    }

    /**
     * @return array{client: OAuthClient, client_secret: string}
     */
    public function rotateSecret(OAuthClient $client, ?string $actorId = null): array
    {
        return $this->transactions->run(function () use ($client, $actorId): array {
            $this->systemRecords->assertCanUpdate($client, 'oauth_client');

            if ($this->isPublicClient((string) $client->type)) {
                throw ValidationException::withMessages([
                    'client' => ['Public OAuth clients do not use a client secret.'],
                ]);
            }

            $before = $this->snapshot($client);
            $passportClient = $this->findPassportClient($client);
            $this->passportClients->regenerateSecret($passportClient);
            $passportClient->refresh();
            $clientSecret = (string) ($passportClient->plainSecret ?? '');
            $client->refresh();

            $this->writeMutationHooks(
                action: 'iam.oauth_client.secret_rotated',
                actorId: $actorId,
                client: $client,
                metadata: [
                    'client_id' => $client->id,
                ],
                before: $before,
                summary: 'OAuth client secret rotated',
            );

            return [
                'client' => $client,
                'client_secret' => $clientSecret,
            ];
        });
    }

    private function normalizeType(?string $type): string
    {
        return strtolower(trim((string) ($type ?? '')));
    }

    private function normalizeStatus(?string $status, string $default): string
    {
        $candidate = strtolower(trim((string) ($status ?? '')));

        return $candidate !== '' ? $candidate : $default;
    }

    private function normalizeGrantTypes(array $grantTypes, bool $isCreate, string $clientType): array
    {
        $normalized = [];

        foreach ($grantTypes as $grantType) {
            $candidate = strtolower(trim((string) $grantType));

            if ($candidate === '') {
                continue;
            }

            if (! in_array($candidate, self::ALLOWED_GRANT_TYPES, true)) {
                throw ValidationException::withMessages([
                    'grant_types' => ["Unsupported OAuth grant type: {$candidate}."],
                ]);
            }

            $normalized[$candidate] = true;
        }

        $grantTypes = array_keys($normalized);

        if ($grantTypes === []) {
            if (! $isCreate) {
                throw ValidationException::withMessages([
                    'grant_types' => ['At least one OAuth grant type is required on update.'],
                ]);
            }

            $grantTypes = self::DEFAULT_GRANT_TYPES;
        }

        if ($this->isPublicClient($clientType)) {
            $disallowed = array_diff($grantTypes, ['authorization_code', 'refresh_token']);

            if ($disallowed !== []) {
                throw ValidationException::withMessages([
                    'grant_types' => ['Public OAuth clients can only use authorization_code and refresh_token grants.'],
                ]);
            }

            if (! in_array('authorization_code', $grantTypes, true)) {
                $grantTypes[] = 'authorization_code';
            }
        }

        sort($grantTypes);

        return array_values(array_unique($grantTypes));
    }

    private function enforcePkcePolicy(string $clientType, bool $pkceRequired): bool
    {
        return $this->isPublicClient($clientType) ? true : $pkceRequired;
    }

    private function isPublicClient(string $clientType): bool
    {
        $clientType = strtolower(trim($clientType));

        return $clientType !== '' && (
            in_array($clientType, self::PUBLIC_CLIENT_TYPES, true)
            || Str::contains($clientType, 'public')
        );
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

    private function createPassportClient(string $name, array $grantTypes, array $redirectUris, string $clientType): PassportClient
    {
        $provider = $this->resolvePassportUserProvider();
        $confidential = ! $this->isPublicClient($clientType);

        return match (true) {
            in_array('password', $grantTypes, true) => $this->passportClients->createPasswordGrantClient($name, $provider, $confidential),
            in_array('client_credentials', $grantTypes, true) => $this->passportClients->createClientCredentialsGrantClient($name),
            in_array('authorization_code', $grantTypes, true) => $this->passportClients->createAuthorizationCodeGrantClient($name, $redirectUris, $confidential),
            default => Passport::client()->newQuery()->forceCreate([
                'name' => $name,
                'secret' => $confidential ? Str::random(40) : null,
                'provider' => $provider,
                'revoked' => false,
                'redirect_uris' => $redirectUris,
                'grant_types' => $grantTypes,
            ]),
        };
    }

    private function findPassportClient(OAuthClient $client): PassportClient
    {
        $passportClient = Passport::client()->newQuery()->find($client->id);

        if ($passportClient instanceof PassportClient) {
            return $passportClient;
        }

        throw ValidationException::withMessages([
            'client' => ['Passport OAuth client not found for this IAM client.'],
        ]);
    }

    private function syncPassportClient(
        PassportClient $passportClient,
        OAuthClient $client,
        array $grantTypes,
        array $redirectUris,
        string $clientType,
        bool $revoked,
    ): void
    {
        $passportClient->forceFill([
            'name' => $client->name,
            'provider' => $this->resolvePassportUserProvider(),
            'revoked' => $revoked,
            'redirect_uris' => $this->normalizeStringArray($redirectUris),
            'grant_types' => $this->normalizeStringArray($grantTypes),
        ]);

        if ($this->isPublicClient($clientType)) {
            $passportClient->secret = null;
        }

        $passportClient->save();
    }

    private function revokeRuntimeArtifacts(OAuthClient $client, \DateTimeInterface $timestamp, string $reason): void
    {
        PassportAuthCode::query()
            ->where('client_id', $client->getKey())
            ->where('revoked', false)
            ->update(['revoked' => true]);

        $accessTokenIds = PassportToken::query()
            ->where('client_id', $client->getKey())
            ->where('revoked', false)
            ->pluck('id')
            ->map(static fn (mixed $id): string => (string) $id)
            ->all();

        if ($accessTokenIds !== []) {
            PassportToken::query()
                ->whereIn('id', $accessTokenIds)
                ->update(['revoked' => true]);

            PassportRefreshToken::query()
                ->whereIn('access_token_id', $accessTokenIds)
                ->where('revoked', false)
                ->update(['revoked' => true]);
        }

        $client->sessions()
            ->whereNull('revoked_at')
            ->update([
                'status' => 'revoked',
                'revoked_at' => $timestamp,
                'updated_at' => $timestamp,
                'metadata' => DB::raw("coalesce(metadata, '{}'::jsonb) || jsonb_build_object('revoked_reason', '".str_replace("'", "''", $reason)."')"),
            ]);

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

    private function writeMutationHooks(
        string $action,
        ?string $actorId,
        OAuthClient $client,
        array $metadata = [],
        ?array $before = null,
        ?string $summary = null,
    ): void {
        $after = $this->snapshot($client);

        $this->auditLogger->log(
            action: $action,
            actorId: $actorId,
            entityType: 'oauth_client',
            entityId: $client->id,
            before: $before,
            after: $after,
            metadata: $metadata,
            summary: $summary,
        );

        $this->securityEventService->log(
            eventType: 'oauth_client',
            action: $action,
            actorId: $actorId,
            entityType: 'oauth_client',
            entityId: $client->id,
            metadata: $metadata,
            summary: $summary,
        );
    }

    private function snapshot(OAuthClient $client): array
    {
        return [
            'id' => (string) $client->id,
            'client_id' => (string) $client->id,
            'name' => (string) $client->name,
            'type' => (string) $client->type,
            'status' => (string) $client->status,
            'provider' => $client->provider,
            'grant_types' => $this->normalizeStringArray((array) ($client->grant_types ?? [])),
            'redirect_uris' => $this->normalizeStringArray((array) ($client->redirect_uris ?? [])),
            'revoked' => (bool) $client->revoked,
            'created_at' => $client->created_at?->toISOString(),
            'updated_at' => $client->updated_at?->toISOString(),
        ];
    }
}
