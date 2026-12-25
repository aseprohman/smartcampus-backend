<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Aktivitas;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Aktivitas\CreateMahasiswaAktivitasPersonelAction;
use App\Modules\Akademik\Application\Actions\Aktivitas\DeleteMahasiswaAktivitasPersonelAction;
use App\Modules\Akademik\Application\Actions\Aktivitas\UpdateMahasiswaAktivitasPersonelAction;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMahasiswaAktivitasPersonelDetailQuery;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMahasiswaAktivitasPersonelListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasPersonel;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\IndexMahasiswaAktivitasPersonelRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\StoreMahasiswaAktivitasPersonelRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\UpdateMahasiswaAktivitasPersonelRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Aktivitas\MahasiswaAktivitasPersonelResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class PersonelController extends ApiController
{
    public function index(
        string $mahasiswaAktivitaId,
        IndexMahasiswaAktivitasPersonelRequest $request,
        GetMahasiswaAktivitasPersonelListQuery $query
    ): JsonResponse {
        Gate::authorize('viewAny', MahasiswaAktivitasPersonel::class);

        $paginator = $query->execute($request->toData(), [
            'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
        ]);

        return $this->paginated($paginator, array_map(
            fn (MahasiswaAktivitasPersonel $model): array => MahasiswaAktivitasPersonelResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mahasiswaAktivitaId,
        string $mahasiswaAktivitasPersonelId,
        GetMahasiswaAktivitasPersonelDetailQuery $query
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitasPersonelId, [
            'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
        ]);

        if (! $model instanceof MahasiswaAktivitasPersonel) {
            return $this->error('MahasiswaAktivitasPersonel not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MahasiswaAktivitasPersonelResource::make($model)->resolve(request()));
    }

    public function store(
        string $mahasiswaAktivitaId,
        StoreMahasiswaAktivitasPersonelRequest $request,
        CreateMahasiswaAktivitasPersonelAction $action
    ): JsonResponse {
        Gate::authorize('create', MahasiswaAktivitasPersonel::class);

        return $this->created(
            MahasiswaAktivitasPersonelResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    forcedAttributes: [
                        'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
                    ],

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mahasiswaAktivitaId,
        string $mahasiswaAktivitasPersonelId,
        UpdateMahasiswaAktivitasPersonelRequest $request,
        GetMahasiswaAktivitasPersonelDetailQuery $query,
        UpdateMahasiswaAktivitasPersonelAction $action,
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitasPersonelId, [
            'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
        ]);

        if (! $model instanceof MahasiswaAktivitasPersonel) {
            return $this->error('MahasiswaAktivitasPersonel not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MahasiswaAktivitasPersonelResource::make(
                $action->execute(
                    id: (string) $mahasiswaAktivitasPersonelId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    constraints: [
                        'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
                    ],
                    forcedAttributes: [
                        'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
                    ],

                )
            )->resolve($request),
            'MahasiswaAktivitasPersonel updated successfully.'
        );
    }

    public function destroy(
        string $mahasiswaAktivitaId,
        string $mahasiswaAktivitasPersonelId,
        GetMahasiswaAktivitasPersonelDetailQuery $query,
        DeleteMahasiswaAktivitasPersonelAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitasPersonelId, [
            'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
        ]);

        if (! $model instanceof MahasiswaAktivitasPersonel) {
            return $this->error('MahasiswaAktivitasPersonel not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MahasiswaAktivitasPersonelResource::make(
                $action->execute((string) $mahasiswaAktivitasPersonelId, $request->header('X-Request-Id'), [
                    'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
                ])
            )->resolve($request),
            'MahasiswaAktivitasPersonel deleted successfully.'
        );
    }
}
