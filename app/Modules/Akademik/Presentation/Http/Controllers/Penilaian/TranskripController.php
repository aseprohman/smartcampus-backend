<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Penilaian;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Penilaian\UpdateStudiTranskripAction;
use App\Modules\Akademik\Application\Queries\Penilaian\GetStudiTranskripDetailQuery;
use App\Modules\Akademik\Application\Queries\Penilaian\GetStudiTranskripListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\StudiTranskrip;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\IndexStudiTranskripRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\UpdateStudiTranskripRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Penilaian\StudiTranskripResource;
use App\Modules\Mahasiswa\Application\Services\SelfService\ResolveStudentContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class TranskripController extends ApiController
{
    public function index(
        IndexStudiTranskripRequest $request,
        GetStudiTranskripListQuery $query,
        ResolveStudentContextService $studentContext,
    ): JsonResponse {
        Gate::authorize('viewAny', StudiTranskrip::class);

        $studentId = $this->studentIdFromKey($request, $studentContext);
        $paginator = $query->execute($request->toData(), [
            'id_mahasiswa' => $studentId,
        ]);

        return $this->paginated($paginator, array_map(
            fn (StudiTranskrip $model): array => StudiTranskripResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $studiTranskripId,
        IndexStudiTranskripRequest $request,
        GetStudiTranskripDetailQuery $query,
        ResolveStudentContextService $studentContext,
    ): JsonResponse {
        $studentId = $this->studentIdFromKey($request, $studentContext);
        $model = $query->execute($studiTranskripId, [
            'id_mahasiswa' => $studentId,
        ]);

        if (! $model instanceof StudiTranskrip) {
            return $this->error('StudiTranskrip not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(StudiTranskripResource::make($model)->resolve(request()));
    }

    public function update(
        string $studiTranskripId,
        UpdateStudiTranskripRequest $request,
        GetStudiTranskripDetailQuery $query,
        UpdateStudiTranskripAction $action,
    ): JsonResponse {
        $model = $query->execute($studiTranskripId);

        if (! $model instanceof StudiTranskrip) {
            return $this->error('StudiTranskrip not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            StudiTranskripResource::make(
                $action->execute(
                    id: (string) $studiTranskripId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'StudiTranskrip updated successfully.'
        );
    }

    private function studentIdFromKey(
        IndexStudiTranskripRequest $request,
        ResolveStudentContextService $studentContext,
    ): ?int {
        $studentKey = $request->studentKey();

        if ($studentKey === null) {
            return null;
        }

        return $studentContext->resolveForAuthenticatedUser($studentKey, $request->user());
    }
}
