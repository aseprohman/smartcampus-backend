<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\CreateRoleAction;
use App\Modules\IAM\Application\Actions\DeleteRoleAction;
use App\Modules\IAM\Application\Actions\UpdateRoleAction;
use App\Modules\IAM\Application\Queries\GetRoleDetailQuery;
use App\Modules\IAM\Application\Queries\GetRoleListQuery;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Presentation\Http\Requests\IndexRoleRequest;
use App\Modules\IAM\Presentation\Http\Requests\StoreRoleRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdateRoleRequest;
use App\Modules\IAM\Presentation\Http\Resources\RoleResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class RoleController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk Role.';

    public function index(IndexRoleRequest $request, GetRoleListQuery $roles): JsonResponse
    {
        Gate::authorize('viewAny', IamRoles::class);

        $paginator = $roles->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (IamRoles $role): array => RoleResource::make($role)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(string $roleId, Request $request, GetRoleDetailQuery $roles): JsonResponse
    {
        $role = $roles->execute($roleId);

        if (! $role instanceof IamRoles) {
            return $this->error('Role not found.', 404);
        }

        Gate::authorize('view', $role);

        return $this->success(RoleResource::make($role)->resolve($request));
    }

    public function store(StoreRoleRequest $request, CreateRoleAction $action, IamActorResolver $actors): JsonResponse
    {
        Gate::authorize('create', IamRoles::class);

        return $this->created(
            RoleResource::make(
                $action->execute($request->toData(), $actors->actorId($request))
            )->resolve($request)
        );
    }

    public function update(
        string $roleId,
        UpdateRoleRequest $request,
        GetRoleDetailQuery $roles,
        UpdateRoleAction $action,
        IamActorResolver $actors,
    ): JsonResponse
    {
        $role = $roles->execute($roleId);

        if (! $role instanceof IamRoles) {
            return $this->error('Role not found.', 404);
        }

        Gate::authorize('update', $role);

        return $this->success(
            RoleResource::make(
                $action->execute(
                    $roleId,
                    $request->toData(),
                    $actors->actorId($request),
                    allowProtectedSystemRecord: $actors->isSuperAdmin($request),
                )
            )->resolve($request),
            'Role updated successfully.'
        );
    }

    public function destroy(
        string $roleId,
        GetRoleDetailQuery $roles,
        DeleteRoleAction $action,
        Request $request,
        IamActorResolver $actors,
    ): JsonResponse
    {
        $role = $roles->execute($roleId);

        if (! $role instanceof IamRoles) {
            return $this->error('Role not found.', 404);
        }

        Gate::authorize('delete', $role);

        return $this->success(
            RoleResource::make(
                $action->execute($roleId, $actors->actorId($request))
            )->resolve($request),
            'Role deleted successfully.'
        );
    }
}
