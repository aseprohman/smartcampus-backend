<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Penilaian;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Penilaian\UpdateStudiTranskripNilaiAction;
use App\Modules\Akademik\Application\Queries\Penilaian\GetStudiTranskripNilaiDetailQuery;
use App\Modules\Akademik\Application\Queries\Penilaian\GetStudiTranskripNilaiListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\StudiTranskripNilai;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\IndexStudiTranskripNilaiRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\UpdateStudiTranskripNilaiRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Penilaian\StudiTranskripNilaiResource;
use App\Modules\Mahasiswa\Application\Services\SelfService\ResolveStudentContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class TranskripNilaiController extends ApiController
{
    public function index(
        string $studiTranskripId,
        IndexStudiTranskripNilaiRequest $request,
        GetStudiTranskripNilaiListQuery $query,
        ResolveStudentContextService $studentContext,
    ): JsonResponse {
        Gate::authorize('viewAny', StudiTranskripNilai::class);

        $studentId = $request->studentKey() === null
            ? null
            : $studentContext->resolveForAuthenticatedUser($request->studentKey(), $request->user());
        $paginator = $query->execute($request->toData(), [
            'id_studi_transkrip' => $studiTranskripId,
            'id_mahasiswa' => $studentId,
        ]);

        return $this->paginated($paginator, array_map(
            fn (StudiTranskripNilai $model): array => StudiTranskripNilaiResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $studiTranskripId,
        string $studiTranskripNilaiId,
        GetStudiTranskripNilaiDetailQuery $query
    ): JsonResponse {
        $model = $query->execute($studiTranskripNilaiId, [
            'id_studi_transkrip' => $studiTranskripId,
        ]);

        if (! $model instanceof StudiTranskripNilai) {
            return $this->error('StudiTranskripNilai not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(StudiTranskripNilaiResource::make($model)->resolve(request()));
    }

    public function update(
        string $studiTranskripId,
        string $studiTranskripNilaiId,
        UpdateStudiTranskripNilaiRequest $request,
        GetStudiTranskripNilaiDetailQuery $query,
        UpdateStudiTranskripNilaiAction $action,
    ): JsonResponse {
        $model = $query->execute($studiTranskripNilaiId, [
            'id_studi_transkrip' => $studiTranskripId,
        ]);

        if (! $model instanceof StudiTranskripNilai) {
            return $this->error('StudiTranskripNilai not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            StudiTranskripNilaiResource::make(
                $action->execute(
                    id: (string) $studiTranskripNilaiId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    constraints: [
                        'id_studi_transkrip' => $studiTranskripId,
                    ],
                    forcedAttributes: [
                        'id_studi_transkrip' => $studiTranskripId,
                    ],

                )
            )->resolve($request),
            'StudiTranskripNilai updated successfully.'
        );
    }
}
