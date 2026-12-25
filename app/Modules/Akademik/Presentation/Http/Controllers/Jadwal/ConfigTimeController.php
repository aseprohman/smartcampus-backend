<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Jadwal;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Jadwal\BulkUpsertCpJadwalConfigTimeAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\BulkUpsertCpJadwalConfigTimeRequest;
use App\Modules\Akademik\Application\Actions\Jadwal\CreateCpJadwalConfigTimeAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\StoreCpJadwalConfigTimeRequest;
use App\Modules\Akademik\Application\Actions\Jadwal\DeleteCpJadwalConfigTimeAction;
use App\Modules\Akademik\Application\Actions\Jadwal\UpdateCpJadwalConfigTimeAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\UpdateCpJadwalConfigTimeRequest;
use App\Modules\Akademik\Application\Queries\Jadwal\GetCpJadwalConfigTimeDetailQuery;
use App\Modules\Akademik\Application\Queries\Jadwal\GetCpJadwalConfigTimeListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\IndexCpJadwalConfigTimeRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigTime;
use App\Modules\Akademik\Presentation\Http\Resources\Jadwal\CpJadwalConfigTimeResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ConfigTimeController extends ApiController
{
    public function index(
        IndexCpJadwalConfigTimeRequest $request,
        GetCpJadwalConfigTimeListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', CpJadwalConfigTime::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (CpJadwalConfigTime $model): array => CpJadwalConfigTimeResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $cpJadwalConfigTimeId,
        GetCpJadwalConfigTimeDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($cpJadwalConfigTimeId);

        if (! $model instanceof CpJadwalConfigTime) {
            return $this->error('CpJadwalConfigTime not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(CpJadwalConfigTimeResource::make($model)->resolve(request()));
    }

    public function store(
        StoreCpJadwalConfigTimeRequest $request,
        CreateCpJadwalConfigTimeAction $action
    ): JsonResponse
    {
        Gate::authorize('create', CpJadwalConfigTime::class);

        return $this->created(
            CpJadwalConfigTimeResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $cpJadwalConfigTimeId,
        UpdateCpJadwalConfigTimeRequest $request,
        GetCpJadwalConfigTimeDetailQuery $query,
        UpdateCpJadwalConfigTimeAction $action,
    ): JsonResponse {
        $model = $query->execute($cpJadwalConfigTimeId);

        if (! $model instanceof CpJadwalConfigTime) {
            return $this->error('CpJadwalConfigTime not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            CpJadwalConfigTimeResource::make(
                $action->execute(
                    id: (string) $cpJadwalConfigTimeId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'CpJadwalConfigTime updated successfully.'
        );
    }

    public function destroy(
        string $cpJadwalConfigTimeId,
        GetCpJadwalConfigTimeDetailQuery $query,
        DeleteCpJadwalConfigTimeAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($cpJadwalConfigTimeId);

        if (! $model instanceof CpJadwalConfigTime) {
            return $this->error('CpJadwalConfigTime not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            CpJadwalConfigTimeResource::make(
                $action->execute((string) $cpJadwalConfigTimeId, $request->header('X-Request-Id'))
            )->resolve($request),
            'CpJadwalConfigTime deleted successfully.'
        );
    }

public function bulkUpsert(
        BulkUpsertCpJadwalConfigTimeRequest $request,
        BulkUpsertCpJadwalConfigTimeAction $action
    ): JsonResponse
    {
        Gate::authorize('create', CpJadwalConfigTime::class);

        $records = $action->execute(
            $request->toData(),
            $request->header('X-Request-Id')
        );

        return $this->success(
            $records->map(fn (CpJadwalConfigTime $model): array => CpJadwalConfigTimeResource::make($model)->resolve($request))->values()->all(),
            'CpJadwalConfigTime bulk upsert completed successfully.'
        );
    }
}