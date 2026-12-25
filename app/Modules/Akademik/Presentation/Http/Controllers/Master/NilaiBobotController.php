<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Master;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Master\CreateMNilaiBobotAction;
use App\Modules\Akademik\Application\Actions\Master\DeleteMNilaiBobotAction;
use App\Modules\Akademik\Application\Actions\Master\UpdateMNilaiBobotAction;
use App\Modules\Akademik\Application\Queries\Master\GetMNilaiBobotDetailQuery;
use App\Modules\Akademik\Application\Queries\Master\GetMNilaiBobotListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MNilaiBobot;
use App\Modules\Akademik\Presentation\Http\Requests\Master\IndexMNilaiBobotRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Master\StoreMNilaiBobotRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Master\UpdateMNilaiBobotRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Master\MNilaiBobotResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class NilaiBobotController extends ApiController
{
    public function index(
        IndexMNilaiBobotRequest $request,
        GetMNilaiBobotListQuery $query
    ): JsonResponse {
        Gate::authorize('viewAny', MNilaiBobot::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MNilaiBobot $model): array => MNilaiBobotResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mNilaiBobotId,
        GetMNilaiBobotDetailQuery $query
    ): JsonResponse {
        $model = $query->execute($mNilaiBobotId);

        if (! $model instanceof MNilaiBobot) {
            return $this->error('MNilaiBobot not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MNilaiBobotResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMNilaiBobotRequest $request,
        CreateMNilaiBobotAction $action
    ): JsonResponse {
        Gate::authorize('create', MNilaiBobot::class);

        return $this->created(
            MNilaiBobotResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mNilaiBobotId,
        UpdateMNilaiBobotRequest $request,
        GetMNilaiBobotDetailQuery $query,
        UpdateMNilaiBobotAction $action,
    ): JsonResponse {
        $model = $query->execute($mNilaiBobotId);

        if (! $model instanceof MNilaiBobot) {
            return $this->error('MNilaiBobot not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MNilaiBobotResource::make(
                $action->execute(
                    id: (string) $mNilaiBobotId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'MNilaiBobot updated successfully.'
        );
    }

    public function destroy(
        string $mNilaiBobotId,
        GetMNilaiBobotDetailQuery $query,
        DeleteMNilaiBobotAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mNilaiBobotId);

        if (! $model instanceof MNilaiBobot) {
            return $this->error('MNilaiBobot not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MNilaiBobotResource::make(
                $action->execute((string) $mNilaiBobotId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MNilaiBobot deleted successfully.'
        );
    }
}
