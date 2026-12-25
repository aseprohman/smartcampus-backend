<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\KRS;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\KRS\CreateKrsMahasiswaMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\KRS\StoreKrsMahasiswaMatkulRequest;
use App\Modules\Akademik\Application\Actions\KRS\DeleteKrsMahasiswaMatkulAction;
use App\Modules\Akademik\Application\Actions\KRS\UpdateKrsMahasiswaMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\KRS\UpdateKrsMahasiswaMatkulRequest;
use App\Modules\Akademik\Application\Actions\KRS\UpdateKrsMahasiswaMatkulStatusAction;
use App\Modules\Akademik\Application\Queries\KRS\GetKrsMahasiswaMatkulDetailQuery;
use App\Modules\Akademik\Application\Queries\KRS\GetKrsMahasiswaMatkulListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\KRS\IndexKrsMahasiswaMatkulRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswaMatkul;
use App\Modules\Akademik\Presentation\Http\Resources\KRS\KrsMahasiswaMatkulResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MatkulController extends ApiController
{
    public function index(
        string $krsMahasiswaId,
        IndexKrsMahasiswaMatkulRequest $request,
        GetKrsMahasiswaMatkulListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', KrsMahasiswaMatkul::class);

        $paginator = $query->execute($request->toData(), [
                'id_krs_mahasiswa' => $krsMahasiswaId,
            ]);

        return $this->paginated($paginator, array_map(
            fn (KrsMahasiswaMatkul $model): array => KrsMahasiswaMatkulResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $krsMahasiswaId,
        string $krsMahasiswaMatkulId,
        GetKrsMahasiswaMatkulDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($krsMahasiswaMatkulId, [
                'id_krs_mahasiswa' => $krsMahasiswaId,
            ]);

        if (! $model instanceof KrsMahasiswaMatkul) {
            return $this->error('KrsMahasiswaMatkul not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(KrsMahasiswaMatkulResource::make($model)->resolve(request()));
    }

    public function store(
        string $krsMahasiswaId,
        StoreKrsMahasiswaMatkulRequest $request,
        CreateKrsMahasiswaMatkulAction $action
    ): JsonResponse
    {
        Gate::authorize('create', KrsMahasiswaMatkul::class);

        return $this->created(
            KrsMahasiswaMatkulResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    forcedAttributes: [
                'id_krs_mahasiswa' => $krsMahasiswaId,
            ],

                )
            )->resolve($request)
        );
    }

    public function update(
        string $krsMahasiswaId,
        string $krsMahasiswaMatkulId,
        UpdateKrsMahasiswaMatkulRequest $request,
        GetKrsMahasiswaMatkulDetailQuery $query,
        UpdateKrsMahasiswaMatkulAction $action,
    ): JsonResponse {
        $model = $query->execute($krsMahasiswaMatkulId, [
                'id_krs_mahasiswa' => $krsMahasiswaId,
            ]);

        if (! $model instanceof KrsMahasiswaMatkul) {
            return $this->error('KrsMahasiswaMatkul not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            KrsMahasiswaMatkulResource::make(
                $action->execute(
                    id: (string) $krsMahasiswaMatkulId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    constraints: [
                'id_krs_mahasiswa' => $krsMahasiswaId,
            ],
                    forcedAttributes: [
                'id_krs_mahasiswa' => $krsMahasiswaId,
            ],

                )
            )->resolve($request),
            'KrsMahasiswaMatkul updated successfully.'
        );
    }

    public function destroy(
        string $krsMahasiswaId,
        string $krsMahasiswaMatkulId,
        GetKrsMahasiswaMatkulDetailQuery $query,
        DeleteKrsMahasiswaMatkulAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($krsMahasiswaMatkulId, [
                'id_krs_mahasiswa' => $krsMahasiswaId,
            ]);

        if (! $model instanceof KrsMahasiswaMatkul) {
            return $this->error('KrsMahasiswaMatkul not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            KrsMahasiswaMatkulResource::make(
                $action->execute((string) $krsMahasiswaMatkulId, $request->header('X-Request-Id'), [
                'id_krs_mahasiswa' => $krsMahasiswaId,
            ])
            )->resolve($request),
            'KrsMahasiswaMatkul deleted successfully.'
        );
    }

    public function approve(
        string $krsMahasiswaId,
        string $krsMahasiswaMatkulId,
        GetKrsMahasiswaMatkulDetailQuery $query,
        UpdateKrsMahasiswaMatkulStatusAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($krsMahasiswaMatkulId, [
                'id_krs_mahasiswa' => $krsMahasiswaId,
            ]);

        if (! $model instanceof KrsMahasiswaMatkul) {
            return $this->error('KrsMahasiswaMatkul not found.', 404);
        }

        Gate::authorize('updateApproveStatus', $model);

        return $this->success(
            KrsMahasiswaMatkulResource::make(
                $action->execute(
                    (string) $krsMahasiswaMatkulId,
                    'approve',
                    $request->header('X-Request-Id'), [
                'id_krs_mahasiswa' => $krsMahasiswaId,
            ]
                )
            )->resolve($request),
            'KrsMahasiswaMatkul status approve updated successfully.'
        );
    }

    public function reject(
        string $krsMahasiswaId,
        string $krsMahasiswaMatkulId,
        GetKrsMahasiswaMatkulDetailQuery $query,
        UpdateKrsMahasiswaMatkulStatusAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($krsMahasiswaMatkulId, [
                'id_krs_mahasiswa' => $krsMahasiswaId,
            ]);

        if (! $model instanceof KrsMahasiswaMatkul) {
            return $this->error('KrsMahasiswaMatkul not found.', 404);
        }

        Gate::authorize('updateRejectStatus', $model);

        return $this->success(
            KrsMahasiswaMatkulResource::make(
                $action->execute(
                    (string) $krsMahasiswaMatkulId,
                    'reject',
                    $request->header('X-Request-Id'), [
                'id_krs_mahasiswa' => $krsMahasiswaId,
            ]
                )
            )->resolve($request),
            'KrsMahasiswaMatkul status reject updated successfully.'
        );
    }
}