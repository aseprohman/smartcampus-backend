<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Jadwal;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Jadwal\BulkUpsertCpJadwalConfigAvailabilityAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\BulkUpsertCpJadwalConfigAvailabilityRequest;
use App\Modules\Akademik\Application\Actions\Jadwal\CreateCpJadwalConfigAvailabilityAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\StoreCpJadwalConfigAvailabilityRequest;
use App\Modules\Akademik\Application\Actions\Jadwal\DeleteCpJadwalConfigAvailabilityAction;
use App\Modules\Akademik\Application\Actions\Jadwal\UpdateCpJadwalConfigAvailabilityAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\UpdateCpJadwalConfigAvailabilityRequest;
use App\Modules\Akademik\Application\Queries\Jadwal\GetCpJadwalConfigAvailabilityDetailQuery;
use App\Modules\Akademik\Application\Queries\Jadwal\GetCpJadwalConfigAvailabilityListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\IndexCpJadwalConfigAvailabilityRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigAvailability;
use App\Modules\Akademik\Presentation\Http\Resources\Jadwal\CpJadwalConfigAvailabilityResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ConfigAvailabilityController extends ApiController
{
    public function index(
        IndexCpJadwalConfigAvailabilityRequest $request,
        GetCpJadwalConfigAvailabilityListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', CpJadwalConfigAvailability::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (CpJadwalConfigAvailability $model): array => CpJadwalConfigAvailabilityResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $cpJadwalConfigAvailabilityId,
        GetCpJadwalConfigAvailabilityDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($cpJadwalConfigAvailabilityId);

        if (! $model instanceof CpJadwalConfigAvailability) {
            return $this->error('CpJadwalConfigAvailability not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(CpJadwalConfigAvailabilityResource::make($model)->resolve(request()));
    }

    public function store(
        StoreCpJadwalConfigAvailabilityRequest $request,
        CreateCpJadwalConfigAvailabilityAction $action
    ): JsonResponse
    {
        Gate::authorize('create', CpJadwalConfigAvailability::class);

        return $this->created(
            CpJadwalConfigAvailabilityResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $cpJadwalConfigAvailabilityId,
        UpdateCpJadwalConfigAvailabilityRequest $request,
        GetCpJadwalConfigAvailabilityDetailQuery $query,
        UpdateCpJadwalConfigAvailabilityAction $action,
    ): JsonResponse {
        $model = $query->execute($cpJadwalConfigAvailabilityId);

        if (! $model instanceof CpJadwalConfigAvailability) {
            return $this->error('CpJadwalConfigAvailability not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            CpJadwalConfigAvailabilityResource::make(
                $action->execute(
                    id: (string) $cpJadwalConfigAvailabilityId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'CpJadwalConfigAvailability updated successfully.'
        );
    }

    public function destroy(
        string $cpJadwalConfigAvailabilityId,
        GetCpJadwalConfigAvailabilityDetailQuery $query,
        DeleteCpJadwalConfigAvailabilityAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($cpJadwalConfigAvailabilityId);

        if (! $model instanceof CpJadwalConfigAvailability) {
            return $this->error('CpJadwalConfigAvailability not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            CpJadwalConfigAvailabilityResource::make(
                $action->execute((string) $cpJadwalConfigAvailabilityId, $request->header('X-Request-Id'))
            )->resolve($request),
            'CpJadwalConfigAvailability deleted successfully.'
        );
    }

public function bulkUpsert(
        BulkUpsertCpJadwalConfigAvailabilityRequest $request,
        BulkUpsertCpJadwalConfigAvailabilityAction $action
    ): JsonResponse
    {
        Gate::authorize('create', CpJadwalConfigAvailability::class);

        $records = $action->execute(
            $request->toData(),
            $request->header('X-Request-Id')
        );

        return $this->success(
            $records->map(fn (CpJadwalConfigAvailability $model): array => CpJadwalConfigAvailabilityResource::make($model)->resolve($request))->values()->all(),
            'CpJadwalConfigAvailability bulk upsert completed successfully.'
        );
    }
}