<?php

namespace Tests\Modules\IAM\Feature;

use App\Modules\IAM\Infrastructure\Database\Seeders\IAMRoleSeeder;
use App\Modules\IAM\Infrastructure\Database\Seeders\IAMWorkspaceMenuSeeder;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspaceMenu;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspaceMenu;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

final class IAMWorkspaceMenuSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_seeds_every_static_workspace_menu_for_super_admin_idempotently(): void
    {
        $expectedCounts = [
            'operator' => 116,
            'lms' => 7,
            'pmb' => 6,
            'lecturer' => 33,
            'student' => 21,
        ];

        $this->seed(IAMRoleSeeder::class);
        $this->seed(IAMWorkspaceMenuSeeder::class);

        $role = IamRoles::query()->where('code', 'super_admin')->firstOrFail();
        foreach ($expectedCounts as $workspaceCode => $expectedCount) {
            $workspace = IamWorkspace::query()->where('code', $workspaceCode)->firstOrFail();
            $menuIds = IamWorkspaceMenu::query()
                ->where('id_iam_workspaces', $workspace->id)
                ->where('metadata->seed_source', 'IAMWorkspaceMenuSeeder')
                ->pluck('id');

            self::assertCount($expectedCount, $menuIds, $workspaceCode);
            self::assertTrue(IamRoleWorkspace::query()
                ->where('id_iam_roles', $role->id)
                ->where('id_iam_workspaces', $workspace->id)
                ->where('is_active', true)
                ->exists());
            self::assertSame($expectedCount, IamRoleWorkspaceMenu::query()
                ->where('id_iam_roles', $role->id)
                ->where('id_iam_workspaces', $workspace->id)
                ->whereIn('id_iam_workspace_menus', $menuIds)
                ->count());
        }

        $studentRole = IamRoles::query()->where('code', 'student')->firstOrFail();
        $studentWorkspace = IamWorkspace::query()->where('code', 'student')->firstOrFail();
        self::assertSame(21, IamRoleWorkspaceMenu::query()
            ->where('id_iam_roles', $studentRole->id)
            ->where('id_iam_workspaces', $studentWorkspace->id)
            ->count());

        $academicAdminRole = IamRoles::query()->where('code', 'academic_admin')->firstOrFail();
        $operatorWorkspace = IamWorkspace::query()->where('code', 'operator')->firstOrFail();
        $surveyRootId = IamWorkspaceMenu::query()
            ->where('id_iam_workspaces', $operatorWorkspace->id)
            ->where('code', 'survey')
            ->value('id');
        $surveyMenuIds = IamWorkspaceMenu::query()
            ->where('id_iam_workspaces', $operatorWorkspace->id)
            ->where(fn ($query) => $query->whereKey($surveyRootId)->orWhere('parent_id', $surveyRootId))
            ->pluck('id');
        self::assertSame(6, IamRoleWorkspaceMenu::query()
            ->where('id_iam_roles', $academicAdminRole->id)
            ->where('id_iam_workspaces', $operatorWorkspace->id)
            ->whereIn('id_iam_workspace_menus', $surveyMenuIds)
            ->count());

        $revisions = IamWorkspace::query()
            ->whereIn('code', array_keys($expectedCounts))
            ->pluck('menu_revision', 'code')
            ->all();

        $this->seed(IAMWorkspaceMenuSeeder::class);

        self::assertSame($revisions, IamWorkspace::query()
            ->whereIn('code', array_keys($expectedCounts))
            ->pluck('menu_revision', 'code')
            ->all());
    }

    public function test_it_assigns_new_lms_only_to_the_lms_workspace(): void
    {
        $this->seed(IAMRoleSeeder::class);
        $this->seed(IAMWorkspaceMenuSeeder::class);

        $lecturerWorkspace = IamWorkspace::query()->where('code', 'lecturer')->firstOrFail();
        $lmsWorkspace = IamWorkspace::query()->where('code', 'lms')->firstOrFail();
        $lecturerRole = IamRoles::query()->where('code', 'lecturer')->firstOrFail();

        self::assertFalse(IamWorkspaceMenu::query()
            ->where('id_iam_workspaces', $lecturerWorkspace->id)
            ->where(fn ($query) => $query
                ->where('code', 'new-lms')
                ->orWhere('route_path', 'like', '/new-lms%'))
            ->exists());
        self::assertTrue(IamWorkspaceMenu::query()
            ->where('id_iam_workspaces', $lmsWorkspace->id)
            ->where('code', 'new-lms-dashboard')
            ->where('route_path', '/new-lms')
            ->exists());
        self::assertFalse(IamWorkspaceMenu::query()
            ->where('id_iam_workspaces', $lmsWorkspace->id)
            ->where(fn ($query) => $query
                ->where('code', 'like', 'teach-%')
                ->orWhere('route_path', 'like', '/teach%'))
            ->exists());
        self::assertTrue(IamRoleWorkspace::query()
            ->where('id_iam_roles', $lecturerRole->id)
            ->where('id_iam_workspaces', $lmsWorkspace->id)
            ->where('is_active', true)
            ->exists());
        self::assertSame('new-lms-dashboard', IamRoleWorkspace::query()
            ->with('defaultMenu')
            ->where('id_iam_roles', $lecturerRole->id)
            ->where('id_iam_workspaces', $lmsWorkspace->id)
            ->firstOrFail()
            ->defaultMenu?->code);
    }

    public function test_it_replaces_stale_student_role_menu_assignments_with_the_seeded_app_router_tree(): void
    {
        $this->seed(IAMRoleSeeder::class);
        $this->seed(IAMWorkspaceMenuSeeder::class);

        $studentRole = IamRoles::query()->where('code', 'student')->firstOrFail();
        $studentWorkspace = IamWorkspace::query()->where('code', 'student')->firstOrFail();
        $legacyMenu = IamWorkspaceMenu::query()->create([
            'id_iam_workspaces' => $studentWorkspace->id,
            'code' => 'legacy-student-route',
            'label' => 'Legacy student route',
            'item_type' => 'internal_link',
            'route_path' => '/akademik/hasil-studi',
            'sort_order' => 999,
            'status' => 'active',
        ]);
        IamRoleWorkspaceMenu::query()->create([
            'id_iam_roles' => $studentRole->id,
            'id_iam_workspaces' => $studentWorkspace->id,
            'id_iam_workspace_menus' => $legacyMenu->id,
        ]);

        $this->seed(IAMWorkspaceMenuSeeder::class);

        self::assertFalse(IamRoleWorkspaceMenu::query()
            ->where('id_iam_roles', $studentRole->id)
            ->where('id_iam_workspaces', $studentWorkspace->id)
            ->where('id_iam_workspace_menus', $legacyMenu->id)
            ->exists());
        self::assertSame(21, IamRoleWorkspaceMenu::query()
            ->where('id_iam_roles', $studentRole->id)
            ->where('id_iam_workspaces', $studentWorkspace->id)
            ->count());
    }
}
