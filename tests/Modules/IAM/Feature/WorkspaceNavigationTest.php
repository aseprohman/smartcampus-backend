<?php

namespace Tests\Modules\IAM\Feature;

use App\Modules\IAM\Application\Queries\WorkspaceMenuQueryService;
use App\Modules\IAM\Application\Services\WorkspaceMenuMutationService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspaceMenu;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspaceMenu;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;
use Tests\TestCase;

final class WorkspaceNavigationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Passport::$validateKeyPermissions = false;
    }

    public function test_navigation_returns_union_of_role_menus_and_required_ancestors_for_one_workspace(): void
    {
        $this->withoutExceptionHandling();
        $user = $this->createUser();
        $role = IamRoles::query()->create([
            'code' => 'workspace-navigation-test-'.$user->id,
            'name' => 'Workspace Navigation Test',
            'status' => 'active',
            'is_system' => false,
            'is_assignable' => true,
        ]);
        $userRole = new IamUserRoles;
        $userRole->id_iam_users = $user->id;
        $userRole->id_iam_roles = $role->id;
        $userRole->saveOrFail();
        $workspace = IamWorkspace::query()->create([
            'code' => 'test-'.$user->id,
            'name' => 'Test Workspace',
            'status' => 'active',
            'sort_order' => 1,
        ]);
        $parent = IamWorkspaceMenu::query()->create([
            'id_iam_workspaces' => $workspace->id,
            'code' => 'system',
            'label' => 'System',
            'item_type' => 'group',
            'sort_order' => 1,
            'status' => 'active',
        ]);
        $child = IamWorkspaceMenu::query()->create([
            'id_iam_workspaces' => $workspace->id,
            'parent_id' => $parent->id,
            'code' => 'authorization',
            'label' => 'Authorization',
            'item_type' => 'internal_link',
            'route_path' => '/system/authorization',
            'sort_order' => 1,
            'status' => 'active',
            'metadata' => ['declared_permission' => 'system.authorization.view'],
        ]);
        IamRoleWorkspace::query()->create([
            'id_iam_roles' => $role->id,
            'id_iam_workspaces' => $workspace->id,
            'default_menu_id' => $child->id,
            'is_active' => true,
        ]);
        IamRoleWorkspaceMenu::query()->create([
            'id_iam_roles' => $role->id,
            'id_iam_workspaces' => $workspace->id,
            'id_iam_workspace_menus' => $child->id,
        ]);

        $this->actingAs($user, 'api')
            ->getJson('/api/iam/navigation?workspace='.$workspace->code)
            ->assertOk()
            ->assertJsonPath('data.workspace.code', $workspace->code)
            ->assertJsonPath('data.default_href', '/system/authorization')
            ->assertJsonPath('data.menus.0.id', 'system')
            ->assertJsonPath('data.menus.0.children.0.id', 'authorization')
            ->assertJsonPath('data.menus.0.children.0.href', '/system/authorization')
            ->assertJsonPath('data.menus.0.children.0.permission', 'system.authorization.view');
    }

    public function test_navigation_denies_user_without_active_role_workspace_mapping(): void
    {
        $user = $this->createUser();
        $workspace = IamWorkspace::query()->create([
            'code' => 'denied-'.$user->id,
            'name' => 'Denied Workspace',
            'status' => 'active',
            'sort_order' => 1,
        ]);

        $this->actingAs($user, 'api')
            ->getJson('/api/iam/navigation?workspace='.$workspace->code)
            ->assertForbidden();
    }

    public function test_workspace_menus_support_more_than_three_levels(): void
    {
        $workspace = IamWorkspace::query()->create([
            'code' => 'deep-menu-'.Str::lower(Str::random(8)),
            'name' => 'Deep Menu Workspace',
            'status' => 'active',
            'sort_order' => 1,
        ]);
        $parentId = null;
        for ($level = 1; $level <= 3; $level++) {
            $menu = IamWorkspaceMenu::query()->create([
                'id_iam_workspaces' => $workspace->id,
                'parent_id' => $parentId,
                'code' => 'level-'.$level,
                'label' => 'Level '.$level,
                'item_type' => 'group',
                'sort_order' => 1,
                'status' => 'active',
            ]);
            $parentId = $menu->id;
        }

        /** @var WorkspaceMenuMutationService $menus */
        $menus = app(WorkspaceMenuMutationService::class);
        $menus->createMenu($workspace, [
            'parent_id' => $parentId,
            'code' => 'level-4',
            'label' => 'Level 4',
            'item_type' => 'internal_link',
            'route_path' => '/level-4',
            'target' => 'self',
            'sort_order' => 1,
            'status' => 'active',
        ], null);

        /** @var WorkspaceMenuQueryService $query */
        $query = app(WorkspaceMenuQueryService::class);
        $tree = $query->workspaceMenus($workspace->code)['menus'];
        self::assertSame('level-4', $tree[0]['children'][0]['children'][0]['children'][0]['id']);
    }

    private function createUser(): IamUsers
    {
        $user = new IamUsers;
        $user->uid = (string) Str::uuid();
        $user->username = 'workspace-user-'.Str::lower(Str::random(8));
        $user->email = Str::lower(Str::random(8)).'@example.test';
        $user->password_hash = Hash::make('Secret123!');
        $user->status = 'active';
        $user->user_type = 'user';
        $user->is_system = false;
        $user->is_assignable = true;
        $user->must_change_password = false;
        $user->saveOrFail();

        return $user;
    }
}
