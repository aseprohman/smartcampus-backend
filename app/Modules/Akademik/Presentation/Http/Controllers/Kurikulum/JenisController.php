<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateMKurikulumJenisAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreMKurikulumJeniRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteMKurikulumJenisAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateMKurikulumJenisAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateMKurikulumJeniRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMKurikulumJenisDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMKurikulumJenisListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexMKurikulumJeniRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumJenis;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\MKurikulumJenisResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class JenisController extends ApiController
{
    public function index(
        IndexMKurikulumJeniRequest $request,
        GetMKurikulumJenisListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MKurikulumJenis::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MKurikulumJenis $model): array => MKurikulumJenisResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mKurikulumJeniId,
        GetMKurikulumJenisDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($mKurikulumJeniId);

        if (! $model instanceof MKurikulumJenis) {
            return $this->error('MKurikulumJeni not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MKurikulumJenisResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMKurikulumJeniRequest $request,
        CreateMKurikulumJenisAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MKurikulumJenis::class);

        return $this->created(
            MKurikulumJenisResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mKurikulumJeniId,
        UpdateMKurikulumJeniRequest $request,
        GetMKurikulumJenisDetailQuery $query,
        UpdateMKurikulumJenisAction $action,
    ): JsonResponse {
        $model = $query->execute($mKurikulumJeniId);

        if (! $model instanceof MKurikulumJenis) {
            return $this->error('MKurikulumJeni not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MKurikulumJenisResource::make(
                $action->execute(
                    id: (string) $mKurikulumJeniId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'MKurikulumJeni updated successfully.'
        );
    }

    public function destroy(
        string $mKurikulumJeniId,
        GetMKurikulumJenisDetailQuery $query,
        DeleteMKurikulumJenisAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mKurikulumJeniId);

        if (! $model instanceof MKurikulumJenis) {
            return $this->error('MKurikulumJeni not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MKurikulumJenisResource::make(
                $action->execute((string) $mKurikulumJeniId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MKurikulumJeni deleted successfully.'
        );
    }
}