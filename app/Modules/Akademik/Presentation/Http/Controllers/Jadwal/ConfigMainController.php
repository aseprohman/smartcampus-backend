<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Jadwal;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Jadwal\BulkUpsertCpJadwalConfigMainAction;
use App\Modules\Akademik\Application\Actions\Jadwal\CreateCpJadwalConfigMainAction;
use App\Modules\Akademik\Application\Actions\Jadwal\DeleteCpJadwalConfigMainAction;
use App\Modules\Akademik\Application\Actions\Jadwal\UpdateCpJadwalConfigMainAction;
use App\Modules\Akademik\Application\Queries\Jadwal\GetCpJadwalConfigMainDetailQuery;
use App\Modules\Akademik\Application\Queries\Jadwal\GetCpJadwalConfigMainListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigMain;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\BulkUpsertCpJadwalConfigMainRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\IndexCpJadwalConfigMainRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\StoreCpJadwalConfigMainRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\UpdateCpJadwalConfigMainRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Jadwal\CpJadwalConfigMainResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ConfigMainController extends ApiController
{
    public function index(
        IndexCpJadwalConfigMainRequest $request,
        GetCpJadwalConfigMainListQuery $query
    ): JsonResponse {
        Gate::authorize('viewAny', CpJadwalConfigMain::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (CpJadwalConfigMain $model): array => CpJadwalConfigMainResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $cpJadwalConfigMainId,
        GetCpJadwalConfigMainDetailQuery $query
    ): JsonResponse {
        $model = $query->execute($cpJadwalConfigMainId);

        if (! $model instanceof CpJadwalConfigMain) {
            return $this->error('CpJadwalConfigMain not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(CpJadwalConfigMainResource::make($model)->resolve(request()));
    }

    public function store(
        StoreCpJadwalConfigMainRequest $request,
        CreateCpJadwalConfigMainAction $action
    ): JsonResponse {
        Gate::authorize('create', CpJadwalConfigMain::class);

        return $this->created(
            CpJadwalConfigMainResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $cpJadwalConfigMainId,
        UpdateCpJadwalConfigMainRequest $request,
        GetCpJadwalConfigMainDetailQuery $query,
        UpdateCpJadwalConfigMainAction $action,
    ): JsonResponse {
        $model = $query->execute($cpJadwalConfigMainId);

        if (! $model instanceof CpJadwalConfigMain) {
            return $this->error('CpJadwalConfigMain not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            CpJadwalConfigMainResource::make(
                $action->execute(
                    id: (string) $cpJadwalConfigMainId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'CpJadwalConfigMain updated successfully.'
        );
    }

    public function destroy(
        string $cpJadwalConfigMainId,
        GetCpJadwalConfigMainDetailQuery $query,
        DeleteCpJadwalConfigMainAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($cpJadwalConfigMainId);

        if (! $model instanceof CpJadwalConfigMain) {
            return $this->error('CpJadwalConfigMain not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            CpJadwalConfigMainResource::make(
                $action->execute((string) $cpJadwalConfigMainId, $request->header('X-Request-Id'))
            )->resolve($request),
            'CpJadwalConfigMain deleted successfully.'
        );
    }

    public function bulkUpdate(
        BulkUpsertCpJadwalConfigMainRequest $request,
        BulkUpsertCpJadwalConfigMainAction $action
    ): JsonResponse {
        Gate::authorize('bulkUpdate', CpJadwalConfigMain::class);

        $records = $action->execute($request->toData());

        return $this->success(
            $records->map(fn (CpJadwalConfigMain $model): array => CpJadwalConfigMainResource::make($model)->resolve($request))->values()->all(),
            'Schedule main configurations updated successfully.'
        );
    }
}
