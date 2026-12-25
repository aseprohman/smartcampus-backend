<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Aktivitas;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Aktivitas\CreateMJenisAktivitasAction;
use App\Modules\Akademik\Application\Actions\Aktivitas\UpdateMJenisAktivitasAction;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMJenisAktivitasDetailQuery;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMJenisAktivitasListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MJenisAktivitas;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\IndexMJenisAktivitaRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\StoreMJenisAktivitaRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\UpdateMJenisAktivitaRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Aktivitas\MJenisAktivitasResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class JenisController extends ApiController
{
    public function index(
        IndexMJenisAktivitaRequest $request,
        GetMJenisAktivitasListQuery $query
    ): JsonResponse {
        Gate::authorize('viewAny', MJenisAktivitas::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MJenisAktivitas $model): array => MJenisAktivitasResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mJenisAktivitaId,
        GetMJenisAktivitasDetailQuery $query
    ): JsonResponse {
        $model = $query->execute($mJenisAktivitaId);

        if (! $model instanceof MJenisAktivitas) {
            return $this->error('MJenisAktivita not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MJenisAktivitasResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMJenisAktivitaRequest $request,
        CreateMJenisAktivitasAction $action
    ): JsonResponse {
        Gate::authorize('create', MJenisAktivitas::class);

        return $this->created(
            MJenisAktivitasResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mJenisAktivitaId,
        UpdateMJenisAktivitaRequest $request,
        GetMJenisAktivitasDetailQuery $query,
        UpdateMJenisAktivitasAction $action,
    ): JsonResponse {
        $model = $query->execute($mJenisAktivitaId);

        if (! $model instanceof MJenisAktivitas) {
            return $this->error('MJenisAktivita not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MJenisAktivitasResource::make(
                $action->execute(
                    id: (string) $mJenisAktivitaId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'MJenisAktivita updated successfully.'
        );
    }
}
