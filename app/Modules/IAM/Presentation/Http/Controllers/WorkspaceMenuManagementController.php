<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Queries\WorkspaceMenuQueryService;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Application\Services\WorkspaceMenuMutationService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspaceMenu;
use App\Modules\IAM\Presentation\Http\Requests\ReorderWorkspaceMenusRequest;
use App\Modules\IAM\Presentation\Http\Requests\ReplaceRoleWorkspaceMenusRequest;
use App\Modules\IAM\Presentation\Http\Requests\WorkspaceMenuMutationRequest;
use App\Modules\IAM\Presentation\Http\Requests\WorkspaceMutationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class WorkspaceMenuManagementController extends ApiController
{
    public function index(WorkspaceMenuQueryService $query): JsonResponse
    {
        return $this->success($query->workspaces(), 'Workspaces retrieved successfully.');
    }

    public function store(WorkspaceMutationRequest $request, WorkspaceMenuMutationService $service, IamActorResolver $actors): JsonResponse
    {
        $workspace = $service->createWorkspace($request->validated(), $actors->actorId($request));

        return $this->created(['id' => $workspace->id, 'code' => $workspace->code], 'Workspace created successfully.');
    }

    public function update(IamWorkspace $workspace, WorkspaceMutationRequest $request, WorkspaceMenuMutationService $service, IamActorResolver $actors): JsonResponse
    {
        $workspace = $service->updateWorkspace($workspace, $request->validated(), $actors->actorId($request));

        return $this->success(['id' => $workspace->id, 'code' => $workspace->code], 'Workspace updated successfully.');
    }

    public function menus(IamWorkspace $workspace, WorkspaceMenuQueryService $query): JsonResponse
    {
        return $this->success($query->workspaceMenus($workspace->code), 'Workspace menus retrieved successfully.');
    }

    public function storeMenu(IamWorkspace $workspace, WorkspaceMenuMutationRequest $request, WorkspaceMenuMutationService $service, IamActorResolver $actors): JsonResponse
    {
        $menu = $service->createMenu($workspace, $request->validated(), $actors->actorId($request));

        return $this->created(['id' => $menu->id, 'code' => $menu->code], 'Workspace menu created successfully.');
    }

    public function updateMenu(IamWorkspace $workspace, IamWorkspaceMenu $menu, WorkspaceMenuMutationRequest $request, WorkspaceMenuMutationService $service, IamActorResolver $actors): JsonResponse
    {
        $menu = $service->updateMenu($workspace, $menu, $request->validated(), $actors->actorId($request));

        return $this->success(['id' => $menu->id, 'code' => $menu->code], 'Workspace menu updated successfully.');
    }

    public function destroyMenu(IamWorkspace $workspace, IamWorkspaceMenu $menu, Request $request, WorkspaceMenuMutationService $service, IamActorResolver $actors): JsonResponse
    {
        $service->deleteMenu($workspace, $menu, $actors->actorId($request));

        return $this->success(null, 'Workspace menu deleted successfully.');
    }

    public function reorder(IamWorkspace $workspace, ReorderWorkspaceMenusRequest $request, WorkspaceMenuMutationService $service, IamActorResolver $actors): JsonResponse
    {
        $service->reorderMenus($workspace, $request->validated('items'), $actors->actorId($request));

        return $this->success(null, 'Workspace menus reordered successfully.');
    }

    public function roleMenus(IamRoles $role, IamWorkspace $workspace, WorkspaceMenuQueryService $query): JsonResponse
    {
        return $this->success($query->roleWorkspaceMenus((string) $role->id, $workspace->code), 'Role workspace menus retrieved successfully.');
    }

    public function replaceRoleMenus(IamRoles $role, IamWorkspace $workspace, ReplaceRoleWorkspaceMenusRequest $request, WorkspaceMenuMutationService $service, IamActorResolver $actors): JsonResponse
    {
        $service->replaceRoleMenus($role, $workspace, $request->validated(), $actors->actorId($request));

        return $this->success(null, 'Role workspace menus replaced successfully.');
    }
}
