<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateMMatkulSifatAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreMMatkulSifatRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteMMatkulSifatAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateMMatkulSifatAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateMMatkulSifatRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMMatkulSifatDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMMatkulSifatListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexMMatkulSifatRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkulSifat;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\MMatkulSifatResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MatkulKategoriController extends ApiController
{
    public function index(
        IndexMMatkulSifatRequest $request,
        GetMMatkulSifatListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MMatkulSifat::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MMatkulSifat $model): array => MMatkulSifatResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mMatkulSifatId,
        GetMMatkulSifatDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($mMatkulSifatId);

        if (! $model instanceof MMatkulSifat) {
            return $this->error('MMatkulSifat not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MMatkulSifatResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMMatkulSifatRequest $request,
        CreateMMatkulSifatAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MMatkulSifat::class);

        return $this->created(
            MMatkulSifatResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mMatkulSifatId,
        UpdateMMatkulSifatRequest $request,
        GetMMatkulSifatDetailQuery $query,
        UpdateMMatkulSifatAction $action,
    ): JsonResponse {
        $model = $query->execute($mMatkulSifatId);

        if (! $model instanceof MMatkulSifat) {
            return $this->error('MMatkulSifat not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MMatkulSifatResource::make(
                $action->execute(
                    id: (string) $mMatkulSifatId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'MMatkulSifat updated successfully.'
        );
    }

    public function destroy(
        string $mMatkulSifatId,
        GetMMatkulSifatDetailQuery $query,
        DeleteMMatkulSifatAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mMatkulSifatId);

        if (! $model instanceof MMatkulSifat) {
            return $this->error('MMatkulSifat not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MMatkulSifatResource::make(
                $action->execute((string) $mMatkulSifatId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MMatkulSifat deleted successfully.'
        );
    }
}