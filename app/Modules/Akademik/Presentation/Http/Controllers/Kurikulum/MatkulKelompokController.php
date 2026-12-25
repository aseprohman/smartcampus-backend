<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateMMatkulKelompokAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreMMatkulKelompokRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteMMatkulKelompokAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateMMatkulKelompokAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateMMatkulKelompokRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMMatkulKelompokDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMMatkulKelompokListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexMMatkulKelompokRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkulKelompok;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\MMatkulKelompokResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MatkulKelompokController extends ApiController
{
    public function index(
        IndexMMatkulKelompokRequest $request,
        GetMMatkulKelompokListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MMatkulKelompok::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MMatkulKelompok $model): array => MMatkulKelompokResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mMatkulKelompokId,
        GetMMatkulKelompokDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($mMatkulKelompokId);

        if (! $model instanceof MMatkulKelompok) {
            return $this->error('MMatkulKelompok not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MMatkulKelompokResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMMatkulKelompokRequest $request,
        CreateMMatkulKelompokAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MMatkulKelompok::class);

        return $this->created(
            MMatkulKelompokResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mMatkulKelompokId,
        UpdateMMatkulKelompokRequest $request,
        GetMMatkulKelompokDetailQuery $query,
        UpdateMMatkulKelompokAction $action,
    ): JsonResponse {
        $model = $query->execute($mMatkulKelompokId);

        if (! $model instanceof MMatkulKelompok) {
            return $this->error('MMatkulKelompok not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MMatkulKelompokResource::make(
                $action->execute(
                    id: (string) $mMatkulKelompokId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'MMatkulKelompok updated successfully.'
        );
    }

    public function destroy(
        string $mMatkulKelompokId,
        GetMMatkulKelompokDetailQuery $query,
        DeleteMMatkulKelompokAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mMatkulKelompokId);

        if (! $model instanceof MMatkulKelompok) {
            return $this->error('MMatkulKelompok not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MMatkulKelompokResource::make(
                $action->execute((string) $mMatkulKelompokId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MMatkulKelompok deleted successfully.'
        );
    }
}