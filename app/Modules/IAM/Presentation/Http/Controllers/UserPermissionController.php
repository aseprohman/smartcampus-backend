<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\ReplaceUserPermissionsAction;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Application\Services\IamEntityResolver;
use App\Modules\IAM\Presentation\Http\Requests\UpdateUserPermissionsRequest;
use App\Modules\IAM\Presentation\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class UserPermissionController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk User Permission.';

    public function index(string $userId, Request $request, IamEntityResolver $entities): JsonResponse
    {
        $user = $entities->userPermissions($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('viewPermissions', $user);

        return $this->success(
            UserResource::make($user)->resolve($request)
        );
    }

    public function update(
        string $userId,
        UpdateUserPermissionsRequest $request,
        ReplaceUserPermissionsAction $action,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        $user = $entities->userPermissions($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('replacePermissions', $user);

        return $this->success(
            UserResource::make(
                $action->execute($user, $request->permissionPayload(), $actors->actor($request))
            )->resolve($request),
            'User direct permissions replaced successfully.'
        );
    }
}
