<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\UpdateUserProfileAction;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Application\Services\IamEntityResolver;
use App\Modules\IAM\Presentation\Http\Requests\UpdateUserProfileRequest;
use App\Modules\IAM\Presentation\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class UserProfileController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk User Profile.';

    public function show(string $userId, Request $request, IamEntityResolver $entities): JsonResponse
    {
        $user = $entities->userProfile($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('viewProfile', $user);

        return $this->success(
            UserResource::make($user)->resolve($request)
        );
    }

    public function update(
        string $userId,
        UpdateUserProfileRequest $request,
        UpdateUserProfileAction $action,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        $user = $entities->userProfile($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('updateProfile', $user);

        return $this->success(
            UserResource::make(
                $action->execute($user, $request->profileData(), $actors->actor($request))
            )->resolve($request),
            'User profile updated successfully.'
        );
    }
}
