<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\ActivateOAuthScopeAction;
use App\Modules\IAM\Application\Actions\CreateOAuthScopeAction;
use App\Modules\IAM\Application\Actions\DeactivateOAuthScopeAction;
use App\Modules\IAM\Application\Actions\DeleteOAuthScopeAction;
use App\Modules\IAM\Application\Actions\UpdateOAuthScopeAction;
use App\Modules\IAM\Application\Queries\GetOAuthScopeDetailQuery;
use App\Modules\IAM\Application\Queries\GetOAuthScopeListQuery;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Application\Services\IamEntityResolver;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthScopes;
use App\Modules\IAM\Presentation\Http\Requests\IndexOAuthScopeRequest;
use App\Modules\IAM\Presentation\Http\Requests\StoreOAuthScopeRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdateOAuthScopeRequest;
use App\Modules\IAM\Presentation\Http\Resources\OAuthScopeResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class OAuthScopeController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk OAuth Scope.';

    public function index(IndexOAuthScopeRequest $request, GetOAuthScopeListQuery $oauthScopes): JsonResponse
    {
        $paginator = $oauthScopes->execute($request->toData());

        return $this->paginated(
            $paginator,
            array_map(
                static fn (IamOauthScopes $oauthScope): array => OAuthScopeResource::make($oauthScope)->resolve($request),
                $paginator->items()
            )
        );
    }

    public function show(string $oauthScopeId, GetOAuthScopeDetailQuery $oauthScopes, Request $request): JsonResponse
    {
        $oauthScope = $oauthScopes->execute($oauthScopeId);

        if (! $oauthScope instanceof IamOauthScopes) {
            return $this->error('OAuth scope not found.', 404);
        }

        return $this->success(OAuthScopeResource::make($oauthScope)->resolve($request));
    }

    public function store(StoreOAuthScopeRequest $request, CreateOAuthScopeAction $action, IamActorResolver $actors): JsonResponse
    {
        Gate::authorize('create', IamOauthScopes::class);

        return $this->created(
            OAuthScopeResource::make(
                $action->execute($request->toData(), $actors->actorId($request))
            )->resolve($request)
        );
    }

    public function update(
        string $oauthScopeId,
        UpdateOAuthScopeRequest $request,
        UpdateOAuthScopeAction $action,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        Gate::authorize('update', $entities->oauthScope($oauthScopeId));

        return $this->success(
            OAuthScopeResource::make(
                $action->execute($oauthScopeId, $request->toData(), $actors->actorId($request))
            )->resolve($request),
            'OAuth scope updated successfully.'
        );
    }

    public function destroy(
        string $oauthScopeId,
        DeleteOAuthScopeAction $action,
        Request $request,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        Gate::authorize('delete', $entities->oauthScope($oauthScopeId));

        return $this->success(
            OAuthScopeResource::make(
                $action->execute($oauthScopeId, $actors->actorId($request))
            )->resolve($request),
            'OAuth scope deleted successfully.'
        );
    }

    public function activate(
        string $oauthScopeId,
        ActivateOAuthScopeAction $action,
        Request $request,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        Gate::authorize('activate', $entities->oauthScope($oauthScopeId));

        return $this->success(
            OAuthScopeResource::make(
                $action->execute($oauthScopeId, $actors->actorId($request))
            )->resolve($request),
            'OAuth scope activated successfully.'
        );
    }

    public function deactivate(
        string $oauthScopeId,
        DeactivateOAuthScopeAction $action,
        Request $request,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        Gate::authorize('deactivate', $entities->oauthScope($oauthScopeId));

        return $this->success(
            OAuthScopeResource::make(
                $action->execute($oauthScopeId, $actors->actorId($request))
            )->resolve($request),
            'OAuth scope deactivated successfully.'
        );
    }
}
