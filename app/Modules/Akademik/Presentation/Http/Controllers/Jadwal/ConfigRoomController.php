<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Jadwal;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Jadwal\BulkUpsertCpJadwalConfigRoomMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\BulkUpsertCpJadwalConfigRoomMatkulRequest;
use App\Modules\Akademik\Application\Actions\Jadwal\CreateCpJadwalConfigRoomMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\StoreCpJadwalConfigRoomMatkulRequest;
use App\Modules\Akademik\Application\Actions\Jadwal\DeleteCpJadwalConfigRoomMatkulAction;
use App\Modules\Akademik\Application\Actions\Jadwal\UpdateCpJadwalConfigRoomMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\UpdateCpJadwalConfigRoomMatkulRequest;
use App\Modules\Akademik\Application\Queries\Jadwal\GetCpJadwalConfigRoomMatkulDetailQuery;
use App\Modules\Akademik\Application\Queries\Jadwal\GetCpJadwalConfigRoomMatkulListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\IndexCpJadwalConfigRoomMatkulRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigRoomMatkul;
use App\Modules\Akademik\Presentation\Http\Resources\Jadwal\CpJadwalConfigRoomMatkulResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ConfigRoomController extends ApiController
{
    public function index(
        IndexCpJadwalConfigRoomMatkulRequest $request,
        GetCpJadwalConfigRoomMatkulListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', CpJadwalConfigRoomMatkul::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (CpJadwalConfigRoomMatkul $model): array => CpJadwalConfigRoomMatkulResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $cpJadwalConfigRoomMatkulId,
        GetCpJadwalConfigRoomMatkulDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($cpJadwalConfigRoomMatkulId);

        if (! $model instanceof CpJadwalConfigRoomMatkul) {
            return $this->error('CpJadwalConfigRoomMatkul not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(CpJadwalConfigRoomMatkulResource::make($model)->resolve(request()));
    }

    public function store(
        StoreCpJadwalConfigRoomMatkulRequest $request,
        CreateCpJadwalConfigRoomMatkulAction $action
    ): JsonResponse
    {
        Gate::authorize('create', CpJadwalConfigRoomMatkul::class);

        return $this->created(
            CpJadwalConfigRoomMatkulResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $cpJadwalConfigRoomMatkulId,
        UpdateCpJadwalConfigRoomMatkulRequest $request,
        GetCpJadwalConfigRoomMatkulDetailQuery $query,
        UpdateCpJadwalConfigRoomMatkulAction $action,
    ): JsonResponse {
        $model = $query->execute($cpJadwalConfigRoomMatkulId);

        if (! $model instanceof CpJadwalConfigRoomMatkul) {
            return $this->error('CpJadwalConfigRoomMatkul not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            CpJadwalConfigRoomMatkulResource::make(
                $action->execute(
                    id: (string) $cpJadwalConfigRoomMatkulId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'CpJadwalConfigRoomMatkul updated successfully.'
        );
    }

    public function destroy(
        string $cpJadwalConfigRoomMatkulId,
        GetCpJadwalConfigRoomMatkulDetailQuery $query,
        DeleteCpJadwalConfigRoomMatkulAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($cpJadwalConfigRoomMatkulId);

        if (! $model instanceof CpJadwalConfigRoomMatkul) {
            return $this->error('CpJadwalConfigRoomMatkul not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            CpJadwalConfigRoomMatkulResource::make(
                $action->execute((string) $cpJadwalConfigRoomMatkulId, $request->header('X-Request-Id'))
            )->resolve($request),
            'CpJadwalConfigRoomMatkul deleted successfully.'
        );
    }

public function bulkUpsert(
        BulkUpsertCpJadwalConfigRoomMatkulRequest $request,
        BulkUpsertCpJadwalConfigRoomMatkulAction $action
    ): JsonResponse
    {
        Gate::authorize('create', CpJadwalConfigRoomMatkul::class);

        $records = $action->execute(
            $request->toData(),
            $request->header('X-Request-Id')
        );

        return $this->success(
            $records->map(fn (CpJadwalConfigRoomMatkul $model): array => CpJadwalConfigRoomMatkulResource::make($model)->resolve($request))->values()->all(),
            'CpJadwalConfigRoomMatkul bulk upsert completed successfully.'
        );
    }
}