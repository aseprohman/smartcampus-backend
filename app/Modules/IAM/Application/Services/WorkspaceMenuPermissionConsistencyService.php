<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspaceMenu;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspace;

final class WorkspaceMenuPermissionConsistencyService
{
    /** @param array<int, int|string> $retainedPermissionIds */
    public function pruneRoleAssignments(string|int $roleId, array $retainedPermissionIds): array
    {
        $retainedPermissionIds = collect($retainedPermissionIds)->map(fn (mixed $id): int => (int) $id)->unique()->values()->all();
        $query = IamRoleWorkspaceMenu::query()
            ->where('id_iam_roles', $roleId)
            ->whereHas('menu', function ($menuQuery) use ($retainedPermissionIds): void {
                $menuQuery->whereNotNull('required_permission_id');
                if ($retainedPermissionIds !== []) {
                    $menuQuery->whereNotIn('required_permission_id', $retainedPermissionIds);
                }
            });
        $assignments = $query->get(['id', 'id_iam_workspaces', 'id_iam_workspace_menus']);
        if ($assignments->isEmpty()) {
            return [];
        }

        $workspaceIds = $assignments->pluck('id_iam_workspaces')->unique()->values()->all();
        IamRoleWorkspaceMenu::query()->whereIn('id', $assignments->pluck('id'))->delete();
        IamWorkspace::query()->whereIn('id', $workspaceIds)->increment('menu_revision');

        return $assignments->pluck('id_iam_workspace_menus')->map(fn (mixed $id): int => (int) $id)->all();
    }
}
