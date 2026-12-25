<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Master;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Master\CreateMTahunAkademikAction;
use App\Modules\Akademik\Presentation\Http\Requests\Master\StoreMTahunAkademikRequest;
use App\Modules\Akademik\Application\Actions\Master\DeleteMTahunAkademikAction;
use App\Modules\Akademik\Application\Actions\Master\UpdateMTahunAkademikAction;
use App\Modules\Akademik\Presentation\Http\Requests\Master\UpdateMTahunAkademikRequest;
use App\Modules\Akademik\Application\Queries\Master\GetMTahunAkademikDetailQuery;
use App\Modules\Akademik\Application\Queries\Master\GetMTahunAkademikListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Master\IndexMTahunAkademikRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use App\Modules\Akademik\Presentation\Http\Resources\Master\MTahunAkademikResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class TahunAkademikController extends ApiController
{
    public function index(
        IndexMTahunAkademikRequest $request,
        GetMTahunAkademikListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MTahunAkademik::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MTahunAkademik $model): array => MTahunAkademikResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mTahunAkademikId,
        GetMTahunAkademikDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($mTahunAkademikId);

        if (! $model instanceof MTahunAkademik) {
            return $this->error('MTahunAkademik not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MTahunAkademikResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMTahunAkademikRequest $request,
        CreateMTahunAkademikAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MTahunAkademik::class);

        return $this->created(
            MTahunAkademikResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mTahunAkademikId,
        UpdateMTahunAkademikRequest $request,
        GetMTahunAkademikDetailQuery $query,
        UpdateMTahunAkademikAction $action,
    ): JsonResponse {
        $model = $query->execute($mTahunAkademikId);

        if (! $model instanceof MTahunAkademik) {
            return $this->error('MTahunAkademik not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MTahunAkademikResource::make(
                $action->execute(
                    id: (string) $mTahunAkademikId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'MTahunAkademik updated successfully.'
        );
    }

    public function destroy(
        string $mTahunAkademikId,
        GetMTahunAkademikDetailQuery $query,
        DeleteMTahunAkademikAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mTahunAkademikId);

        if (! $model instanceof MTahunAkademik) {
            return $this->error('MTahunAkademik not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MTahunAkademikResource::make(
                $action->execute((string) $mTahunAkademikId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MTahunAkademik deleted successfully.'
        );
    }
}