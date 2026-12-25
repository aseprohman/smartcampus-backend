<?php

namespace Tests\Modules\IAM\Feature\Role;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class StoreRoleTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->routeExists('POST', 'api/iam/roles')) {
            $this->markTestSkipped('Route POST api/iam/roles is not registered yet.');
        }
    }

    public function test_store_role_uses_actor_uid_for_audit_columns(): void
    {
        $this->disablePermissionMiddleware();

        $actorUid = '31fd2ec5-553e-4f93-a174-84d5bc0ce9c5';

        $actor = $this->createUser([
            'uid' => $actorUid,
            'username' => 'role-create-actor-'.Str::lower(Str::random(6)),
            'email' => 'role-create-actor-'.Str::lower(Str::random(6)).'@example.test',
        ]);

        $response = $this->actingAs($actor, 'api')->postJson('/api/iam/roles', [
            'code' => 'role-'.Str::lower(Str::random(8)),
            'name' => 'Role Created From Test',
            'description' => 'Role creation actor uid test',
        ]);

        $response->assertCreated();

        $roleId = $response->json('data.id');
        $role = IamRoles::query()->findOrFail($roleId);

        self::assertSame($actorUid, $role->created_by);
        self::assertSame($actorUid, $role->updated_by);
    }

    private function routeExists(string $method, string $uri): bool
    {
        foreach (app('router')->getRoutes()->getRoutes() as $route) {
            if ($route->uri() !== $uri) {
                continue;
            }

            if (in_array($method, $route->methods(), true)) {
                return true;
            }
        }

        return false;
    }
}
