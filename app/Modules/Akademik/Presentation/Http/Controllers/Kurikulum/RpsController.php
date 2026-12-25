<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeRpsAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeRpRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteObeRpsAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeRpsAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeRpRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeRpsDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeRpsListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeRpRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRps;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeRpsResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class RpsController extends ApiController
{
    public function index(
        IndexObeRpRequest $request,
        GetObeRpsListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ObeRps::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (ObeRps $model): array => ObeRpsResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $obeRpId,
        GetObeRpsDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($obeRpId);

        if (! $model instanceof ObeRps) {
            return $this->error('ObeRp not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ObeRpsResource::make($model)->resolve(request()));
    }

    public function store(
        StoreObeRpRequest $request,
        CreateObeRpsAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeRps::class);

        return $this->created(
            ObeRpsResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $obeRpId,
        UpdateObeRpRequest $request,
        GetObeRpsDetailQuery $query,
        UpdateObeRpsAction $action,
    ): JsonResponse {
        $model = $query->execute($obeRpId);

        if (! $model instanceof ObeRps) {
            return $this->error('ObeRp not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ObeRpsResource::make(
                $action->execute(
                    id: (string) $obeRpId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'ObeRp updated successfully.'
        );
    }

    public function destroy(
        string $obeRpId,
        GetObeRpsDetailQuery $query,
        DeleteObeRpsAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($obeRpId);

        if (! $model instanceof ObeRps) {
            return $this->error('ObeRp not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ObeRpsResource::make(
                $action->execute((string) $obeRpId, $request->header('X-Request-Id'))
            )->resolve($request),
            'ObeRp deleted successfully.'
        );
    }
}