<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\ReplaceRolePermissionsAction;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Application\Services\IamEntityResolver;
use App\Modules\IAM\Presentation\Http\Requests\ReplaceRolePermissionsRequest;
use App\Modules\IAM\Presentation\Http\Resources\RoleResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class RolePermissionController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk Role Permission.';

    public function store(string $roleId, ReplaceRolePermissionsRequest $request, ReplaceRolePermissionsAction $action, IamActorResolver $actors, IamEntityResolver $entities): JsonResponse
    {
        $role = $entities->role($roleId);

        if ($role === null) {
            return $this->error('Role not found.', 404);
        }

        Gate::authorize('replacePermissions', $role);

        return $this->success(
            RoleResource::make(
                $action->execute($roleId, $request->toData()['permission_ids'], $actors->actorId($request))
            )->resolve($request),
            'Role permissions replaced successfully.'
        );
    }

    public function update(string $roleId, ReplaceRolePermissionsRequest $request, ReplaceRolePermissionsAction $action, IamActorResolver $actors, IamEntityResolver $entities): JsonResponse
    {
        $role = $entities->role($roleId);

        if ($role === null) {
            return $this->error('Role not found.', 404);
        }

        Gate::authorize('replacePermissions', $role);

        return $this->success(
            RoleResource::make(
                $action->execute($roleId, $request->toData()['permission_ids'], $actors->actorId($request))
            )->resolve($request),
            'Role permissions replaced successfully.'
        );
    }
}
