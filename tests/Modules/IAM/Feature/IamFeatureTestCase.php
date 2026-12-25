<?php

namespace Tests\Modules\IAM\Feature;

use App\Modules\IAM\Application\Services\IamMongoLogService;
use App\Modules\IAM\Infrastructure\Eloquent\IamAuditEvents;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Infrastructure\Eloquent\IamSecurityEvents;
use App\Modules\IAM\Infrastructure\Eloquent\IamSessions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Passport\Client as PassportClient;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use MongoDB\Collection as MongoCollection;
use MongoDB\Model\BSONDocument;
use Throwable;
use Tests\TestCase;

abstract class IamFeatureTestCase extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Passport::$validateKeyPermissions = false;
        $this->clearMongoCollections();
    }

    protected function createUser(array $attributes = []): IamUsers
    {
        $user = new IamUsers;
        if (array_key_exists('id', $attributes) && $attributes['id'] !== null) {
            $user->id = (int) $attributes['id'];
        }
        $user->uid = (string) ($attributes['uid'] ?? Str::uuid());
        $user->username = (string) ($attributes['username'] ?? 'user-'.Str::lower(Str::random(8)));
        $user->email = (string) ($attributes['email'] ?? Str::lower(Str::random(8)).'@example.test');
        $user->password_hash = (string) ($attributes['password_hash'] ?? Hash::make('Secret123!'));
        $user->status = (string) ($attributes['status'] ?? 'active');
        $user->user_type = (string) ($attributes['user_type'] ?? 'user');
        $user->is_system = (bool) ($attributes['is_system'] ?? false);
        $user->is_assignable = (bool) ($attributes['is_assignable'] ?? true);
        $user->must_change_password = (bool) ($attributes['must_change_password'] ?? false);

        foreach (['email_verified_at', 'last_login_at', 'locked_at', 'metadata', 'deleted_at'] as $field) {
            if (array_key_exists($field, $attributes)) {
                $user->{$field} = $attributes[$field];
            }
        }

        if (array_key_exists('password_policy_id', $attributes)) {
            $user->id_iam_password_policies = $attributes['password_policy_id'];
        }

        $user->save();

        return $user;
    }

    protected function createClient(array $attributes = []): OAuthClient
    {
        $clientId = (string) ($attributes['client_id'] ?? $attributes['id'] ?? Str::uuid());

        $client = new OAuthClient;
        $client->id = $clientId;
        $client->name = (string) ($attributes['name'] ?? 'Test Client');
        $client->secret = $attributes['client_secret_hash'] ?? $attributes['secret'] ?? null;
        $client->provider = $attributes['provider'] ?? (string) config('iam.passport.user_provider', 'passport_users');
        $client->grant_types = $attributes['grant_types'] ?? ['authorization_code'];
        $client->redirect_uris = $attributes['redirect_uris'] ?? ['https://example.test/callback'];
        $client->revoked = (bool) ($attributes['revoked'] ?? (($attributes['status'] ?? 'active') !== 'active'));

        $client->save();

        return $client;
    }

    protected function createSession(array $attributes = []): IamSessions
    {
        $session = new IamSessions;
        $session->id = (string) ($attributes['id'] ?? Str::uuid());
        $session->id_iam_users = (int) ($attributes['user_id'] ?? $attributes['id_iam_users'] ?? 1);
        $session->id_oauth_clients = $attributes['client_id'] ?? $attributes['id_oauth_clients'] ?? null;
        $session->token_hash = (string) ($attributes['token_hash'] ?? hash('sha256', (string) Str::uuid()));
        $session->guard = (string) ($attributes['guard'] ?? 'api');
        $session->status = (string) ($attributes['status'] ?? 'active');
        $session->ip_address = $attributes['ip_address'] ?? null;
        $session->user_agent = $attributes['user_agent'] ?? null;
        $session->device_name = $attributes['device_name'] ?? null;
        $session->last_activity_at = $attributes['last_activity_at'] ?? now();
        $session->expires_at = $attributes['expires_at'] ?? now()->addHour();
        $session->revoked_at = $attributes['revoked_at'] ?? null;
        $session->correlation_id = $attributes['correlation_id'] ?? null;
        $session->metadata = $attributes['metadata'] ?? null;
        $session->save();

        return $session;
    }

    protected function createAuditEvent(array $attributes = []): IamAuditEvents
    {
        $payload = [
            'event_id' => (string) ($attributes['event_id'] ?? Str::uuid()),
            'correlation_id' => (string) ($attributes['correlation_id'] ?? Str::uuid()),
            'actor' => [
                'id' => $attributes['actor_id'] ?? null,
                'type' => $attributes['actor_type'] ?? 'user',
            ],
            'entity' => [
                'type' => $attributes['entity_type'] ?? null,
                'id' => $attributes['entity_id'] ?? null,
            ],
            'event_type' => (string) ($attributes['event_type'] ?? 'auth'),
            'action' => (string) ($attributes['action'] ?? 'login'),
            'status' => (string) ($attributes['status'] ?? 'success'),
            'summary' => (string) ($attributes['summary'] ?? 'Audit event'),
            'message' => $attributes['message'] ?? null,
            'source' => [
                'ip_address' => $attributes['ip_address'] ?? null,
                'user_agent' => $attributes['user_agent'] ?? null,
            ],
            'metadata' => $attributes['metadata'] ?? [],
            'occurred_at' => $attributes['occurred_at'] ?? now(),
            'created_at' => $attributes['occurred_at'] ?? now(),
            'updated_at' => $attributes['occurred_at'] ?? now(),
        ];

        app(IamMongoLogService::class)->writeAuditDetail($payload);

        return tap(new IamAuditEvents, function (IamAuditEvents $event) use ($payload): void {
            foreach (['event_id', 'correlation_id', 'event_type', 'action', 'status', 'summary', 'message', 'metadata', 'occurred_at', 'created_at', 'updated_at'] as $field) {
                $event->{$field} = $payload[$field];
            }

            $event->actor_id = data_get($payload, 'actor.id');
            $event->actor_type = data_get($payload, 'actor.type');
            $event->entity_type = data_get($payload, 'entity.type');
            $event->entity_id = data_get($payload, 'entity.id');
            $event->ip_address = data_get($payload, 'source.ip_address');
            $event->user_agent = data_get($payload, 'source.user_agent');
        });
    }

    protected function createSecurityEvent(array $attributes = []): IamSecurityEvents
    {
        $payload = [
            'event_id' => (string) ($attributes['event_id'] ?? Str::uuid()),
            'correlation_id' => (string) ($attributes['correlation_id'] ?? Str::uuid()),
            'actor' => [
                'id' => $attributes['actor_id'] ?? null,
                'type' => $attributes['actor_type'] ?? 'user',
            ],
            'entity' => [
                'type' => $attributes['entity_type'] ?? null,
                'id' => $attributes['entity_id'] ?? null,
            ],
            'event_type' => (string) ($attributes['event_type'] ?? 'security'),
            'action' => (string) ($attributes['action'] ?? 'login'),
            'status' => (string) ($attributes['status'] ?? 'success'),
            'summary' => (string) ($attributes['summary'] ?? 'Security event'),
            'message' => $attributes['message'] ?? null,
            'source' => [
                'ip_address' => $attributes['ip_address'] ?? null,
                'user_agent' => $attributes['user_agent'] ?? null,
            ],
            'metadata' => $attributes['metadata'] ?? [],
            'occurred_at' => $attributes['occurred_at'] ?? now(),
            'created_at' => $attributes['occurred_at'] ?? now(),
            'updated_at' => $attributes['occurred_at'] ?? now(),
        ];

        app(IamMongoLogService::class)->writeSecurityEventDetail($payload);

        return tap(new IamSecurityEvents, function (IamSecurityEvents $event) use ($payload): void {
            foreach (['event_id', 'correlation_id', 'event_type', 'action', 'status', 'summary', 'message', 'metadata', 'occurred_at', 'created_at', 'updated_at'] as $field) {
                $event->{$field} = $payload[$field];
            }

            $event->actor_id = data_get($payload, 'actor.id');
            $event->actor_type = data_get($payload, 'actor.type');
            $event->entity_type = data_get($payload, 'entity.type');
            $event->entity_id = data_get($payload, 'entity.id');
            $event->ip_address = data_get($payload, 'source.ip_address');
            $event->user_agent = data_get($payload, 'source.user_agent');
        });
    }

    protected function disablePermissionMiddleware(): void
    {
        $this->withoutMiddleware([EnsurePermission::class]);
    }

    protected function provisionPassportPasswordGrantClient(string $name = 'IAM Test Password Client'): PassportClient
    {
        $client = app(ClientRepository::class)->createPasswordGrantClient(
            $name,
            (string) config('iam.passport.user_provider', config('auth.guards.api.provider', 'users')),
            true
        );

        config([
            'iam.passport.password_client_id' => (string) $client->getKey(),
            'iam.passport.password_client_secret' => $client->plainSecret,
        ]);

        return $client;
    }

    protected function mongoCollectionByKey(string $key): MongoCollection
    {
        return app('db')
            ->connection((string) config('audit.detail_connection', 'mongodb'))
            ->getDatabase()
            ->selectCollection((string) config('audit.collections.'.$key, $key));
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<string, mixed>|null
     */
    protected function latestMongoDocumentByKey(string $key, array $filter = []): ?array
    {
        $document = $this->mongoCollectionByKey($key)->findOne($filter, [
            'sort' => ['ts' => -1, 'created_at' => -1],
        ]);

        return $this->mongoDocumentToArray($document);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function mongoDocumentToArray(mixed $document): ?array
    {
        if (! $document instanceof BSONDocument && ! is_array($document) && ! is_object($document)) {
            return null;
        }

        return json_decode(json_encode($document, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }

    private function clearMongoCollections(): void
    {
        $collections = [
            (string) config('audit.collections.audit_events', 'audit_events'),
            (string) config('audit.collections.security_events', 'security_events'),
            (string) config('audit.collections.activity_logs', 'activity_logs'),
            (string) config('audit.collections.api_request_logs', 'api_request_logs'),
            (string) config('audit.collections.integration_events', 'integration_events'),
            (string) config('audit.collections.job_events', 'job_events'),
            (string) config('audit.collections.login_attempts', 'login_attempts'),
        ];

        try {
            $connection = app('db')->connection((string) config('audit.detail_connection', 'mongodb'));
        } catch (Throwable) {
            return;
        }

        foreach ($collections as $collectionName) {
            try {
                $collection = $connection->getDatabase()->selectCollection($collectionName);

                if ($collection instanceof MongoCollection) {
                    $collection->deleteMany([]);
                }
            } catch (Throwable) {
            }
        }
    }
}
