<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Aktivitas;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Aktivitas\CreateMahasiswaAktivitasLogbookDokumentasiAction;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\StoreMahasiswaAktivitasLogbookDokumentasiRequest;
use App\Modules\Akademik\Application\Actions\Aktivitas\DeleteMahasiswaAktivitasLogbookDokumentasiAction;
use App\Modules\Akademik\Application\Actions\Aktivitas\UpdateMahasiswaAktivitasLogbookDokumentasiAction;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\UpdateMahasiswaAktivitasLogbookDokumentasiRequest;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMahasiswaAktivitasLogbookDokumentasiDetailQuery;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMahasiswaAktivitasLogbookDokumentasiListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\IndexMahasiswaAktivitasLogbookDokumentasiRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbookDokumentasi;
use App\Modules\Akademik\Presentation\Http\Resources\Aktivitas\MahasiswaAktivitasLogbookDokumentasiResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class DokumentasiController extends ApiController
{
    public function index(
        string $mahasiswaAktivitasLogbookId,
        IndexMahasiswaAktivitasLogbookDokumentasiRequest $request,
        GetMahasiswaAktivitasLogbookDokumentasiListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MahasiswaAktivitasLogbookDokumentasi::class);

        $paginator = $query->execute($request->toData(), [
                'id_mahasiswa_aktivitas_logbook' => $mahasiswaAktivitasLogbookId,
            ]);

        return $this->paginated($paginator, array_map(
            fn (MahasiswaAktivitasLogbookDokumentasi $model): array => MahasiswaAktivitasLogbookDokumentasiResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mahasiswaAktivitasLogbookId,
        string $dokumentasiId,
        GetMahasiswaAktivitasLogbookDokumentasiDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($dokumentasiId, [
                'id_mahasiswa_aktivitas_logbook' => $mahasiswaAktivitasLogbookId,
            ]);

        if (! $model instanceof MahasiswaAktivitasLogbookDokumentasi) {
            return $this->error('MahasiswaAktivitasLogbookDokumentasi not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MahasiswaAktivitasLogbookDokumentasiResource::make($model)->resolve(request()));
    }

    public function store(
        string $mahasiswaAktivitasLogbookId,
        StoreMahasiswaAktivitasLogbookDokumentasiRequest $request,
        CreateMahasiswaAktivitasLogbookDokumentasiAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MahasiswaAktivitasLogbookDokumentasi::class);

        return $this->created(
            MahasiswaAktivitasLogbookDokumentasiResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    forcedAttributes: [
                'id_mahasiswa_aktivitas_logbook' => $mahasiswaAktivitasLogbookId,
            ],
                    idFileFile: $request->idFileFile(),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mahasiswaAktivitasLogbookId,
        string $dokumentasiId,
        UpdateMahasiswaAktivitasLogbookDokumentasiRequest $request,
        GetMahasiswaAktivitasLogbookDokumentasiDetailQuery $query,
        UpdateMahasiswaAktivitasLogbookDokumentasiAction $action,
    ): JsonResponse {
        $model = $query->execute($dokumentasiId, [
                'id_mahasiswa_aktivitas_logbook' => $mahasiswaAktivitasLogbookId,
            ]);

        if (! $model instanceof MahasiswaAktivitasLogbookDokumentasi) {
            return $this->error('MahasiswaAktivitasLogbookDokumentasi not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MahasiswaAktivitasLogbookDokumentasiResource::make(
                $action->execute(
                    id: (string) $dokumentasiId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    constraints: [
                'id_mahasiswa_aktivitas_logbook' => $mahasiswaAktivitasLogbookId,
            ],
                    forcedAttributes: [
                'id_mahasiswa_aktivitas_logbook' => $mahasiswaAktivitasLogbookId,
            ],
                    idFileFile: $request->idFileFile(),

                )
            )->resolve($request),
            'MahasiswaAktivitasLogbookDokumentasi updated successfully.'
        );
    }

    public function destroy(
        string $mahasiswaAktivitasLogbookId,
        string $dokumentasiId,
        GetMahasiswaAktivitasLogbookDokumentasiDetailQuery $query,
        DeleteMahasiswaAktivitasLogbookDokumentasiAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($dokumentasiId, [
                'id_mahasiswa_aktivitas_logbook' => $mahasiswaAktivitasLogbookId,
            ]);

        if (! $model instanceof MahasiswaAktivitasLogbookDokumentasi) {
            return $this->error('MahasiswaAktivitasLogbookDokumentasi not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MahasiswaAktivitasLogbookDokumentasiResource::make(
                $action->execute((string) $dokumentasiId, $request->header('X-Request-Id'), [
                'id_mahasiswa_aktivitas_logbook' => $mahasiswaAktivitasLogbookId,
            ])
            )->resolve($request),
            'MahasiswaAktivitasLogbookDokumentasi deleted successfully.'
        );
    }
}