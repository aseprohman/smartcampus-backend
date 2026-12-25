<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\CreatePermissionAction;
use App\Modules\IAM\Application\Actions\DeletePermissionAction;
use App\Modules\IAM\Application\Actions\UpdatePermissionAction;
use App\Modules\IAM\Application\Queries\GetPermissionDetailQuery;
use App\Modules\IAM\Application\Queries\GetPermissionListQuery;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Application\Services\PermissionManualMutationGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Presentation\Http\Requests\IndexPermissionRequest;
use App\Modules\IAM\Presentation\Http\Requests\StorePermissionRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdatePermissionRequest;
use App\Modules\IAM\Presentation\Http\Resources\PermissionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class PermissionController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk Permission.';

    public function index(IndexPermissionRequest $request, GetPermissionListQuery $permissions): JsonResponse
    {
        Gate::authorize('viewAny', IamPermissions::class);

        $paginator = $permissions->execute($request->toData());

        return $this->paginated(
            $paginator,
            array_map(
                static fn (IamPermissions $permission): array => PermissionResource::make($permission)->resolve($request),
                $paginator->items()
            )
        );
    }

    public function show(string $permissionId, GetPermissionDetailQuery $permissions, Request $request): JsonResponse
    {
        $permission = $permissions->execute($permissionId);

        if (! $permission instanceof IamPermissions) {
            return $this->error('Permission not found.', 404);
        }

        Gate::authorize('view', $permission);

        return $this->success(PermissionResource::make($permission)->resolve($request));
    }

    public function store(
        StorePermissionRequest $request,
        CreatePermissionAction $action,
        IamActorResolver $actors,
    ): JsonResponse
    {
        Gate::authorize('create', IamPermissions::class);

        return $this->created(
            PermissionResource::make(
                $action->execute($request->toData(), $actors->actorId($request))
            )->resolve($request)
        );
    }

    public function update(
        string $permissionId,
        UpdatePermissionRequest $request,
        GetPermissionDetailQuery $permissions,
        UpdatePermissionAction $action,
        IamActorResolver $actors,
    ): JsonResponse {
        $permission = $permissions->execute($permissionId);

        if (! $permission instanceof IamPermissions) {
            return $this->error('Permission not found.', 404);
        }

        Gate::authorize('update', $permission);

        return $this->success(
            PermissionResource::make(
                $action->execute($permissionId, $request->toData(), $actors->actorId($request))
            )->resolve($request),
            'Permission updated successfully.'
        );
    }

    public function destroy(
        string $permissionId,
        GetPermissionDetailQuery $permissions,
        PermissionManualMutationGuardService $guard,
        DeletePermissionAction $action,
        Request $request,
        IamActorResolver $actors,
    ): JsonResponse {
        $permission = $permissions->execute($permissionId);

        if (! $permission instanceof IamPermissions) {
            return $this->error('Permission not found.', 404);
        }

        Gate::authorize('delete', $permission);
        $guard->assertCanDelete($permission);

        return $this->success(
            PermissionResource::make(
                $action->execute($permissionId, $actors->actorId($request))
            )->resolve($request),
            'Permission deleted successfully.'
        );
    }
}
