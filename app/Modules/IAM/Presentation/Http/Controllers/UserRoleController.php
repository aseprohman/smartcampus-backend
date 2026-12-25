<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\AssignUserRoleAction;
use App\Modules\IAM\Application\Actions\ReplaceUserRolesAction;
use App\Modules\IAM\Application\Actions\RevokeUserRoleAction;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Application\Services\IamEntityResolver;
use App\Modules\IAM\Presentation\Http\Requests\AssignUserRoleRequest;
use App\Modules\IAM\Presentation\Http\Requests\ReplaceUserRolesRequest;
use App\Modules\IAM\Presentation\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class UserRoleController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk User Role.';

    public function store(string $userId, AssignUserRoleRequest $request, AssignUserRoleAction $action, IamActorResolver $actors, IamEntityResolver $entities): JsonResponse
    {
        $user = $entities->user($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('replaceRoles', $user);

        return $this->success(
            UserResource::make(
                $action->execute($user, $request->toData(), $actors->actor($request))
            )->resolve($request),
            'User role assigned successfully.'
        );
    }

    public function update(string $userId, ReplaceUserRolesRequest $request, ReplaceUserRolesAction $action, IamActorResolver $actors, IamEntityResolver $entities): JsonResponse
    {
        $user = $entities->user($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('replaceRoles', $user);

        return $this->success(
            UserResource::make(
                $action->execute($user, $request->toData()['role_ids'], $actors->actor($request))
            )->resolve($request),
            'User roles replaced successfully.'
        );
    }

    public function destroy(string $userId, string $roleId, RevokeUserRoleAction $action, Request $request, IamActorResolver $actors, IamEntityResolver $entities): JsonResponse
    {
        $user = $entities->user($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('replaceRoles', $user);

        return $this->success(
            UserResource::make(
                $action->execute($user, $roleId, $actors->actor($request))
            )->resolve($request),
            'User role revoked successfully.'
        );
    }
}
