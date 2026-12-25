<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Jadwal;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Jadwal\CreateJadwalKelasMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\StoreJadwalKelasMatkulRequest;
use App\Modules\Akademik\Application\Actions\Jadwal\DeleteJadwalKelasMatkulAction;
use App\Modules\Akademik\Application\Actions\Jadwal\UpdateJadwalKelasMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\UpdateJadwalKelasMatkulRequest;
use App\Modules\Akademik\Application\Queries\Jadwal\GetJadwalKelasMatkulDetailQuery;
use App\Modules\Akademik\Application\Queries\Jadwal\GetJadwalKelasMatkulListQuery;
use App\Modules\Akademik\Application\Queries\Jadwal\GetJadwalKelasWidgetQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\IndexJadwalKelasMatkulRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\JadwalKelasWidgetRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkul;
use App\Modules\Akademik\Presentation\Http\Resources\Jadwal\JadwalKelasMatkulResource;
use App\Modules\Akademik\Presentation\Http\Resources\Jadwal\JadwalKelasWidgetResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class KelasController extends ApiController
{
    public function index(
        IndexJadwalKelasMatkulRequest $request,
        GetJadwalKelasMatkulListQuery $query
    ): JsonResponse
    {
        //die('tes');
        Gate::authorize('viewAny', JadwalKelasMatkul::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (JadwalKelasMatkul $model): array => JadwalKelasMatkulResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function widget(
        JadwalKelasWidgetRequest $request,
        GetJadwalKelasWidgetQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewWidget', JadwalKelasMatkul::class);

        return $this->success(
            JadwalKelasWidgetResource::make($query->execute($request->toFilters()))->resolve($request),
            'Jadwal kelas widget retrieved successfully.'
        );
    }

    public function show(
        string $jadwalKelasMatkulId,
        GetJadwalKelasMatkulDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($jadwalKelasMatkulId);

        if (! $model instanceof JadwalKelasMatkul) {
            return $this->error('JadwalKelasMatkul not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(JadwalKelasMatkulResource::make($model)->resolve(request()));
    }

    public function store(
        StoreJadwalKelasMatkulRequest $request,
        CreateJadwalKelasMatkulAction $action
    ): JsonResponse
    {
        Gate::authorize('create', JadwalKelasMatkul::class);

        return $this->created(
            JadwalKelasMatkulResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $jadwalKelasMatkulId,
        UpdateJadwalKelasMatkulRequest $request,
        GetJadwalKelasMatkulDetailQuery $query,
        UpdateJadwalKelasMatkulAction $action,
    ): JsonResponse {
        $model = $query->execute($jadwalKelasMatkulId);

        if (! $model instanceof JadwalKelasMatkul) {
            return $this->error('JadwalKelasMatkul not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            JadwalKelasMatkulResource::make(
                $action->execute(
                    id: (string) $jadwalKelasMatkulId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'JadwalKelasMatkul updated successfully.'
        );
    }

    public function destroy(
        string $jadwalKelasMatkulId,
        GetJadwalKelasMatkulDetailQuery $query,
        DeleteJadwalKelasMatkulAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($jadwalKelasMatkulId);

        if (! $model instanceof JadwalKelasMatkul) {
            return $this->error('JadwalKelasMatkul not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            JadwalKelasMatkulResource::make(
                $action->execute((string) $jadwalKelasMatkulId, $request->header('X-Request-Id'))
            )->resolve($request),
            'JadwalKelasMatkul deleted successfully.'
        );
    }
}
