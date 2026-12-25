<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\BulkUpsertMMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\BulkUpsertMMatkulRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateMMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreMMatkulRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteMMatkulAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateMMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateMMatkulRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMMatkulDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMMatkulListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexMMatkulRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\MMatkulResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MatkulController extends ApiController
{
    public function index(
        IndexMMatkulRequest $request,
        GetMMatkulListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MMatkul::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MMatkul $model): array => MMatkulResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mMatkulId,
        GetMMatkulDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($mMatkulId);

        if (! $model instanceof MMatkul) {
            return $this->error('MMatkul not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MMatkulResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMMatkulRequest $request,
        CreateMMatkulAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MMatkul::class);

        return $this->created(
            MMatkulResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mMatkulId,
        UpdateMMatkulRequest $request,
        GetMMatkulDetailQuery $query,
        UpdateMMatkulAction $action,
    ): JsonResponse {
        $model = $query->execute($mMatkulId);

        if (! $model instanceof MMatkul) {
            return $this->error('MMatkul not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MMatkulResource::make(
                $action->execute(
                    id: (string) $mMatkulId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'MMatkul updated successfully.'
        );
    }

    public function destroy(
        string $mMatkulId,
        GetMMatkulDetailQuery $query,
        DeleteMMatkulAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mMatkulId);

        if (! $model instanceof MMatkul) {
            return $this->error('MMatkul not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MMatkulResource::make(
                $action->execute((string) $mMatkulId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MMatkul deleted successfully.'
        );
    }

public function bulkUpsert(
        BulkUpsertMMatkulRequest $request,
        BulkUpsertMMatkulAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MMatkul::class);

        $records = $action->execute(
            $request->toData(),
            $request->header('X-Request-Id')
        );

        return $this->success(
            $records->map(fn (MMatkul $model): array => MMatkulResource::make($model)->resolve($request))->values()->all(),
            'MMatkul bulk upsert completed successfully.'
        );
    }
}