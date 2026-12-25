<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Aktivitas;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Aktivitas\CreateMahasiswaAktivitasLaporanAction;
use App\Modules\Akademik\Application\Actions\Aktivitas\DeleteMahasiswaAktivitasLaporanAction;
use App\Modules\Akademik\Application\Actions\Aktivitas\UpdateMahasiswaAktivitasLaporanAction;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMahasiswaAktivitasLaporanDetailQuery;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMahasiswaAktivitasLaporanListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLaporan;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\IndexMahasiswaAktivitasLaporanRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\StoreMahasiswaAktivitasLaporanRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\UpdateMahasiswaAktivitasLaporanRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Aktivitas\MahasiswaAktivitasLaporanResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class LaporanController extends ApiController
{
    public function index(
        string $mahasiswaAktivitaId,
        IndexMahasiswaAktivitasLaporanRequest $request,
        GetMahasiswaAktivitasLaporanListQuery $query
    ): JsonResponse {
        Gate::authorize('viewAny', MahasiswaAktivitasLaporan::class);

        $paginator = $query->execute($request->toData(), [
            'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
        ]);

        return $this->paginated($paginator, array_map(
            fn (MahasiswaAktivitasLaporan $model): array => MahasiswaAktivitasLaporanResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mahasiswaAktivitaId,
        string $mahasiswaAktivitasLaporanId,
        GetMahasiswaAktivitasLaporanDetailQuery $query
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitasLaporanId, [
            'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
        ]);

        if (! $model instanceof MahasiswaAktivitasLaporan) {
            return $this->error('MahasiswaAktivitasLaporan not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MahasiswaAktivitasLaporanResource::make($model)->resolve(request()));
    }

    public function store(
        string $mahasiswaAktivitaId,
        StoreMahasiswaAktivitasLaporanRequest $request,
        CreateMahasiswaAktivitasLaporanAction $action
    ): JsonResponse {
        Gate::authorize('create', MahasiswaAktivitasLaporan::class);

        return $this->created(
            MahasiswaAktivitasLaporanResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    forcedAttributes: [
                        'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
                    ],
                    idFileLaporanFile: $request->idFileLaporanFile(),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mahasiswaAktivitaId,
        string $mahasiswaAktivitasLaporanId,
        UpdateMahasiswaAktivitasLaporanRequest $request,
        GetMahasiswaAktivitasLaporanDetailQuery $query,
        UpdateMahasiswaAktivitasLaporanAction $action,
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitasLaporanId, [
            'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
        ]);

        if (! $model instanceof MahasiswaAktivitasLaporan) {
            return $this->error('MahasiswaAktivitasLaporan not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MahasiswaAktivitasLaporanResource::make(
                $action->execute(
                    id: (string) $mahasiswaAktivitasLaporanId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    constraints: [
                        'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
                    ],
                    forcedAttributes: [
                        'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
                    ],
                    idFileLaporanFile: $request->idFileLaporanFile(),

                )
            )->resolve($request),
            'MahasiswaAktivitasLaporan updated successfully.'
        );
    }

    public function destroy(
        string $mahasiswaAktivitaId,
        string $mahasiswaAktivitasLaporanId,
        GetMahasiswaAktivitasLaporanDetailQuery $query,
        DeleteMahasiswaAktivitasLaporanAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitasLaporanId, [
            'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
        ]);

        if (! $model instanceof MahasiswaAktivitasLaporan) {
            return $this->error('MahasiswaAktivitasLaporan not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MahasiswaAktivitasLaporanResource::make(
                $action->execute((string) $mahasiswaAktivitasLaporanId, $request->header('X-Request-Id'), [
                    'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
                ])
            )->resolve($request),
            'MahasiswaAktivitasLaporan deleted successfully.'
        );
    }
}
