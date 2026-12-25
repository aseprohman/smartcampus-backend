<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\ActivateUserAction;
use App\Modules\IAM\Application\Actions\CreateUserAction;
use App\Modules\IAM\Application\Actions\DeactivateUserAction;
use App\Modules\IAM\Application\Actions\DeleteUserAction;
use App\Modules\IAM\Application\Actions\LockUserAction;
use App\Modules\IAM\Application\Actions\UnlockUserAction;
use App\Modules\IAM\Application\Actions\UpdateUserAction;
use App\Modules\IAM\Application\Queries\GetUserListQuery;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Application\Services\IamEntityResolver;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Presentation\Http\Requests\IndexUserRequest;
use App\Modules\IAM\Presentation\Http\Requests\LockUserRequest;
use App\Modules\IAM\Presentation\Http\Requests\StoreUserRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdateUserRequest;
use App\Modules\IAM\Presentation\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class UserController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk User.';

    public function index(IndexUserRequest $request, GetUserListQuery $users): JsonResponse
    {
        $paginator = $users->execute($request->toFilterData());

        return $this->paginated($paginator, array_map(
            fn (IamUsers $user): array => UserResource::make($user)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(string $userId, IamEntityResolver $entities): JsonResponse
    {
        $user = $entities->user($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        return $this->success(UserResource::make($user)->resolve(request()));
    }

    public function store(StoreUserRequest $request, CreateUserAction $action, IamActorResolver $actors): JsonResponse
    {
        Gate::authorize('create', IamUsers::class);

        return $this->created(
            UserResource::make(
                $action->execute($request->toData(), $actors->actor($request))
            )->resolve($request)
        );
    }

    public function update(string $userId, UpdateUserRequest $request, UpdateUserAction $action, IamActorResolver $actors, IamEntityResolver $entities): JsonResponse
    {
        $user = $entities->user($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('update', $user);

        return $this->success(
            UserResource::make(
                $action->execute($user, $request->toData(), $actors->actor($request))
            )->resolve($request),
            'User updated successfully.'
        );
    }

    public function destroy(string $userId, DeleteUserAction $action, Request $request, IamActorResolver $actors, IamEntityResolver $entities): JsonResponse
    {
        $user = $entities->user($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('delete', $user);

        return $this->success(
            UserResource::make(
                $action->execute($user, $actors->actor($request))
            )->resolve($request),
            'User deleted successfully.'
        );
    }

    public function activate(string $userId, ActivateUserAction $action, Request $request, IamActorResolver $actors, IamEntityResolver $entities): JsonResponse
    {
        $user = $entities->user($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('activate', $user);

        return $this->success(
            UserResource::make(
                $action->execute($user, $actors->actor($request))
            )->resolve($request),
            'User activated successfully.'
        );
    }

    public function deactivate(string $userId, DeactivateUserAction $action, Request $request, IamActorResolver $actors, IamEntityResolver $entities): JsonResponse
    {
        $user = $entities->user($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('deactivate', $user);

        return $this->success(
            UserResource::make(
                $action->execute($user, $actors->actor($request))
            )->resolve($request),
            'User deactivated successfully.'
        );
    }

    public function lock(string $userId, LockUserRequest $request, LockUserAction $action, IamActorResolver $actors, IamEntityResolver $entities): JsonResponse
    {
        $user = $entities->user($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('lock', $user);

        return $this->success(
            UserResource::make(
                $action->execute($user, $actors->actor($request))
            )->resolve($request),
            'User locked successfully.'
        );
    }

    public function unlock(string $userId, UnlockUserAction $action, Request $request, IamActorResolver $actors, IamEntityResolver $entities): JsonResponse
    {
        $user = $entities->user($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('unlock', $user);

        return $this->success(
            UserResource::make(
                $action->execute($user, $actors->actor($request))
            )->resolve($request),
            'User unlocked successfully.'
        );
    }
}
