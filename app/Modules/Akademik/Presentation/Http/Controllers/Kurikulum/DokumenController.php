<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateMKurikulumDokumenAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreMKurikulumDokumenRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteMKurikulumDokumenAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateMKurikulumDokumenAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateMKurikulumDokumenRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMKurikulumDokumenDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMKurikulumDokumenListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexMKurikulumDokumenRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumDokumen;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\MKurikulumDokumenResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class DokumenController extends ApiController
{
    public function index(
        string $mKurikulumId,
        IndexMKurikulumDokumenRequest $request,
        GetMKurikulumDokumenListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MKurikulumDokumen::class);

        $paginator = $query->execute($request->toData(), [
                'id_kurikulum' => $mKurikulumId,
            ]);

        return $this->paginated($paginator, array_map(
            fn (MKurikulumDokumen $model): array => MKurikulumDokumenResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mKurikulumId,
        string $mKurikulumDokumenId,
        GetMKurikulumDokumenDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($mKurikulumDokumenId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof MKurikulumDokumen) {
            return $this->error('MKurikulumDokumen not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MKurikulumDokumenResource::make($model)->resolve(request()));
    }

    public function store(
        string $mKurikulumId,
        StoreMKurikulumDokumenRequest $request,
        CreateMKurikulumDokumenAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MKurikulumDokumen::class);

        return $this->created(
            MKurikulumDokumenResource::make(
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
        string $mKurikulumDokumenId,
        UpdateMKurikulumDokumenRequest $request,
        GetMKurikulumDokumenDetailQuery $query,
        UpdateMKurikulumDokumenAction $action,
    ): JsonResponse {
        $model = $query->execute($mKurikulumDokumenId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof MKurikulumDokumen) {
            return $this->error('MKurikulumDokumen not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MKurikulumDokumenResource::make(
                $action->execute(
                    id: (string) $mKurikulumDokumenId,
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
            'MKurikulumDokumen updated successfully.'
        );
    }

    public function destroy(
        string $mKurikulumId,
        string $mKurikulumDokumenId,
        GetMKurikulumDokumenDetailQuery $query,
        DeleteMKurikulumDokumenAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mKurikulumDokumenId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof MKurikulumDokumen) {
            return $this->error('MKurikulumDokumen not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MKurikulumDokumenResource::make(
                $action->execute((string) $mKurikulumDokumenId, $request->header('X-Request-Id'), [
                'id_kurikulum' => $mKurikulumId,
            ])
            )->resolve($request),
            'MKurikulumDokumen deleted successfully.'
        );
    }
}