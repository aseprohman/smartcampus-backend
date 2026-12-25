<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\ReplaceUserScopesAction;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Application\Services\IamEntityResolver;
use App\Modules\IAM\Presentation\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class UserScopeController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk User Scope.';

    public function store(string $userId, Request $request, ReplaceUserScopesAction $action, IamActorResolver $actors, IamEntityResolver $entities): JsonResponse
    {
        $user = $entities->user($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('replaceScopes', $user);

        $scopes = $request->input('scopes', []);
        $scopes = is_array($scopes) ? $scopes : [];

        return $this->success(
            UserResource::make(
                $action->execute($user, $scopes, $actors->actor($request))
            )->resolve($request),
            'User scopes replaced successfully.'
        );
    }

    public function update(string $userId, Request $request, ReplaceUserScopesAction $action, IamActorResolver $actors, IamEntityResolver $entities): JsonResponse
    {
        $user = $entities->user($userId);

        if ($user === null) {
            return $this->error('User not found.', 404);
        }

        Gate::authorize('replaceScopes', $user);

        $scopes = $request->input('scopes', []);
        $scopes = is_array($scopes) ? $scopes : [];

        return $this->success(
            UserResource::make(
                $action->execute($user, $scopes, $actors->actor($request))
            )->resolve($request),
            'User scopes replaced successfully.'
        );
    }
}
