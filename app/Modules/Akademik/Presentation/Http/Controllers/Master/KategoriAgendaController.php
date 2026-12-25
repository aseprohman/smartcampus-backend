<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Master;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Master\CreateMKategoriAgendaAction;
use App\Modules\Akademik\Presentation\Http\Requests\Master\StoreMKategoriAgendaRequest;
use App\Modules\Akademik\Application\Actions\Master\DeleteMKategoriAgendaAction;
use App\Modules\Akademik\Application\Actions\Master\UpdateMKategoriAgendaAction;
use App\Modules\Akademik\Presentation\Http\Requests\Master\UpdateMKategoriAgendaRequest;
use App\Modules\Akademik\Application\Queries\Master\GetMKategoriAgendaDetailQuery;
use App\Modules\Akademik\Application\Queries\Master\GetMKategoriAgendaListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Master\IndexMKategoriAgendaRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MKategoriAgenda;
use App\Modules\Akademik\Presentation\Http\Resources\Master\MKategoriAgendaResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class KategoriAgendaController extends ApiController
{
    public function index(
        IndexMKategoriAgendaRequest $request,
        GetMKategoriAgendaListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MKategoriAgenda::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MKategoriAgenda $model): array => MKategoriAgendaResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mKategoriAgendaId,
        GetMKategoriAgendaDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($mKategoriAgendaId);

        if (! $model instanceof MKategoriAgenda) {
            return $this->error('MKategoriAgenda not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MKategoriAgendaResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMKategoriAgendaRequest $request,
        CreateMKategoriAgendaAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MKategoriAgenda::class);

        return $this->created(
            MKategoriAgendaResource::make(
                $action->execute($request->toData(), $request->header('X-Request-Id'))
            )->resolve($request)
        );
    }

    public function update(
        string $mKategoriAgendaId,
        UpdateMKategoriAgendaRequest $request,
        GetMKategoriAgendaDetailQuery $query,
        UpdateMKategoriAgendaAction $action,
    ): JsonResponse {
        $model = $query->execute($mKategoriAgendaId);

        if (! $model instanceof MKategoriAgenda) {
            return $this->error('MKategoriAgenda not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MKategoriAgendaResource::make(
                $action->execute(
                    (string) $mKategoriAgendaId,
                    $request->toData(),
                    $request->header('X-Request-Id')
                )
            )->resolve($request),
            'MKategoriAgenda updated successfully.'
        );
    }

    public function destroy(
        string $mKategoriAgendaId,
        GetMKategoriAgendaDetailQuery $query,
        DeleteMKategoriAgendaAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mKategoriAgendaId);

        if (! $model instanceof MKategoriAgenda) {
            return $this->error('MKategoriAgenda not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MKategoriAgendaResource::make(
                $action->execute((string) $mKategoriAgendaId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MKategoriAgenda deleted successfully.'
        );
    }
}