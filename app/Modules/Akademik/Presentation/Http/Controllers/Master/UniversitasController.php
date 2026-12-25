<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Master;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Master\BulkUpsertMPerguruanTinggiAction;
use App\Modules\Akademik\Presentation\Http\Requests\Master\BulkUpsertMPerguruanTinggiRequest;
use App\Modules\Akademik\Application\Actions\Master\CreateMPerguruanTinggiAction;
use App\Modules\Akademik\Presentation\Http\Requests\Master\StoreMPerguruanTinggiRequest;
use App\Modules\Akademik\Application\Actions\Master\DeleteMPerguruanTinggiAction;
use App\Modules\Akademik\Application\Actions\Master\UpdateMPerguruanTinggiAction;
use App\Modules\Akademik\Presentation\Http\Requests\Master\UpdateMPerguruanTinggiRequest;
use App\Modules\Akademik\Application\Queries\Master\GetMPerguruanTinggiDetailQuery;
use App\Modules\Akademik\Application\Queries\Master\GetMPerguruanTinggiListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Master\IndexMPerguruanTinggiRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MPerguruanTinggi;
use App\Modules\Akademik\Presentation\Http\Resources\Master\MPerguruanTinggiResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class UniversitasController extends ApiController
{
    public function index(
        IndexMPerguruanTinggiRequest $request,
        GetMPerguruanTinggiListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MPerguruanTinggi::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MPerguruanTinggi $model): array => MPerguruanTinggiResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mPerguruanTinggiId,
        GetMPerguruanTinggiDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($mPerguruanTinggiId);

        if (! $model instanceof MPerguruanTinggi) {
            return $this->error('MPerguruanTinggi not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MPerguruanTinggiResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMPerguruanTinggiRequest $request,
        CreateMPerguruanTinggiAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MPerguruanTinggi::class);

        return $this->created(
            MPerguruanTinggiResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mPerguruanTinggiId,
        UpdateMPerguruanTinggiRequest $request,
        GetMPerguruanTinggiDetailQuery $query,
        UpdateMPerguruanTinggiAction $action,
    ): JsonResponse {
        $model = $query->execute($mPerguruanTinggiId);

        if (! $model instanceof MPerguruanTinggi) {
            return $this->error('MPerguruanTinggi not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MPerguruanTinggiResource::make(
                $action->execute(
                    id: (string) $mPerguruanTinggiId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'MPerguruanTinggi updated successfully.'
        );
    }

    public function destroy(
        string $mPerguruanTinggiId,
        GetMPerguruanTinggiDetailQuery $query,
        DeleteMPerguruanTinggiAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mPerguruanTinggiId);

        if (! $model instanceof MPerguruanTinggi) {
            return $this->error('MPerguruanTinggi not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MPerguruanTinggiResource::make(
                $action->execute((string) $mPerguruanTinggiId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MPerguruanTinggi deleted successfully.'
        );
    }

public function bulkUpsert(
        BulkUpsertMPerguruanTinggiRequest $request,
        BulkUpsertMPerguruanTinggiAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MPerguruanTinggi::class);

        $records = $action->execute(
            $request->toData(),
            $request->header('X-Request-Id')
        );

        return $this->success(
            $records->map(fn (MPerguruanTinggi $model): array => MPerguruanTinggiResource::make($model)->resolve($request))->values()->all(),
            'MPerguruanTinggi bulk upsert completed successfully.'
        );
    }
}