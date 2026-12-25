<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\KRS;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\KRS\CreateKrsMahasiswaAction;
use App\Modules\Akademik\Application\Actions\KRS\DeleteKrsMahasiswaAction;
use App\Modules\Akademik\Application\Actions\KRS\SubmitStudyPlanWorkflowAction;
use App\Modules\Akademik\Application\Actions\KRS\UpdateKrsMahasiswaAction;
use App\Modules\Akademik\Application\Queries\KRS\GetKrsMahasiswaDetailQuery;
use App\Modules\Akademik\Application\Queries\KRS\GetKrsMahasiswaListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswa;
use App\Modules\Akademik\Presentation\Http\Requests\KRS\IndexKrsMahasiswaRequest;
use App\Modules\Akademik\Presentation\Http\Requests\KRS\StoreKrsMahasiswaRequest;
use App\Modules\Akademik\Presentation\Http\Requests\KRS\SubmitStudyPlanWorkflowRequest;
use App\Modules\Akademik\Presentation\Http\Requests\KRS\UpdateKrsMahasiswaRequest;
use App\Modules\Akademik\Presentation\Http\Resources\KRS\KrsMahasiswaResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class RegisterController extends ApiController
{
    public function index(
        IndexKrsMahasiswaRequest $request,
        GetKrsMahasiswaListQuery $query
    ): JsonResponse {
        Gate::authorize('viewAny', KrsMahasiswa::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (KrsMahasiswa $model): array => KrsMahasiswaResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $krsMahasiswaId,
        GetKrsMahasiswaDetailQuery $query
    ): JsonResponse {
        $model = $query->execute($krsMahasiswaId);

        if (! $model instanceof KrsMahasiswa) {
            return $this->error('KrsMahasiswa not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(KrsMahasiswaResource::make($model)->resolve(request()));
    }

    public function store(
        StoreKrsMahasiswaRequest $request,
        CreateKrsMahasiswaAction $action
    ): JsonResponse {
        Gate::authorize('create', KrsMahasiswa::class);

        return $this->created(
            KrsMahasiswaResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $krsMahasiswaId,
        UpdateKrsMahasiswaRequest $request,
        GetKrsMahasiswaDetailQuery $query,
        UpdateKrsMahasiswaAction $action,
    ): JsonResponse {
        $model = $query->execute($krsMahasiswaId);

        if (! $model instanceof KrsMahasiswa) {
            return $this->error('KrsMahasiswa not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            KrsMahasiswaResource::make(
                $action->execute(
                    id: (string) $krsMahasiswaId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'KrsMahasiswa updated successfully.'
        );
    }

    public function destroy(
        string $krsMahasiswaId,
        GetKrsMahasiswaDetailQuery $query,
        DeleteKrsMahasiswaAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($krsMahasiswaId);

        if (! $model instanceof KrsMahasiswa) {
            return $this->error('KrsMahasiswa not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            KrsMahasiswaResource::make(
                $action->execute((string) $krsMahasiswaId, $request->header('X-Request-Id'))
            )->resolve($request),
            'KrsMahasiswa deleted successfully.'
        );
    }

    public function submitWorkflow(
        string $krsMahasiswaId,
        SubmitStudyPlanWorkflowRequest $request,
        GetKrsMahasiswaDetailQuery $query,
        SubmitStudyPlanWorkflowAction $action,
    ): JsonResponse {
        $model = $query->execute($krsMahasiswaId);
        if (! $model instanceof KrsMahasiswa) {
            return $this->error('KrsMahasiswa not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            $action->execute(
                (int) $model->getKey(),
                (int) $request->user()->getAuthIdentifier(),
                (string) $request->validated('idempotency_key'),
                $request->validated('context', []),
                $request->header('X-Request-Id'),
            ),
            'Pengajuan KRS berhasil dikirim ke workflow approval.'
        );
    }
}
