<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Aktivitas;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Aktivitas\CreateMahasiswaAktivitasPembimbingAction;
use App\Modules\Akademik\Application\Actions\Aktivitas\DeleteMahasiswaAktivitasPembimbingAction;
use App\Modules\Akademik\Application\Actions\Aktivitas\UpdateMahasiswaAktivitasPembimbingAction;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMahasiswaAktivitasPembimbingDetailQuery;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMahasiswaAktivitasPembimbingListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasPembimbing;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\IndexMahasiswaAktivitasPembimbingRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\StoreMahasiswaAktivitasPembimbingRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\UpdateMahasiswaAktivitasPembimbingRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Aktivitas\MahasiswaAktivitasPembimbingResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class PembimbingController extends ApiController
{
    public function index(
        string $mahasiswaAktivitaId,
        IndexMahasiswaAktivitasPembimbingRequest $request,
        GetMahasiswaAktivitasPembimbingListQuery $query
    ): JsonResponse {
        Gate::authorize('viewAny', MahasiswaAktivitasPembimbing::class);

        $paginator = $query->execute($request->toData(), [
            'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
        ]);

        return $this->paginated($paginator, array_map(
            fn (MahasiswaAktivitasPembimbing $model): array => MahasiswaAktivitasPembimbingResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mahasiswaAktivitaId,
        string $mahasiswaAktivitasPembimbingId,
        GetMahasiswaAktivitasPembimbingDetailQuery $query
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitasPembimbingId, [
            'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
        ]);

        if (! $model instanceof MahasiswaAktivitasPembimbing) {
            return $this->error('MahasiswaAktivitasPembimbing not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MahasiswaAktivitasPembimbingResource::make($model)->resolve(request()));
    }

    public function store(
        string $mahasiswaAktivitaId,
        StoreMahasiswaAktivitasPembimbingRequest $request,
        CreateMahasiswaAktivitasPembimbingAction $action
    ): JsonResponse {
        Gate::authorize('create', MahasiswaAktivitasPembimbing::class);

        return $this->created(
            MahasiswaAktivitasPembimbingResource::make(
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
        string $mahasiswaAktivitasPembimbingId,
        UpdateMahasiswaAktivitasPembimbingRequest $request,
        GetMahasiswaAktivitasPembimbingDetailQuery $query,
        UpdateMahasiswaAktivitasPembimbingAction $action,
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitasPembimbingId, [
            'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
        ]);

        if (! $model instanceof MahasiswaAktivitasPembimbing) {
            return $this->error('MahasiswaAktivitasPembimbing not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MahasiswaAktivitasPembimbingResource::make(
                $action->execute(
                    id: (string) $mahasiswaAktivitasPembimbingId,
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
            'MahasiswaAktivitasPembimbing updated successfully.'
        );
    }

    public function destroy(
        string $mahasiswaAktivitaId,
        string $mahasiswaAktivitasPembimbingId,
        GetMahasiswaAktivitasPembimbingDetailQuery $query,
        DeleteMahasiswaAktivitasPembimbingAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitasPembimbingId, [
            'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
        ]);

        if (! $model instanceof MahasiswaAktivitasPembimbing) {
            return $this->error('MahasiswaAktivitasPembimbing not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MahasiswaAktivitasPembimbingResource::make(
                $action->execute((string) $mahasiswaAktivitasPembimbingId, $request->header('X-Request-Id'), [
                    'id_mahasiswa_aktivitas' => $mahasiswaAktivitaId,
                ])
            )->resolve($request),
            'MahasiswaAktivitasPembimbing deleted successfully.'
        );
    }
}
