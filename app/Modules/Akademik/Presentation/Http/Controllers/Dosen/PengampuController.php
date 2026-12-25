<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Dosen;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Dosen\CreateDosenMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Dosen\StoreDosenMatkulRequest;
use App\Modules\Akademik\Application\Actions\Dosen\DeleteDosenMatkulAction;
use App\Modules\Akademik\Application\Actions\Dosen\UpdateDosenMatkulAction;
use App\Modules\Akademik\Presentation\Http\Requests\Dosen\UpdateDosenMatkulRequest;
use App\Modules\Akademik\Application\Queries\Dosen\GetDosenMatkulDetailQuery;
use App\Modules\Akademik\Application\Queries\Dosen\GetDosenMatkulListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Dosen\IndexDosenMatkulRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMatkul;
use App\Modules\Akademik\Presentation\Http\Resources\Dosen\DosenMatkulResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class PengampuController extends ApiController
{
    public function index(
        IndexDosenMatkulRequest $request,
        GetDosenMatkulListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', DosenMatkul::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (DosenMatkul $model): array => DosenMatkulResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $dosenMatkulId,
        GetDosenMatkulDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($dosenMatkulId);

        if (! $model instanceof DosenMatkul) {
            return $this->error('DosenMatkul not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(DosenMatkulResource::make($model)->resolve(request()));
    }

    public function store(
        StoreDosenMatkulRequest $request,
        CreateDosenMatkulAction $action
    ): JsonResponse
    {
        Gate::authorize('create', DosenMatkul::class);

        $records = $action->execute(
            data: $request->toData(),
            actorId: $request->user() !== null ? (string) $request->user()->getAuthIdentifier() : null,
        );

        return $this->created(
            $records
                ->map(fn (DosenMatkul $model): array => DosenMatkulResource::make($model)->resolve($request))
                ->values()
                ->all(),
            'Mata kuliah pengampu berhasil disimpan.',
        );
    }

    public function update(
        string $dosenMatkulId,
        UpdateDosenMatkulRequest $request,
        GetDosenMatkulDetailQuery $query,
        UpdateDosenMatkulAction $action,
    ): JsonResponse {
        $model = $query->execute($dosenMatkulId);

        if (! $model instanceof DosenMatkul) {
            return $this->error('DosenMatkul not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            DosenMatkulResource::make(
                $action->execute(
                    id: (string) $dosenMatkulId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'DosenMatkul updated successfully.'
        );
    }

    public function destroy(
        string $dosenMatkulId,
        GetDosenMatkulDetailQuery $query,
        DeleteDosenMatkulAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($dosenMatkulId);

        if (! $model instanceof DosenMatkul) {
            return $this->error('DosenMatkul not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            DosenMatkulResource::make(
                $action->execute((string) $dosenMatkulId, $request->header('X-Request-Id'))
            )->resolve($request),
            'DosenMatkul deleted successfully.'
        );
    }
}
