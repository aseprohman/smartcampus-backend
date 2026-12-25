<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\BulkUpsertObeCpmkAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\BulkUpsertObeCpmkRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeCpmkAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeCpmkRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteObeCpmkAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeCpmkAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeCpmkRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeCpmkDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeCpmkListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeCpmkRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmk;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeCpmkResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class CpmkController extends ApiController
{
    public function index(
        IndexObeCpmkRequest $request,
        GetObeCpmkListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ObeCpmk::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (ObeCpmk $model): array => ObeCpmkResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $obeCpmkId,
        GetObeCpmkDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($obeCpmkId);

        if (! $model instanceof ObeCpmk) {
            return $this->error('ObeCpmk not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ObeCpmkResource::make($model)->resolve(request()));
    }

    public function store(
        StoreObeCpmkRequest $request,
        CreateObeCpmkAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeCpmk::class);

        return $this->created(
            ObeCpmkResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $obeCpmkId,
        UpdateObeCpmkRequest $request,
        GetObeCpmkDetailQuery $query,
        UpdateObeCpmkAction $action,
    ): JsonResponse {
        $model = $query->execute($obeCpmkId);

        if (! $model instanceof ObeCpmk) {
            return $this->error('ObeCpmk not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ObeCpmkResource::make(
                $action->execute(
                    id: (string) $obeCpmkId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'ObeCpmk updated successfully.'
        );
    }

    public function destroy(
        string $obeCpmkId,
        GetObeCpmkDetailQuery $query,
        DeleteObeCpmkAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($obeCpmkId);

        if (! $model instanceof ObeCpmk) {
            return $this->error('ObeCpmk not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ObeCpmkResource::make(
                $action->execute((string) $obeCpmkId, $request->header('X-Request-Id'))
            )->resolve($request),
            'ObeCpmk deleted successfully.'
        );
    }

public function bulkUpsert(
        BulkUpsertObeCpmkRequest $request,
        BulkUpsertObeCpmkAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeCpmk::class);

        $records = $action->execute(
            $request->toData(),
            $request->header('X-Request-Id')
        );

        return $this->success(
            $records->map(fn (ObeCpmk $model): array => ObeCpmkResource::make($model)->resolve($request))->values()->all(),
            'ObeCpmk bulk upsert completed successfully.'
        );
    }
}