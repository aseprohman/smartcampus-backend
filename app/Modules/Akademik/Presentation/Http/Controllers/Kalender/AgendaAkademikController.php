<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kalender;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Master\CreateMAgendaAkademikAction;
use App\Modules\Akademik\Application\Actions\Master\DeleteMAgendaAkademikAction;
use App\Modules\Akademik\Application\Actions\Master\UpdateMAgendaAkademikAction;
use App\Modules\Akademik\Application\Queries\Master\GetMAgendaAkademikDetailQuery;
use App\Modules\Akademik\Application\Queries\Master\GetMAgendaAkademikListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MAgendaAkademik;
use App\Modules\Akademik\Presentation\Http\Requests\Master\IndexMAgendaAkademikRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Master\StoreMAgendaAkademikRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Master\UpdateMAgendaAkademikRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Master\MAgendaAkademikResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class AgendaAkademikController extends ApiController
{
    public function index(IndexMAgendaAkademikRequest $request, GetMAgendaAkademikListQuery $query): JsonResponse
    {
        Gate::authorize('viewAny', MAgendaAkademik::class);
        $paginator = $query->execute($request->toData());

        return $this->paginated(
            $paginator,
            array_map(
                fn (MAgendaAkademik $model): array => MAgendaAkademikResource::make($model)->resolve($request),
                $paginator->items(),
            ),
        );
    }

    public function show(string $mAgendaAkademikId, Request $request, GetMAgendaAkademikDetailQuery $query): JsonResponse
    {
        $model = $query->execute($mAgendaAkademikId);

        if (! $model instanceof MAgendaAkademik) {
            return $this->error('Agenda akademik not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MAgendaAkademikResource::make($model)->resolve($request));
    }

    public function store(StoreMAgendaAkademikRequest $request, CreateMAgendaAkademikAction $action): JsonResponse
    {
        Gate::authorize('create', MAgendaAkademik::class);

        return $this->created(MAgendaAkademikResource::make($action->execute($request->toData(), $request->header('X-Request-Id')))->resolve($request));
    }

    public function update(string $mAgendaAkademikId, UpdateMAgendaAkademikRequest $request, GetMAgendaAkademikDetailQuery $query, UpdateMAgendaAkademikAction $action): JsonResponse
    {
        $model = $query->execute($mAgendaAkademikId);

        if (! $model instanceof MAgendaAkademik) {
            return $this->error('Agenda akademik not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(MAgendaAkademikResource::make($action->execute($mAgendaAkademikId, $request->toData(), $request->header('X-Request-Id')))->resolve($request));
    }

    public function destroy(string $mAgendaAkademikId, Request $request, GetMAgendaAkademikDetailQuery $query, DeleteMAgendaAkademikAction $action): JsonResponse
    {
        $model = $query->execute($mAgendaAkademikId);

        if (! $model instanceof MAgendaAkademik) {
            return $this->error('Agenda akademik not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(MAgendaAkademikResource::make($action->execute($mAgendaAkademikId, $request->header('X-Request-Id')))->resolve($request), 'Agenda akademik deleted successfully.');
    }
}
