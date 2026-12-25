<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Jadwal;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Jadwal\CreateJadwalKelasDosenAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\StoreJadwalKelasDosenRequest;
use App\Modules\Akademik\Application\Actions\Jadwal\DeleteJadwalKelasDosenAction;
use App\Modules\Akademik\Application\Actions\Jadwal\UpdateJadwalKelasDosenAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\UpdateJadwalKelasDosenRequest;
use App\Modules\Akademik\Application\Queries\Jadwal\GetJadwalKelasDosenDetailQuery;
use App\Modules\Akademik\Application\Queries\Jadwal\GetJadwalKelasDosenListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\IndexJadwalKelasDosenRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasDosen;
use App\Modules\Akademik\Presentation\Http\Resources\Jadwal\JadwalKelasDosenResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class KelasDosenController extends ApiController
{
    public function index(
        IndexJadwalKelasDosenRequest $request,
        GetJadwalKelasDosenListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', JadwalKelasDosen::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (JadwalKelasDosen $model): array => JadwalKelasDosenResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $jadwalKelasDosenId,
        GetJadwalKelasDosenDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($jadwalKelasDosenId);

        if (! $model instanceof JadwalKelasDosen) {
            return $this->error('JadwalKelasDosen not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(JadwalKelasDosenResource::make($model)->resolve(request()));
    }

    public function store(
        StoreJadwalKelasDosenRequest $request,
        CreateJadwalKelasDosenAction $action
    ): JsonResponse
    {
        Gate::authorize('create', JadwalKelasDosen::class);

        return $this->created(
            JadwalKelasDosenResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $jadwalKelasDosenId,
        UpdateJadwalKelasDosenRequest $request,
        GetJadwalKelasDosenDetailQuery $query,
        UpdateJadwalKelasDosenAction $action,
    ): JsonResponse {
        $model = $query->execute($jadwalKelasDosenId);

        if (! $model instanceof JadwalKelasDosen) {
            return $this->error('JadwalKelasDosen not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            JadwalKelasDosenResource::make(
                $action->execute(
                    id: (string) $jadwalKelasDosenId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'JadwalKelasDosen updated successfully.'
        );
    }

    public function destroy(
        string $jadwalKelasDosenId,
        GetJadwalKelasDosenDetailQuery $query,
        DeleteJadwalKelasDosenAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($jadwalKelasDosenId);

        if (! $model instanceof JadwalKelasDosen) {
            return $this->error('JadwalKelasDosen not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            JadwalKelasDosenResource::make(
                $action->execute((string) $jadwalKelasDosenId, $request->header('X-Request-Id'))
            )->resolve($request),
            'JadwalKelasDosen deleted successfully.'
        );
    }
}