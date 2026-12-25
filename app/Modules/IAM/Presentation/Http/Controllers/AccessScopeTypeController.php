<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\ActivateAccessScopeTypeAction;
use App\Modules\IAM\Application\Actions\CreateAccessScopeTypeAction;
use App\Modules\IAM\Application\Actions\DeactivateAccessScopeTypeAction;
use App\Modules\IAM\Application\Actions\DeleteAccessScopeTypeAction;
use App\Modules\IAM\Application\Actions\UpdateAccessScopeTypeAction;
use App\Modules\IAM\Application\Queries\GetAccessScopeTypeDetailQuery;
use App\Modules\IAM\Application\Queries\GetAccessScopeTypeListQuery;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Application\Services\IamEntityResolver;
use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;
use App\Modules\IAM\Presentation\Http\Requests\IndexAccessScopeTypeRequest;
use App\Modules\IAM\Presentation\Http\Requests\StoreAccessScopeTypeRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdateAccessScopeTypeRequest;
use App\Modules\IAM\Presentation\Http\Resources\AccessScopeTypeResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class AccessScopeTypeController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk Access Scope Type.';

    public function index(IndexAccessScopeTypeRequest $request, GetAccessScopeTypeListQuery $accessScopeTypes): JsonResponse
    {
        $paginator = $accessScopeTypes->execute($request->toData());

        return $this->paginated(
            $paginator,
            array_map(
                static fn (IamAccessScopeTypes $accessScopeType): array => AccessScopeTypeResource::make($accessScopeType)->resolve($request),
                $paginator->items()
            )
        );
    }

    public function show(string $accessScopeTypeId, GetAccessScopeTypeDetailQuery $accessScopeTypes, Request $request): JsonResponse
    {
        $accessScopeType = $accessScopeTypes->execute($accessScopeTypeId);

        if (! $accessScopeType instanceof IamAccessScopeTypes) {
            return $this->error('Access scope type not found.', 404);
        }

        return $this->success(AccessScopeTypeResource::make($accessScopeType)->resolve($request));
    }

    public function store(StoreAccessScopeTypeRequest $request, CreateAccessScopeTypeAction $action, IamActorResolver $actors): JsonResponse
    {
        Gate::authorize('create', IamAccessScopeTypes::class);

        return $this->created(
            AccessScopeTypeResource::make(
                $action->execute($request->toData(), $actors->actorId($request))
            )->resolve($request)
        );
    }

    public function update(
        string $accessScopeTypeId,
        UpdateAccessScopeTypeRequest $request,
        UpdateAccessScopeTypeAction $action,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        Gate::authorize('update', $entities->accessScopeType($accessScopeTypeId));

        return $this->success(
            AccessScopeTypeResource::make(
                $action->execute($accessScopeTypeId, $request->toData(), $actors->actorId($request))
            )->resolve($request),
            'Access scope type updated successfully.'
        );
    }

    public function destroy(
        string $accessScopeTypeId,
        DeleteAccessScopeTypeAction $action,
        Request $request,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        Gate::authorize('delete', $entities->accessScopeType($accessScopeTypeId));

        return $this->success(
            AccessScopeTypeResource::make(
                $action->execute($accessScopeTypeId, $actors->actorId($request))
            )->resolve($request),
            'Access scope type deleted successfully.'
        );
    }

    public function activate(
        string $accessScopeTypeId,
        ActivateAccessScopeTypeAction $action,
        Request $request,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        Gate::authorize('activate', $entities->accessScopeType($accessScopeTypeId));

        return $this->success(
            AccessScopeTypeResource::make(
                $action->execute($accessScopeTypeId, $actors->actorId($request))
            )->resolve($request),
            'Access scope type activated successfully.'
        );
    }

    public function deactivate(
        string $accessScopeTypeId,
        DeactivateAccessScopeTypeAction $action,
        Request $request,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        Gate::authorize('deactivate', $entities->accessScopeType($accessScopeTypeId));

        return $this->success(
            AccessScopeTypeResource::make(
                $action->execute($accessScopeTypeId, $actors->actorId($request))
            )->resolve($request),
            'Access scope type deactivated successfully.'
        );
    }
}
