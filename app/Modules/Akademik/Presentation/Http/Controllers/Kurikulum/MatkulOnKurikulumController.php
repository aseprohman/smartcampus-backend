<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateMKurikulumMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreMKurikulumMatkulRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteMKurikulumMatkulAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateMKurikulumMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateMKurikulumMatkulRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMKurikulumMatkulDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMKurikulumMatkulListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexMKurikulumMatkulRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumMatkul;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\MKurikulumMatkulResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MatkulOnKurikulumController extends ApiController
{
    public function index(
        string $mKurikulumId,
        IndexMKurikulumMatkulRequest $request,
        GetMKurikulumMatkulListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MKurikulumMatkul::class);

        $paginator = $query->execute($request->toData(), [
                'id_kurikulum' => $mKurikulumId,
            ]);

        return $this->paginated($paginator, array_map(
            fn (MKurikulumMatkul $model): array => MKurikulumMatkulResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mKurikulumId,
        string $mKurikulumMatkulId,
        GetMKurikulumMatkulDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($mKurikulumMatkulId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof MKurikulumMatkul) {
            return $this->error('MKurikulumMatkul not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MKurikulumMatkulResource::make($model)->resolve(request()));
    }

    public function store(
        string $mKurikulumId,
        StoreMKurikulumMatkulRequest $request,
        CreateMKurikulumMatkulAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MKurikulumMatkul::class);

        $records = $action->execute(
            data: $request->toData(),
            actorId: $request->header('X-Request-Id'),
            forcedAttributes: [
                'id_kurikulum' => $mKurikulumId,
            ],
        );

        return $this->created(
            $records->map(
                fn (MKurikulumMatkul $model): array => MKurikulumMatkulResource::make($model)->resolve($request)
            )->values()->all(),
            'MKurikulumMatkul stored successfully.'
        );
    }

    public function update(
        string $mKurikulumId,
        string $mKurikulumMatkulId,
        UpdateMKurikulumMatkulRequest $request,
        GetMKurikulumMatkulDetailQuery $query,
        UpdateMKurikulumMatkulAction $action,
    ): JsonResponse {
        $model = $query->execute($mKurikulumMatkulId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof MKurikulumMatkul) {
            return $this->error('MKurikulumMatkul not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MKurikulumMatkulResource::make(
                $action->execute(
                    id: (string) $mKurikulumMatkulId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    constraints: [
                'id_kurikulum' => $mKurikulumId,
            ],
                    forcedAttributes: [
                'id_kurikulum' => $mKurikulumId,
            ],

                )
            )->resolve($request),
            'MKurikulumMatkul updated successfully.'
        );
    }

    public function destroy(
        string $mKurikulumId,
        string $mKurikulumMatkulId,
        GetMKurikulumMatkulDetailQuery $query,
        DeleteMKurikulumMatkulAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mKurikulumMatkulId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof MKurikulumMatkul) {
            return $this->error('MKurikulumMatkul not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MKurikulumMatkulResource::make(
                $action->execute((string) $mKurikulumMatkulId, $request->header('X-Request-Id'), [
                'id_kurikulum' => $mKurikulumId,
            ])
            )->resolve($request),
            'MKurikulumMatkul deleted successfully.'
        );
    }
}
