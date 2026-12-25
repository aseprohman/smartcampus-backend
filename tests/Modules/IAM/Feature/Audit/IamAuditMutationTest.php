<?php

namespace Tests\Modules\IAM\Feature\Audit;

use App\Modules\IAM\Infrastructure\Eloquent\IamAuditEvents;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Passport\Client as PassportClient;
use Laravel\Passport\ClientRepository;
use MongoDB\Client as MongoClient;
use MongoDB\Collection as MongoCollection;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class IamAuditMutationTest extends IamFeatureTestCase
{
    private ?MongoClient $mongoClient = null;

    private string $auditCollection = '';

    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->hasMutationRoutes()) {
            $this->markTestSkipped('Required IAM mutation routes are not registered yet.');
        }

        $prefix = 'zz_feature_audit_'.Str::lower(Str::random(10)).'_';
        $this->auditCollection = $prefix.'audit_events';

        config([
            'audit.queue.connection' => 'sync',
            'audit.detail_connection' => 'mongodb',
            'audit.collections.audit_events' => $this->auditCollection,
        ]);
    }

    protected function tearDown(): void
    {
        if ($this->mongoClient instanceof MongoClient) {
            $this->mongoCollection()->drop();
        }

        parent::tearDown();
    }

    public function test_role_update_records_before_and_after_snapshot(): void
    {
        $actor = $this->createUser([
            'username' => 'audit-role-updater',
            'email' => 'audit-role-updater@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'audit_role_update',
            'name' => 'Audit Role Before',
            'description' => 'Before description',
        ]);
        $this->grantRoutePermission($actor, 'iam.role.update', 'PUT', 'api/iam/roles/{roleId}');

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/roles/{$role->id}", [
            'name' => 'Audit Role After',
            'description' => 'After description',
        ], [
            'X-Request-Id' => '10101010-1010-1010-1010-101010101010',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Audit Role After');

        $document = $this->findAuditDocument('iam.role.updated', (string) $role->id);

        self::assertSame('10101010-1010-1010-1010-101010101010', $document['correlation_id']);
        self::assertSame('Audit Role Before', $document['before']['name']);
        self::assertSame('Before description', $document['before']['description']);
        self::assertSame('Audit Role After', $document['after']['name']);
        self::assertSame('After description', $document['after']['description']);
        self::assertSame('Audit Role Before', $document['metadata']['changes']['name']['before']);
        self::assertSame('Audit Role After', $document['metadata']['changes']['name']['after']);
    }

    public function test_role_permissions_replace_records_before_and_after_snapshot(): void
    {
        $actor = $this->createUser([
            'username' => 'audit-role-permission-editor',
            'email' => 'audit-role-permission-editor@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'audit_role_permissions',
            'name' => 'Audit Role Permissions',
        ]);
        $beforePermission = $this->createPermission([
            'code' => 'iam.audit.before',
            'name' => 'Audit Before',
        ]);
        $afterPermission = $this->createPermission([
            'code' => 'iam.audit.after',
            'name' => 'Audit After',
        ]);

        $pivot = new IamRolePermissions;
        $pivot->role_id = (string) $role->id;
        $pivot->permission_id = (string) $beforePermission->id;
        $pivot->save();

        $this->grantRoutePermission($actor, 'iam.role.permissions.replace', 'PUT', 'api/iam/roles/{roleId}/permissions');

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/roles/{$role->id}/permissions", [
            'permission_ids' => [(string) $afterPermission->id],
        ], [
            'X-Request-Id' => '20202020-2020-2020-2020-202020202020',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $document = $this->findAuditDocument('iam.role.permissions.replaced', (string) $role->id);

        self::assertSame('20202020-2020-2020-2020-202020202020', $document['correlation_id']);
        self::assertSame('iam.audit.before', $document['before']['permissions'][0]['code']);
        self::assertSame('iam.audit.after', $document['after']['permissions'][0]['code']);
        self::assertSame('iam.audit.before', $document['metadata']['changes']['permissions']['before'][0]['code']);
        self::assertSame('iam.audit.after', $document['metadata']['changes']['permissions']['after'][0]['code']);
    }

    public function test_oauth_client_update_redacts_secret_fields_from_audit_payload(): void
    {
        $actor = $this->createUser([
            'username' => 'audit-oauth-updater',
            'email' => 'audit-oauth-updater@example.test',
        ]);
        $managed = $this->createManagedOAuthClient([
            'name' => 'Audit OAuth Before',
            'description' => 'OAuth before description',
        ]);
        $this->grantRoutePermission($actor, 'iam.oauth_client.update', 'PUT', 'api/iam/oauth-clients/{id}');

        $response = $this->actingAs($actor, 'api')->putJson("/api/iam/oauth-clients/{$managed['client']->id}", [
            'name' => 'Audit OAuth After',
            'description' => 'OAuth after description',
            'type' => 'confidential',
            'grant_types' => ['authorization_code', 'refresh_token'],
            'redirect_uris' => ['https://example.test/callback'],
            'allowed_origins' => ['https://example.test'],
        ], [
            'X-Request-Id' => '30303030-3030-3030-3030-303030303030',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Audit OAuth After');

        $document = $this->findAuditDocument('iam.oauth_client.updated', (string) $managed['client']->id);
        $serialized = json_encode($document, JSON_THROW_ON_ERROR);

        self::assertSame('30303030-3030-3030-3030-303030303030', $document['correlation_id']);
        self::assertSame('Audit OAuth Before', $document['before']['name']);
        self::assertSame('Audit OAuth After', $document['after']['name']);
        self::assertArrayNotHasKey('client_secret_hash', $document['before']);
        self::assertArrayNotHasKey('client_secret_hash', $document['after']);
        self::assertStringNotContainsString('top-secret-client', $serialized);
    }

    public function test_mutation_audit_entries_include_correlation_id(): void
    {
        $actor = $this->createUser([
            'username' => 'audit-correlation-updater',
            'email' => 'audit-correlation-updater@example.test',
        ]);
        $role = $this->createRole([
            'code' => 'audit_correlation_role',
            'name' => 'Audit Correlation Role',
        ]);
        $this->grantRoutePermission($actor, 'iam.role.update', 'PUT', 'api/iam/roles/{roleId}');

        $this->actingAs($actor, 'api')->putJson("/api/iam/roles/{$role->id}", [
            'description' => 'Correlation test',
        ], [
            'X-Request-Id' => '40404040-4040-4040-4040-404040404040',
        ])->assertOk();

        $event = IamAuditEvents::query()
            ->where('action', 'iam.role.updated')
            ->where('entity_id', (string) $role->id)
            ->latest('created_at')
            ->firstOrFail();
        $document = $this->findAuditDocument('iam.role.updated', (string) $role->id);

        self::assertSame('40404040-4040-4040-4040-404040404040', $event->correlation_id);
        self::assertSame('40404040-4040-4040-4040-404040404040', $document['correlation_id']);
    }

    private function hasMutationRoutes(): bool
    {
        $expected = [
            ['PUT', 'api/iam/roles/{roleId}'],
            ['PUT', 'api/iam/roles/{roleId}/permissions'],
            ['PUT', 'api/iam/oauth-clients/{id}'],
        ];

        foreach ($expected as [$method, $uri]) {
            if (! $this->routeExists($method, $uri)) {
                return false;
            }
        }

        return true;
    }

    private function routeExists(string $method, string $uri): bool
    {
        foreach (app('router')->getRoutes()->getRoutes() as $route) {
            if (! $route instanceof LaravelRoute) {
                continue;
            }

            if ($route->uri() !== $uri) {
                continue;
            }

            if (in_array($method, $route->methods(), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function findAuditDocument(string $action, string $entityId): array
    {
        $document = $this->mongoCollection()->findOne([
            'action' => $action,
            'entity.id' => $entityId,
        ], [
            'sort' => ['created_at' => -1],
        ]);

        self::assertNotNull($document, sprintf('Audit document for action [%s] and entity [%s] was not written.', $action, $entityId));

        /** @var array<string, mixed> $payload */
        $payload = json_decode(json_encode($document, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        return $payload;
    }

    private function mongoCollection(): MongoCollection
    {
        if (! $this->mongoClient instanceof MongoClient) {
            $connection = config('database.connections.mongodb');

            $dsn = $connection['dsn'] ?? null;
            if (is_string($dsn) && $dsn !== '') {
                $this->mongoClient = new MongoClient($dsn);
            } else {
                $options = [];
                if (! empty($connection['username'])) {
                    $options['username'] = $connection['username'];
                }
                if (! empty($connection['password'])) {
                    $options['password'] = $connection['password'];
                }
                if (! empty($connection['options']) && is_array($connection['options'])) {
                    $options = array_merge($options, $connection['options']);
                }

                $this->mongoClient = new MongoClient(sprintf(
                    'mongodb://%s:%s',
                    $connection['host'] ?? '127.0.0.1',
                    $connection['port'] ?? 27017,
                ), $options);
            }
        }

        return $this->mongoClient
            ->selectDatabase((string) config('database.connections.mongodb.database'))
            ->selectCollection($this->auditCollection);
    }

    private function createRole(array $attributes = []): IamRoles
    {
        $role = new IamRoles;
        if (array_key_exists('id', $attributes) && is_numeric((string) $attributes['id'])) {
            $role->id = (int) $attributes['id'];
        }
        $role->code = (string) ($attributes['code'] ?? 'role-'.Str::lower(Str::random(8)));
        $role->name = (string) ($attributes['name'] ?? 'Role');
        $role->description = $attributes['description'] ?? null;
        $role->status = (string) ($attributes['status'] ?? 'active');
        $role->is_system = (bool) ($attributes['is_system'] ?? false);
        $role->is_assignable = (bool) ($attributes['is_assignable'] ?? true);
        $role->metadata = $attributes['metadata'] ?? [];
        $role->save();

        return $role;
    }

    private function createPermission(array $attributes = []): IamPermissions
    {
        $code = (string) ($attributes['code'] ?? 'permission-'.Str::lower(Str::random(8)));
        $segments = array_values(array_filter(explode('.', $code), static fn (string $segment): bool => $segment !== ''));
        $permission = new IamPermissions;
        if (array_key_exists('id', $attributes) && is_numeric((string) $attributes['id'])) {
            $permission->id = (int) $attributes['id'];
        }
        $permission->code = $code;
        $permission->name = (string) ($attributes['name'] ?? 'Permission');
        $permission->description = $attributes['description'] ?? null;
        $permission->module = (string) ($attributes['module'] ?? ($segments[0] ?? 'iam'));
        $permission->category = (string) ($attributes['category'] ?? ($segments[1] ?? 'management'));
        $permission->status = (string) ($attributes['status'] ?? 'active');
        $permission->is_system = (bool) ($attributes['is_system'] ?? false);
        $permission->is_assignable = (bool) ($attributes['is_assignable'] ?? true);
        $permission->metadata = $attributes['metadata'] ?? [];
        $permission->save();

        $this->ensureRoutePermissionExists($code, 'TEST', '__tests__/permissions/'.str_replace('.', '/', $code), (string) $permission->id);

        return $permission;
    }

    private function grantRoutePermission(IamUsers $actor, string $permissionCode, string $method, string $uriPattern): void
    {
        $permission = IamPermissions::query()->where('code', $permissionCode)->first();

        if (! $permission instanceof IamPermissions) {
            $permission = $this->createPermission([
                'code' => $permissionCode,
                'name' => Str::headline(str_replace('.', ' ', $permissionCode)),
            ]);
        }

        $this->ensureRoutePermissionExists($permissionCode, $method, $uriPattern, (string) $permission->id);

        $role = $this->createRole([
            'code' => 'role-'.Str::lower(Str::random(8)),
            'name' => 'Route Permission Role',
        ]);

        $rolePermission = new IamRolePermissions;
        $rolePermission->role_id = (string) $role->id;
        $rolePermission->permission_id = (string) $permission->id;
        $rolePermission->save();

        $userRole = new IamUserRoles;
        $userRole->user_id = (string) $actor->id;
        $userRole->role_id = (string) $role->id;
        $userRole->save();
    }

    private function ensureRoutePermissionExists(string $permissionCode, string $method, string $uriPattern, ?string $permissionId = null): void
    {
        $routePermission = IamRoutesPermissions::query()
            ->where('method', strtoupper($method))
            ->where('uri_pattern', $uriPattern)
            ->first();

        if ($routePermission !== null) {
            $routePermission->permission_id = $permissionId ?? $routePermission->permission_id;
            $routePermission->save();

            return;
        }

        $routePermission = new IamRoutesPermissions;
        $routePermission->method = strtoupper($method);
        $routePermission->uri_pattern = $uriPattern;
        $routePermission->permission_id = $permissionId;
        $routePermission->save();
    }

    /**
     * @return array{client: OAuthClient, passport_client: PassportClient, client_secret: string}
     */
    private function createManagedOAuthClient(array $attributes = []): array
    {
        $passportClient = app(ClientRepository::class)->createAuthorizationCodeGrantClient(
            $attributes['name'] ?? 'Managed OAuth Client',
            ['https://example.test/callback'],
            true
        );

        $client = new OAuthClient;
        $client->id = (string) $passportClient->getKey();
        $client->client_id = (string) $passportClient->getKey();
        $client->name = (string) ($attributes['name'] ?? 'Managed OAuth Client');
        $client->description = $attributes['description'] ?? null;
        $client->type = (string) ($attributes['type'] ?? 'confidential');
        $client->status = (string) ($attributes['status'] ?? 'active');
        $client->client_secret_hash = Hash::make($attributes['client_secret'] ?? 'top-secret-client');
        $client->grant_types = $attributes['grant_types'] ?? ['authorization_code', 'refresh_token'];
        $client->redirect_uris = $attributes['redirect_uris'] ?? ['https://example.test/callback'];
        $client->allowed_origins = $attributes['allowed_origins'] ?? ['https://example.test'];
        $client->scopes = $attributes['scopes'] ?? ['iam.read'];
        $client->pkce_required = (bool) ($attributes['pkce_required'] ?? true);
        $client->metadata = $attributes['metadata'] ?? ['owner' => 'audit-test'];
        $client->save();

        return [
            'client' => $client,
            'passport_client' => $passportClient,
            'client_secret' => $attributes['client_secret'] ?? 'top-secret-client',
        ];
    }
}
