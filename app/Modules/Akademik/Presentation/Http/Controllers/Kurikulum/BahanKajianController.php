<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeBahanKajianAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeBahanKajianRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteObeBahanKajianAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeBahanKajianAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeBahanKajianRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeBahanKajianDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeBahanKajianListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeBahanKajianRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeBahanKajian;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeBahanKajianResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class BahanKajianController extends ApiController
{
    public function index(
        string $mKurikulumId,
        IndexObeBahanKajianRequest $request,
        GetObeBahanKajianListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ObeBahanKajian::class);

        $paginator = $query->execute($request->toData(), [
                'id_kurikulum' => $mKurikulumId,
            ]);

        return $this->paginated($paginator, array_map(
            fn (ObeBahanKajian $model): array => ObeBahanKajianResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mKurikulumId,
        string $obeBahanKajianId,
        GetObeBahanKajianDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($obeBahanKajianId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof ObeBahanKajian) {
            return $this->error('ObeBahanKajian not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ObeBahanKajianResource::make($model)->resolve(request()));
    }

    public function store(
        string $mKurikulumId,
        StoreObeBahanKajianRequest $request,
        CreateObeBahanKajianAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeBahanKajian::class);

        return $this->created(
            ObeBahanKajianResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    forcedAttributes: [
                'id_kurikulum' => $mKurikulumId,
            ],
                    idFileFile: $request->idFileFile(),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mKurikulumId,
        string $obeBahanKajianId,
        UpdateObeBahanKajianRequest $request,
        GetObeBahanKajianDetailQuery $query,
        UpdateObeBahanKajianAction $action,
    ): JsonResponse {
        $model = $query->execute($obeBahanKajianId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof ObeBahanKajian) {
            return $this->error('ObeBahanKajian not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ObeBahanKajianResource::make(
                $action->execute(
                    id: (string) $obeBahanKajianId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    constraints: [
                'id_kurikulum' => $mKurikulumId,
            ],
                    forcedAttributes: [
                'id_kurikulum' => $mKurikulumId,
            ],
                    idFileFile: $request->idFileFile(),

                )
            )->resolve($request),
            'ObeBahanKajian updated successfully.'
        );
    }

    public function destroy(
        string $mKurikulumId,
        string $obeBahanKajianId,
        GetObeBahanKajianDetailQuery $query,
        DeleteObeBahanKajianAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($obeBahanKajianId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof ObeBahanKajian) {
            return $this->error('ObeBahanKajian not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ObeBahanKajianResource::make(
                $action->execute((string) $obeBahanKajianId, $request->header('X-Request-Id'), [
                'id_kurikulum' => $mKurikulumId,
            ])
            )->resolve($request),
            'ObeBahanKajian deleted successfully.'
        );
    }
}