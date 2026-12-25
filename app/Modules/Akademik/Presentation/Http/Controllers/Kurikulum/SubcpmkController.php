<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\BulkUpsertObeSubCpmkAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeSubCpmkAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeSubCpmkRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteObeSubCpmkAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeSubCpmkAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeSubCpmkRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeSubCpmkDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeSubCpmkListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeSubCpmkRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\BulkUpsertObeSubCpmkRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeSubCpmk;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeSubCpmkResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class SubcpmkController extends ApiController
{
    public function index(
        IndexObeSubCpmkRequest $request,
        GetObeSubCpmkListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ObeSubCpmk::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (ObeSubCpmk $model): array => ObeSubCpmkResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $obeSubCpmkId,
        GetObeSubCpmkDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($obeSubCpmkId);

        if (! $model instanceof ObeSubCpmk) {
            return $this->error('ObeSubCpmk not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ObeSubCpmkResource::make($model)->resolve(request()));
    }

    public function store(
        StoreObeSubCpmkRequest $request,
        CreateObeSubCpmkAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeSubCpmk::class);

        return $this->created(
            ObeSubCpmkResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $obeSubCpmkId,
        UpdateObeSubCpmkRequest $request,
        GetObeSubCpmkDetailQuery $query,
        UpdateObeSubCpmkAction $action,
    ): JsonResponse {
        $model = $query->execute($obeSubCpmkId);

        if (! $model instanceof ObeSubCpmk) {
            return $this->error('ObeSubCpmk not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ObeSubCpmkResource::make(
                $action->execute(
                    id: (string) $obeSubCpmkId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'ObeSubCpmk updated successfully.'
        );
    }

    public function destroy(
        string $obeSubCpmkId,
        GetObeSubCpmkDetailQuery $query,
        DeleteObeSubCpmkAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($obeSubCpmkId);

        if (! $model instanceof ObeSubCpmk) {
            return $this->error('ObeSubCpmk not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ObeSubCpmkResource::make(
                $action->execute((string) $obeSubCpmkId, $request->header('X-Request-Id'))
            )->resolve($request),
            'ObeSubCpmk deleted successfully.'
        );
    }

    public function bulkUpsert(
        BulkUpsertObeSubCpmkRequest $request,
        BulkUpsertObeSubCpmkAction $action,
    ): JsonResponse {
        Gate::authorize('create', ObeSubCpmk::class);

        $records = $action->execute(
            $request->toData(),
            $request->header('X-Request-Id'),
        );

        return $this->success(
            $records
                ->map(fn (ObeSubCpmk $model): array => ObeSubCpmkResource::make($model)->resolve($request))
                ->values()
                ->all(),
            'ObeSubCpmk bulk upsert completed successfully.',
        );
    }
}
