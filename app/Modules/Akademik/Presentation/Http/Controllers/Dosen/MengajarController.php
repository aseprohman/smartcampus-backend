<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Dosen;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Dosen\CreateDosenMengajarAction;
use App\Modules\Akademik\Presentation\Http\Requests\Dosen\StoreDosenMengajarRequest;
use App\Modules\Akademik\Application\Actions\Dosen\DeleteDosenMengajarAction;
use App\Modules\Akademik\Application\Actions\Dosen\UpdateDosenMengajarAction;
use App\Modules\Akademik\Presentation\Http\Requests\Dosen\UpdateDosenMengajarRequest;
use App\Modules\Akademik\Application\Queries\Dosen\GetDosenMengajarDetailQuery;
use App\Modules\Akademik\Application\Queries\Dosen\GetDosenMengajarListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Dosen\IndexDosenMengajarRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMengajar;
use App\Modules\Akademik\Presentation\Http\Resources\Dosen\DosenMengajarResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MengajarController extends ApiController
{
    public function index(
        IndexDosenMengajarRequest $request,
        GetDosenMengajarListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', DosenMengajar::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (DosenMengajar $model): array => DosenMengajarResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $dosenMengajarId,
        GetDosenMengajarDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($dosenMengajarId);

        if (! $model instanceof DosenMengajar) {
            return $this->error('DosenMengajar not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(DosenMengajarResource::make($model)->resolve(request()));
    }

    public function store(
        StoreDosenMengajarRequest $request,
        CreateDosenMengajarAction $action
    ): JsonResponse
    {
        Gate::authorize('create', DosenMengajar::class);

        return $this->created(
            DosenMengajarResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $dosenMengajarId,
        UpdateDosenMengajarRequest $request,
        GetDosenMengajarDetailQuery $query,
        UpdateDosenMengajarAction $action,
    ): JsonResponse {
        $model = $query->execute($dosenMengajarId);

        if (! $model instanceof DosenMengajar) {
            return $this->error('DosenMengajar not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            DosenMengajarResource::make(
                $action->execute(
                    id: (string) $dosenMengajarId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'DosenMengajar updated successfully.'
        );
    }

    public function destroy(
        string $dosenMengajarId,
        GetDosenMengajarDetailQuery $query,
        DeleteDosenMengajarAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($dosenMengajarId);

        if (! $model instanceof DosenMengajar) {
            return $this->error('DosenMengajar not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            DosenMengajarResource::make(
                $action->execute((string) $dosenMengajarId, $request->header('X-Request-Id'))
            )->resolve($request),
            'DosenMengajar deleted successfully.'
        );
    }
}