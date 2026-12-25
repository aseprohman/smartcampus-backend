<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Dosen;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Dosen\CreateDosenPenugasanAction;
use App\Modules\Akademik\Presentation\Http\Requests\Dosen\StoreDosenPenugasanRequest;
use App\Modules\Akademik\Application\Actions\Dosen\DeleteDosenPenugasanAction;
use App\Modules\Akademik\Application\Actions\Dosen\UpdateDosenPenugasanAction;
use App\Modules\Akademik\Presentation\Http\Requests\Dosen\UpdateDosenPenugasanRequest;
use App\Modules\Akademik\Application\Queries\Dosen\GetDosenPenugasanDetailQuery;
use App\Modules\Akademik\Application\Queries\Dosen\GetDosenPenugasanListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Dosen\IndexDosenPenugasanRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenPenugasan;
use App\Modules\Akademik\Presentation\Http\Resources\Dosen\DosenPenugasanResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class PenugasanController extends ApiController
{
    public function index(
        IndexDosenPenugasanRequest $request,
        GetDosenPenugasanListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', DosenPenugasan::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (DosenPenugasan $model): array => DosenPenugasanResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $dosenPenugasanId,
        GetDosenPenugasanDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($dosenPenugasanId);

        if (! $model instanceof DosenPenugasan) {
            return $this->error('DosenPenugasan not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(DosenPenugasanResource::make($model)->resolve(request()));
    }

    public function store(
        StoreDosenPenugasanRequest $request,
        CreateDosenPenugasanAction $action
    ): JsonResponse
    {
        Gate::authorize('create', DosenPenugasan::class);

        return $this->created(
            DosenPenugasanResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $dosenPenugasanId,
        UpdateDosenPenugasanRequest $request,
        GetDosenPenugasanDetailQuery $query,
        UpdateDosenPenugasanAction $action,
    ): JsonResponse {
        $model = $query->execute($dosenPenugasanId);

        if (! $model instanceof DosenPenugasan) {
            return $this->error('DosenPenugasan not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            DosenPenugasanResource::make(
                $action->execute(
                    id: (string) $dosenPenugasanId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'DosenPenugasan updated successfully.'
        );
    }

    public function destroy(
        string $dosenPenugasanId,
        GetDosenPenugasanDetailQuery $query,
        DeleteDosenPenugasanAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($dosenPenugasanId);

        if (! $model instanceof DosenPenugasan) {
            return $this->error('DosenPenugasan not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            DosenPenugasanResource::make(
                $action->execute((string) $dosenPenugasanId, $request->header('X-Request-Id'))
            )->resolve($request),
            'DosenPenugasan deleted successfully.'
        );
    }
}