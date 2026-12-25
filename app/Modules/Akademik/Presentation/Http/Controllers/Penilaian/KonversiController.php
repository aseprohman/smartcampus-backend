<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Penilaian;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Penilaian\CreateMahasiswaKonversiAction;
use App\Modules\Akademik\Application\Actions\Penilaian\DeleteMahasiswaKonversiAction;
use App\Modules\Akademik\Application\Actions\Penilaian\UpdateMahasiswaKonversiAction;
use App\Modules\Akademik\Application\Queries\Penilaian\GetMahasiswaKonversiDetailQuery;
use App\Modules\Akademik\Application\Queries\Penilaian\GetMahasiswaKonversiListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversi;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\IndexMahasiswaKonversiRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\StoreMahasiswaKonversiRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\UpdateMahasiswaKonversiRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Penilaian\MahasiswaKonversiResource;
use App\Modules\Mahasiswa\Application\Services\SelfService\ResolveStudentContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class KonversiController extends ApiController
{
    public function index(
        IndexMahasiswaKonversiRequest $request,
        GetMahasiswaKonversiListQuery $query,
        ResolveStudentContextService $studentContext,
    ): JsonResponse {
        Gate::authorize('viewAny', MahasiswaKonversi::class);

        $studentId = $this->studentIdFromKey($request, $studentContext);
        $paginator = $query->execute($request->toData(), [
            'id_mahasiswa' => $studentId,
        ]);

        return $this->paginated($paginator, array_map(
            fn (MahasiswaKonversi $model): array => MahasiswaKonversiResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mahasiswaKonversiId,
        IndexMahasiswaKonversiRequest $request,
        GetMahasiswaKonversiDetailQuery $query,
        ResolveStudentContextService $studentContext,
    ): JsonResponse {
        $studentId = $this->studentIdFromKey($request, $studentContext);
        $model = $query->execute($mahasiswaKonversiId, [
            'id_mahasiswa' => $studentId,
        ]);

        if (! $model instanceof MahasiswaKonversi) {
            return $this->error('MahasiswaKonversi not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MahasiswaKonversiResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMahasiswaKonversiRequest $request,
        CreateMahasiswaKonversiAction $action
    ): JsonResponse {
        Gate::authorize('create', MahasiswaKonversi::class);

        return $this->created(
            MahasiswaKonversiResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mahasiswaKonversiId,
        UpdateMahasiswaKonversiRequest $request,
        GetMahasiswaKonversiDetailQuery $query,
        UpdateMahasiswaKonversiAction $action,
    ): JsonResponse {
        $model = $query->execute($mahasiswaKonversiId);

        if (! $model instanceof MahasiswaKonversi) {
            return $this->error('MahasiswaKonversi not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MahasiswaKonversiResource::make(
                $action->execute(
                    id: (string) $mahasiswaKonversiId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'MahasiswaKonversi updated successfully.'
        );
    }

    public function destroy(
        string $mahasiswaKonversiId,
        GetMahasiswaKonversiDetailQuery $query,
        DeleteMahasiswaKonversiAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mahasiswaKonversiId);

        if (! $model instanceof MahasiswaKonversi) {
            return $this->error('MahasiswaKonversi not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MahasiswaKonversiResource::make(
                $action->execute((string) $mahasiswaKonversiId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MahasiswaKonversi deleted successfully.'
        );
    }

    private function studentIdFromKey(
        IndexMahasiswaKonversiRequest $request,
        ResolveStudentContextService $studentContext,
    ): ?int {
        $studentKey = $request->studentKey();

        if ($studentKey === null) {
            return null;
        }

        return $studentContext->resolveForAuthenticatedUser($studentKey, $request->user());
    }
}
