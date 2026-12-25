<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Penilaian;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Penilaian\CreateMahasiswaKonversiNilaiAction;
use App\Modules\Akademik\Application\Actions\Penilaian\DeleteMahasiswaKonversiNilaiAction;
use App\Modules\Akademik\Application\Actions\Penilaian\UpdateMahasiswaKonversiNilaiAction;
use App\Modules\Akademik\Application\Queries\Penilaian\GetMahasiswaKonversiDetailQuery;
use App\Modules\Akademik\Application\Queries\Penilaian\GetMahasiswaKonversiNilaiDetailQuery;
use App\Modules\Akademik\Application\Queries\Penilaian\GetMahasiswaKonversiNilaiListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversi;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversiNilai;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\IndexMahasiswaKonversiNilaiRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\StoreMahasiswaKonversiNilaiRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\UpdateMahasiswaKonversiNilaiRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Penilaian\MahasiswaKonversiNilaiResource;
use App\Modules\Mahasiswa\Application\Services\SelfService\ResolveStudentContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class KonversiNilaiController extends ApiController
{
    public function index(
        string $mahasiswaKonversiId,
        IndexMahasiswaKonversiNilaiRequest $request,
        GetMahasiswaKonversiNilaiListQuery $query,
        GetMahasiswaKonversiDetailQuery $parentQuery,
        ResolveStudentContextService $studentContext,
    ): JsonResponse {
        Gate::authorize('viewAny', MahasiswaKonversiNilai::class);

        $studentKey = $request->studentKey();
        if ($studentKey !== null) {
            $studentId = $studentContext->resolveForAuthenticatedUser($studentKey, $request->user());
            $parent = $parentQuery->execute($mahasiswaKonversiId, [
                'id_mahasiswa' => $studentId,
            ]);

            if (! $parent instanceof MahasiswaKonversi) {
                return $this->error('MahasiswaKonversi not found.', 404);
            }
        }

        $paginator = $query->execute($request->toData(), [
            'id_mahasiswa_konversi' => $mahasiswaKonversiId,
        ]);

        return $this->paginated($paginator, array_map(
            fn (MahasiswaKonversiNilai $model): array => MahasiswaKonversiNilaiResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mahasiswaKonversiId,
        string $mahasiswaKonversiNilaiId,
        GetMahasiswaKonversiNilaiDetailQuery $query
    ): JsonResponse {
        $model = $query->execute($mahasiswaKonversiNilaiId, [
            'id_mahasiswa_konversi' => $mahasiswaKonversiId,
        ]);

        if (! $model instanceof MahasiswaKonversiNilai) {
            return $this->error('MahasiswaKonversiNilai not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MahasiswaKonversiNilaiResource::make($model)->resolve(request()));
    }

    public function store(
        string $mahasiswaKonversiId,
        StoreMahasiswaKonversiNilaiRequest $request,
        CreateMahasiswaKonversiNilaiAction $action
    ): JsonResponse {
        Gate::authorize('create', MahasiswaKonversiNilai::class);

        return $this->created(
            MahasiswaKonversiNilaiResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    forcedAttributes: [
                        'id_mahasiswa_konversi' => $mahasiswaKonversiId,
                    ],

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mahasiswaKonversiId,
        string $mahasiswaKonversiNilaiId,
        UpdateMahasiswaKonversiNilaiRequest $request,
        GetMahasiswaKonversiNilaiDetailQuery $query,
        UpdateMahasiswaKonversiNilaiAction $action,
    ): JsonResponse {
        $model = $query->execute($mahasiswaKonversiNilaiId, [
            'id_mahasiswa_konversi' => $mahasiswaKonversiId,
        ]);

        if (! $model instanceof MahasiswaKonversiNilai) {
            return $this->error('MahasiswaKonversiNilai not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MahasiswaKonversiNilaiResource::make(
                $action->execute(
                    id: (string) $mahasiswaKonversiNilaiId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    constraints: [
                        'id_mahasiswa_konversi' => $mahasiswaKonversiId,
                    ],
                    forcedAttributes: [
                        'id_mahasiswa_konversi' => $mahasiswaKonversiId,
                    ],

                )
            )->resolve($request),
            'MahasiswaKonversiNilai updated successfully.'
        );
    }

    public function destroy(
        string $mahasiswaKonversiId,
        string $mahasiswaKonversiNilaiId,
        GetMahasiswaKonversiNilaiDetailQuery $query,
        DeleteMahasiswaKonversiNilaiAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mahasiswaKonversiNilaiId, [
            'id_mahasiswa_konversi' => $mahasiswaKonversiId,
        ]);

        if (! $model instanceof MahasiswaKonversiNilai) {
            return $this->error('MahasiswaKonversiNilai not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MahasiswaKonversiNilaiResource::make(
                $action->execute((string) $mahasiswaKonversiNilaiId, $request->header('X-Request-Id'), [
                    'id_mahasiswa_konversi' => $mahasiswaKonversiId,
                ])
            )->resolve($request),
            'MahasiswaKonversiNilai deleted successfully.'
        );
    }
}
