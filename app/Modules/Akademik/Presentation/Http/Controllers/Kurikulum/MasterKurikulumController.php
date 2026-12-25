<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateMKurikulumAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreMKurikulumRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteMKurikulumAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateMKurikulumAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateMKurikulumRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMKurikulumDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMKurikulumListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexMKurikulumRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulum;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\MKurikulumResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MasterKurikulumController extends ApiController
{
    public function index(
        IndexMKurikulumRequest $request,
        GetMKurikulumListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MKurikulum::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MKurikulum $model): array => MKurikulumResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mKurikulumId,
        GetMKurikulumDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($mKurikulumId);

        if (! $model instanceof MKurikulum) {
            return $this->error('MKurikulum not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MKurikulumResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMKurikulumRequest $request,
        CreateMKurikulumAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MKurikulum::class);

        return $this->created(
            MKurikulumResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mKurikulumId,
        UpdateMKurikulumRequest $request,
        GetMKurikulumDetailQuery $query,
        UpdateMKurikulumAction $action,
    ): JsonResponse {
        $model = $query->execute($mKurikulumId);

        if (! $model instanceof MKurikulum) {
            return $this->error('MKurikulum not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MKurikulumResource::make(
                $action->execute(
                    id: (string) $mKurikulumId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'MKurikulum updated successfully.'
        );
    }

    public function destroy(
        string $mKurikulumId,
        GetMKurikulumDetailQuery $query,
        DeleteMKurikulumAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mKurikulumId);

        if (! $model instanceof MKurikulum) {
            return $this->error('MKurikulum not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MKurikulumResource::make(
                $action->execute((string) $mKurikulumId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MKurikulum deleted successfully.'
        );
    }
}