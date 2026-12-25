<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Penilaian;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Penilaian\BulkUpsertMahasiswaNilaiMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\BulkUpsertMahasiswaNilaiMatkulRequest;
use App\Modules\Akademik\Application\Actions\Penilaian\CreateMahasiswaNilaiMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\StoreMahasiswaNilaiMatkulRequest;
use App\Modules\Akademik\Application\Actions\Penilaian\DeleteMahasiswaNilaiMatkulAction;
use App\Modules\Akademik\Application\Actions\Penilaian\UpdateMahasiswaNilaiMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\UpdateMahasiswaNilaiMatkulRequest;
use App\Modules\Akademik\Application\Queries\Penilaian\GetMahasiswaNilaiMatkulDetailQuery;
use App\Modules\Akademik\Application\Queries\Penilaian\GetMahasiswaNilaiMatkulListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\IndexMahasiswaNilaiMatkulRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaNilaiMatkul;
use App\Modules\Akademik\Presentation\Http\Resources\Penilaian\MahasiswaNilaiMatkulResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class NilaiMatkulController extends ApiController
{
    public function index(
        IndexMahasiswaNilaiMatkulRequest $request,
        GetMahasiswaNilaiMatkulListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MahasiswaNilaiMatkul::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MahasiswaNilaiMatkul $model): array => MahasiswaNilaiMatkulResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mahasiswaNilaiMatkulId,
        GetMahasiswaNilaiMatkulDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($mahasiswaNilaiMatkulId);

        if (! $model instanceof MahasiswaNilaiMatkul) {
            return $this->error('MahasiswaNilaiMatkul not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MahasiswaNilaiMatkulResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMahasiswaNilaiMatkulRequest $request,
        CreateMahasiswaNilaiMatkulAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MahasiswaNilaiMatkul::class);

        return $this->created(
            MahasiswaNilaiMatkulResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mahasiswaNilaiMatkulId,
        UpdateMahasiswaNilaiMatkulRequest $request,
        GetMahasiswaNilaiMatkulDetailQuery $query,
        UpdateMahasiswaNilaiMatkulAction $action,
    ): JsonResponse {
        $model = $query->execute($mahasiswaNilaiMatkulId);

        if (! $model instanceof MahasiswaNilaiMatkul) {
            return $this->error('MahasiswaNilaiMatkul not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MahasiswaNilaiMatkulResource::make(
                $action->execute(
                    id: (string) $mahasiswaNilaiMatkulId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'MahasiswaNilaiMatkul updated successfully.'
        );
    }

    public function destroy(
        string $mahasiswaNilaiMatkulId,
        GetMahasiswaNilaiMatkulDetailQuery $query,
        DeleteMahasiswaNilaiMatkulAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mahasiswaNilaiMatkulId);

        if (! $model instanceof MahasiswaNilaiMatkul) {
            return $this->error('MahasiswaNilaiMatkul not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MahasiswaNilaiMatkulResource::make(
                $action->execute((string) $mahasiswaNilaiMatkulId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MahasiswaNilaiMatkul deleted successfully.'
        );
    }

public function bulkUpsert(
        BulkUpsertMahasiswaNilaiMatkulRequest $request,
        BulkUpsertMahasiswaNilaiMatkulAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MahasiswaNilaiMatkul::class);

        $records = $action->execute(
            $request->toData(),
            $request->header('X-Request-Id')
        );

        return $this->success(
            $records->map(fn (MahasiswaNilaiMatkul $model): array => MahasiswaNilaiMatkulResource::make($model)->resolve($request))->values()->all(),
            'MahasiswaNilaiMatkul bulk upsert completed successfully.'
        );
    }
}