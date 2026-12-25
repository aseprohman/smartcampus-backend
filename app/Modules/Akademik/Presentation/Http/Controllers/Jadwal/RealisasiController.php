<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Jadwal;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Jadwal\CreateJadwalKelasMatkulRealisasiAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\StoreJadwalKelasMatkulRealisasiRequest;
use App\Modules\Akademik\Application\Actions\Jadwal\DeleteJadwalKelasMatkulRealisasiAction;
use App\Modules\Akademik\Application\Actions\Jadwal\UpdateJadwalKelasMatkulRealisasiAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\UpdateJadwalKelasMatkulRealisasiRequest;
use App\Modules\Akademik\Application\Queries\Jadwal\GetJadwalKelasMatkulRealisasiDetailQuery;
use App\Modules\Akademik\Application\Queries\Jadwal\GetJadwalKelasMatkulRealisasiListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\IndexJadwalKelasMatkulRealisasiRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkulRealisasi;
use App\Modules\Akademik\Presentation\Http\Resources\Jadwal\JadwalKelasMatkulRealisasiResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class RealisasiController extends ApiController
{
    public function index(
        IndexJadwalKelasMatkulRealisasiRequest $request,
        GetJadwalKelasMatkulRealisasiListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', JadwalKelasMatkulRealisasi::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (JadwalKelasMatkulRealisasi $model): array => JadwalKelasMatkulRealisasiResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $jadwalKelasMatkulRealisasiId,
        GetJadwalKelasMatkulRealisasiDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($jadwalKelasMatkulRealisasiId);

        if (! $model instanceof JadwalKelasMatkulRealisasi) {
            return $this->error('JadwalKelasMatkulRealisasi not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(JadwalKelasMatkulRealisasiResource::make($model)->resolve(request()));
    }

    public function store(
        StoreJadwalKelasMatkulRealisasiRequest $request,
        CreateJadwalKelasMatkulRealisasiAction $action
    ): JsonResponse
    {
        Gate::authorize('create', JadwalKelasMatkulRealisasi::class);

        return $this->created(
            JadwalKelasMatkulRealisasiResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $jadwalKelasMatkulRealisasiId,
        UpdateJadwalKelasMatkulRealisasiRequest $request,
        GetJadwalKelasMatkulRealisasiDetailQuery $query,
        UpdateJadwalKelasMatkulRealisasiAction $action,
    ): JsonResponse {
        $model = $query->execute($jadwalKelasMatkulRealisasiId);

        if (! $model instanceof JadwalKelasMatkulRealisasi) {
            return $this->error('JadwalKelasMatkulRealisasi not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            JadwalKelasMatkulRealisasiResource::make(
                $action->execute(
                    id: (string) $jadwalKelasMatkulRealisasiId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'JadwalKelasMatkulRealisasi updated successfully.'
        );
    }

    public function destroy(
        string $jadwalKelasMatkulRealisasiId,
        GetJadwalKelasMatkulRealisasiDetailQuery $query,
        DeleteJadwalKelasMatkulRealisasiAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($jadwalKelasMatkulRealisasiId);

        if (! $model instanceof JadwalKelasMatkulRealisasi) {
            return $this->error('JadwalKelasMatkulRealisasi not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            JadwalKelasMatkulRealisasiResource::make(
                $action->execute((string) $jadwalKelasMatkulRealisasiId, $request->header('X-Request-Id'))
            )->resolve($request),
            'JadwalKelasMatkulRealisasi deleted successfully.'
        );
    }
}