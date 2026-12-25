<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeRpsPertemuanCpmkAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeRpsPertemuanCpmkRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteObeRpsPertemuanCpmkAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeRpsPertemuanCpmkAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeRpsPertemuanCpmkRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeRpsPertemuanCpmkDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeRpsPertemuanCpmkListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeRpsPertemuanCpmkRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRpsPertemuanCpmk;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeRpsPertemuanCpmkResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class RpsPertemuanCpmkController extends ApiController
{
    public function index(
        IndexObeRpsPertemuanCpmkRequest $request,
        GetObeRpsPertemuanCpmkListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ObeRpsPertemuanCpmk::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (ObeRpsPertemuanCpmk $model): array => ObeRpsPertemuanCpmkResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $obeRpsPertemuanCpmkId,
        GetObeRpsPertemuanCpmkDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($obeRpsPertemuanCpmkId);

        if (! $model instanceof ObeRpsPertemuanCpmk) {
            return $this->error('ObeRpsPertemuanCpmk not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ObeRpsPertemuanCpmkResource::make($model)->resolve(request()));
    }

    public function store(
        StoreObeRpsPertemuanCpmkRequest $request,
        CreateObeRpsPertemuanCpmkAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeRpsPertemuanCpmk::class);

        return $this->created(
            ObeRpsPertemuanCpmkResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $obeRpsPertemuanCpmkId,
        UpdateObeRpsPertemuanCpmkRequest $request,
        GetObeRpsPertemuanCpmkDetailQuery $query,
        UpdateObeRpsPertemuanCpmkAction $action,
    ): JsonResponse {
        $model = $query->execute($obeRpsPertemuanCpmkId);

        if (! $model instanceof ObeRpsPertemuanCpmk) {
            return $this->error('ObeRpsPertemuanCpmk not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ObeRpsPertemuanCpmkResource::make(
                $action->execute(
                    id: (string) $obeRpsPertemuanCpmkId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'ObeRpsPertemuanCpmk updated successfully.'
        );
    }

    public function destroy(
        string $obeRpsPertemuanCpmkId,
        GetObeRpsPertemuanCpmkDetailQuery $query,
        DeleteObeRpsPertemuanCpmkAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($obeRpsPertemuanCpmkId);

        if (! $model instanceof ObeRpsPertemuanCpmk) {
            return $this->error('ObeRpsPertemuanCpmk not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ObeRpsPertemuanCpmkResource::make(
                $action->execute((string) $obeRpsPertemuanCpmkId, $request->header('X-Request-Id'))
            )->resolve($request),
            'ObeRpsPertemuanCpmk deleted successfully.'
        );
    }
}