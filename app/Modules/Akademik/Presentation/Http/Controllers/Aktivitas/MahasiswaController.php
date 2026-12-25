<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Aktivitas;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Aktivitas\CreateMahasiswaAktivitasAction;
use App\Modules\Akademik\Application\Actions\Aktivitas\DeleteMahasiswaAktivitasAction;
use App\Modules\Akademik\Application\Actions\Aktivitas\UpdateMahasiswaAktivitasAction;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMahasiswaAktivitasDetailQuery;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMahasiswaAktivitasListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitas;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\IndexMahasiswaAktivitaRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\StoreMahasiswaAktivitaRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\UpdateMahasiswaAktivitaRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Aktivitas\MahasiswaAktivitasResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MahasiswaController extends ApiController
{
    public function index(
        IndexMahasiswaAktivitaRequest $request,
        GetMahasiswaAktivitasListQuery $query
    ): JsonResponse {
        Gate::authorize('viewAny', MahasiswaAktivitas::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MahasiswaAktivitas $model): array => MahasiswaAktivitasResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mahasiswaAktivitaId,
        GetMahasiswaAktivitasDetailQuery $query
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitaId);

        if (! $model instanceof MahasiswaAktivitas) {
            return $this->error('MahasiswaAktivita not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MahasiswaAktivitasResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMahasiswaAktivitaRequest $request,
        CreateMahasiswaAktivitasAction $action
    ): JsonResponse {
        Gate::authorize('create', MahasiswaAktivitas::class);

        return $this->created(
            MahasiswaAktivitasResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mahasiswaAktivitaId,
        UpdateMahasiswaAktivitaRequest $request,
        GetMahasiswaAktivitasDetailQuery $query,
        UpdateMahasiswaAktivitasAction $action,
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitaId);

        if (! $model instanceof MahasiswaAktivitas) {
            return $this->error('MahasiswaAktivita not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MahasiswaAktivitasResource::make(
                $action->execute(
                    id: (string) $mahasiswaAktivitaId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'MahasiswaAktivita updated successfully.'
        );
    }

    public function destroy(
        string $mahasiswaAktivitaId,
        GetMahasiswaAktivitasDetailQuery $query,
        DeleteMahasiswaAktivitasAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitaId);

        if (! $model instanceof MahasiswaAktivitas) {
            return $this->error('MahasiswaAktivita not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MahasiswaAktivitasResource::make(
                $action->execute((string) $mahasiswaAktivitaId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MahasiswaAktivita deleted successfully.'
        );
    }
}
