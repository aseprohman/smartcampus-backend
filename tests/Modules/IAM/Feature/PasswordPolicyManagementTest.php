<?php

namespace Tests\Modules\IAM\Feature;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Infrastructure\Eloquent\IamAuditEvents;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;

final class PasswordPolicyManagementTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->hasPasswordPolicyManagementRoutes()) {
            $this->markTestSkipped('Password policy CRUD/lifecycle routes are not registered yet.');
        }
    }

    public function test_create_password_policy_persists_row_and_writes_audit_event(): void
    {
        $actor = $this->createUser([
            'username' => 'policy-creator',
            'email' => 'policy-creator@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.password_policy.store', 'POST', 'api/iam/password-policies');
        $auditCountBefore = IamAuditEvents::query()->count();

        $response = $this->actingAs($actor, 'api')->postJson('/api/iam/password-policies', [
            'code' => ' CAMPUS.CREATE ',
            'name' => 'Campus Create Policy',
            'description' => 'Policy for create flow',
            'min_length' => 10,
            'max_length' => 32,
            'require_uppercase' => true,
            'require_lowercase' => true,
            'require_numbers' => true,
            'require_symbols' => false,
            'password_history_count' => 5,
            'min_age_days' => 0,
            'max_age_days' => 90,
            'lockout_attempts' => 5,
            'lockout_duration_minutes' => 15,
            'status' => 'active',
            'is_default' => false,
            'metadata' => [
                'channel' => 'web',
            ],
        ], [
            'X-Request-Id' => '71717171-7171-7171-7171-717171717171',
        ]);

        self::assertContains($response->getStatusCode(), [200, 201]);
        $response->assertJsonPath('success', true)
            ->assertJsonPath('data.code', 'campus.create')
            ->assertJsonPath('data.name', 'Campus Create Policy');

        $policyId = (string) $response->json('data.id');
        self::assertNotSame('', $policyId);

        $policy = IamPasswordPolicies::query()->findOrFail($policyId);
        self::assertSame('campus.create', $policy->code);
        self::assertSame('Campus Create Policy', $policy->name);
        self::assertSame(10, $policy->min_length);
        self::assertSame(32, $policy->max_length);
        self::assertSame($auditCountBefore + 1, IamAuditEvents::query()->count());

        $latestAudit = IamAuditEvents::query()->latest('created_at')->firstOrFail();
        self::assertSame((string) $actor->id, (string) $latestAudit->actor_id);
        self::assertSame((string) $policy->id, (string) $latestAudit->entity_id);
    }

    public function test_update_password_policy_and_list_detail_endpoints_return_latest_state(): void
    {
        $actor = $this->createUser([
            'username' => 'policy-editor',
            'email' => 'policy-editor@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.password_policy.index', 'GET', 'api/iam/password-policies');
        $this->grantRoutePermission($actor, 'iam.password_policy.show', 'GET', 'api/iam/password-policies/{passwordPolicyId}');
        $this->grantRoutePermission($actor, 'iam.password_policy.update', 'PUT', 'api/iam/password-policies/{passwordPolicyId}');
        $policy = $this->createPasswordPolicy([
            'code' => 'campus.update',
            'name' => 'Campus Update Policy',
            'status' => 'inactive',
        ]);

        $this->actingAs($actor, 'api')->putJson("/api/iam/password-policies/{$policy->id}", [
            'name' => 'Campus Updated Policy',
            'status' => 'active',
            'require_symbols' => true,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $policy->id);

        $policy->refresh();
        self::assertSame('Campus Updated Policy', $policy->name);
        self::assertSame('active', $policy->status);
        self::assertTrue((bool) $policy->require_symbols);

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/password-policies?per_page=100')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment([
                'id' => $policy->id,
                'code' => 'campus.update',
                'name' => 'Campus Updated Policy',
            ]);

        $this->actingAs($actor, 'api')
            ->getJson("/api/iam/password-policies/{$policy->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $policy->id)
            ->assertJsonPath('data.name', 'Campus Updated Policy');
    }

    public function test_set_default_unsets_previous_default_policy(): void
    {
        $actor = $this->createUser([
            'username' => 'policy-default',
            'email' => 'policy-default@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.password_policy.set_default', 'POST', 'api/iam/password-policies/{passwordPolicyId}/set-default');
        $currentDefault = $this->createPasswordPolicy([
            'code' => 'campus.default.old',
            'name' => 'Old Default',
            'status' => 'active',
            'is_default' => true,
        ]);
        $nextDefault = $this->createPasswordPolicy([
            'code' => 'campus.default.new',
            'name' => 'New Default',
            'status' => 'active',
            'is_default' => false,
        ]);

        $this->actingAs($actor, 'api')
            ->postJson("/api/iam/password-policies/{$nextDefault->id}/set-default")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $nextDefault->id);

        $currentDefault->refresh();
        $nextDefault->refresh();

        self::assertFalse((bool) $currentDefault->is_default);
        self::assertTrue((bool) $nextDefault->is_default);
    }

    public function test_cannot_delete_current_default_password_policy(): void
    {
        $actor = $this->createUser([
            'username' => 'policy-delete-default',
            'email' => 'policy-delete-default@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.password_policy.destroy', 'DELETE', 'api/iam/password-policies/{passwordPolicyId}');
        $policy = $this->createPasswordPolicy([
            'code' => 'campus.default.protected',
            'name' => 'Protected Default',
            'status' => 'active',
            'is_default' => true,
        ]);

        $response = $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/password-policies/{$policy->id}");

        self::assertContains($response->getStatusCode(), [403, 409, 422]);
        $response->assertJsonPath('success', false);

        $policy->refresh();
        self::assertNull($policy->deleted_at);
    }

    public function test_cannot_deactivate_current_default_password_policy(): void
    {
        $actor = $this->createUser([
            'username' => 'policy-deactivate-default',
            'email' => 'policy-deactivate-default@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.password_policy.deactivate', 'POST', 'api/iam/password-policies/{passwordPolicyId}/deactivate');
        $policy = $this->createPasswordPolicy([
            'code' => 'campus.default.active',
            'name' => 'Active Default',
            'status' => 'active',
            'is_default' => true,
        ]);

        $response = $this->actingAs($actor, 'api')
            ->postJson("/api/iam/password-policies/{$policy->id}/deactivate");

        self::assertContains($response->getStatusCode(), [403, 409, 422]);
        $response->assertJsonPath('success', false);

        $policy->refresh();
        self::assertSame('active', $policy->status);
        self::assertTrue((bool) $policy->is_default);
    }

    public function test_cannot_delete_password_policy_assigned_to_active_user(): void
    {
        $actor = $this->createUser([
            'username' => 'policy-delete-assigned',
            'email' => 'policy-delete-assigned@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.password_policy.destroy', 'DELETE', 'api/iam/password-policies/{passwordPolicyId}');
        $policy = $this->createPasswordPolicy([
            'code' => 'campus.assigned',
            'name' => 'Assigned Policy',
            'status' => 'active',
            'is_default' => false,
        ]);
        $this->createUser([
            'username' => 'assigned-user',
            'email' => 'assigned-user@example.test',
            'password_policy_id' => $policy->id,
        ]);

        $response = $this->actingAs($actor, 'api')
            ->deleteJson("/api/iam/password-policies/{$policy->id}");

        self::assertContains($response->getStatusCode(), [403, 409, 422]);
        $response->assertJsonPath('success', false);

        $policy->refresh();
        self::assertNull($policy->deleted_at);
    }

    public function test_password_policy_validation_failure_returns_standard_validation_error(): void
    {
        $actor = $this->createUser([
            'username' => 'policy-validator',
            'email' => 'policy-validator@example.test',
        ]);
        $this->grantRoutePermission($actor, 'iam.password_policy.store', 'POST', 'api/iam/password-policies');

        $response = $this->actingAs($actor, 'api')->postJson('/api/iam/password-policies', [
            'code' => 'INVALID CODE',
            'name' => 'Invalid Policy',
            'min_length' => 8,
            'created_by' => 'should-not-pass',
            'status' => 'archived',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::VALIDATION_ERROR->value);

        self::assertTrue(
            $response->json('errors.code.0') !== null
            || $response->json('errors.created_by.0') !== null
            || $response->json('errors.status.0') !== null
        );
    }

    public function test_password_policy_management_requires_permission(): void
    {
        $actor = $this->createUser([
            'username' => 'policy-no-permission',
            'email' => 'policy-no-permission@example.test',
        ]);
        $this->ensureRoutePermissionExists('iam.password_policy.store', 'POST', 'api/iam/password-policies');

        $response = $this->actingAs($actor, 'api')->postJson('/api/iam/password-policies', [
            'code' => 'campus.denied',
            'name' => 'Denied Policy',
            'min_length' => 8,
        ]);

        $response->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);
    }

    private function hasPasswordPolicyManagementRoutes(): bool
    {
        $expected = [
            ['GET', 'api/iam/password-policies'],
            ['GET', 'api/iam/password-policies/{passwordPolicyId}'],
            ['POST', 'api/iam/password-policies'],
            ['PUT', 'api/iam/password-policies/{passwordPolicyId}'],
            ['DELETE', 'api/iam/password-policies/{passwordPolicyId}'],
            ['POST', 'api/iam/password-policies/{passwordPolicyId}/set-default'],
            ['POST', 'api/iam/password-policies/{passwordPolicyId}/activate'],
            ['POST', 'api/iam/password-policies/{passwordPolicyId}/deactivate'],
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
            if (! $route instanceof Route) {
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

    private function createPasswordPolicy(array $attributes = []): IamPasswordPolicies
    {
        $policy = new IamPasswordPolicies;
        $policy->id = (string) ($attributes['id'] ?? Str::uuid());
        $policy->code = (string) ($attributes['code'] ?? 'policy.'.Str::lower(Str::random(8)));
        $policy->name = (string) ($attributes['name'] ?? 'Policy');
        $policy->description = $attributes['description'] ?? null;
        $policy->min_length = (int) ($attributes['min_length'] ?? 8);
        $policy->max_length = $attributes['max_length'] ?? 64;
        $policy->require_uppercase = (bool) ($attributes['require_uppercase'] ?? true);
        $policy->require_lowercase = (bool) ($attributes['require_lowercase'] ?? true);
        $policy->require_numbers = (bool) ($attributes['require_numbers'] ?? true);
        $policy->require_symbols = (bool) ($attributes['require_symbols'] ?? false);
        $policy->password_history_count = (int) ($attributes['password_history_count'] ?? 5);
        $policy->min_age_days = (int) ($attributes['min_age_days'] ?? 0);
        $policy->max_age_days = $attributes['max_age_days'] ?? 90;
        $policy->lockout_attempts = $attributes['lockout_attempts'] ?? 5;
        $policy->lockout_duration_minutes = $attributes['lockout_duration_minutes'] ?? 15;
        $policy->status = (string) ($attributes['status'] ?? 'active');
        $policy->is_default = (bool) ($attributes['is_default'] ?? false);
        $policy->metadata = $attributes['metadata'] ?? [];
        $policy->save();

        return $policy;
    }

    private function createRole(array $attributes = []): IamRoles
    {
        $role = new IamRoles;
        $role->id = (string) ($attributes['id'] ?? Str::uuid());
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

    private function grantRoutePermission(IamUsers $user, string $permissionCode, string $method, string $uriPattern): void
    {
        $permission = IamPermissions::query()->firstOrCreate(
            ['code' => $permissionCode],
            [
                'id' => (string) Str::uuid(),
                'name' => ucwords(str_replace(['iam.', '_', '.'], ['', ' ', ' '], $permissionCode)),
                'description' => 'Generated permission for password policy test.',
                'module' => 'iam',
                'category' => 'password-policy',
                'status' => 'active',
                'is_system' => false,
                'is_assignable' => true,
                'metadata' => [],
            ]
        );

        $this->ensureRoutePermissionExists($permissionCode, $method, $uriPattern, $permission);

        $role = $this->createRole([
            'code' => 'role-'.Str::lower(Str::random(8)),
            'name' => 'Password Policy Test Role',
        ]);

        $userRole = IamUserRoles::query()
            ->where('user_id', (string) $user->id)
            ->where('role_id', (string) $role->id)
            ->first();

        if (! $userRole instanceof IamUserRoles) {
            $userRole = new IamUserRoles;
            $userRole->user_id = (string) $user->id;
            $userRole->role_id = (string) $role->id;
            $userRole->save();
        }

        IamRolePermissions::query()->firstOrCreate([
            'role_id' => (string) $role->id,
            'permission_id' => (string) $permission->id,
        ]);
    }

    private function ensureRoutePermissionExists(
        string $permissionCode,
        string $method,
        string $uriPattern,
        ?IamPermissions $permission = null,
    ): void {
        $permission ??= IamPermissions::query()->firstOrCreate(
            ['code' => $permissionCode],
            [
                'id' => (string) Str::uuid(),
                'name' => ucwords(str_replace(['iam.', '_', '.'], ['', ' ', ' '], $permissionCode)),
                'description' => 'Generated permission for password policy test.',
                'module' => 'iam',
                'category' => 'password-policy',
                'status' => 'active',
                'is_system' => false,
                'is_assignable' => true,
                'metadata' => [],
            ]
        );

        IamRoutesPermissions::query()->updateOrCreate(
            [
                'method' => strtoupper($method),
                'uri_pattern' => $uriPattern,
            ],
            [
                'permission_id' => (string) $permission->id,
            ]
        );
    }
}
