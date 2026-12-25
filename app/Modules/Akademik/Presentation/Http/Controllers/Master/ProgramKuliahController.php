<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Master;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Master\CreateProgramKuliahAction;
use App\Modules\Akademik\Presentation\Http\Requests\Master\StoreProgramKuliahRequest;
use App\Modules\Akademik\Application\Actions\Master\DeleteProgramKuliahAction;
use App\Modules\Akademik\Application\Actions\Master\UpdateProgramKuliahAction;
use App\Modules\Akademik\Presentation\Http\Requests\Master\UpdateProgramKuliahRequest;
use App\Modules\Akademik\Application\Queries\Master\GetProgramKuliahDetailQuery;
use App\Modules\Akademik\Application\Queries\Master\GetProgramKuliahListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Master\IndexProgramKuliahRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\ProgramKuliah;
use App\Modules\Akademik\Presentation\Http\Resources\Master\ProgramKuliahResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ProgramKuliahController extends ApiController
{
    public function index(
        IndexProgramKuliahRequest $request,
        GetProgramKuliahListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ProgramKuliah::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (ProgramKuliah $model): array => ProgramKuliahResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $programKuliahId,
        GetProgramKuliahDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($programKuliahId);

        if (! $model instanceof ProgramKuliah) {
            return $this->error('ProgramKuliah not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ProgramKuliahResource::make($model)->resolve(request()));
    }

    public function store(
        StoreProgramKuliahRequest $request,
        CreateProgramKuliahAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ProgramKuliah::class);

        return $this->created(
            ProgramKuliahResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $programKuliahId,
        UpdateProgramKuliahRequest $request,
        GetProgramKuliahDetailQuery $query,
        UpdateProgramKuliahAction $action,
    ): JsonResponse {
        $model = $query->execute($programKuliahId);

        if (! $model instanceof ProgramKuliah) {
            return $this->error('ProgramKuliah not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ProgramKuliahResource::make(
                $action->execute(
                    id: (string) $programKuliahId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'ProgramKuliah updated successfully.'
        );
    }

    public function destroy(
        string $programKuliahId,
        GetProgramKuliahDetailQuery $query,
        DeleteProgramKuliahAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($programKuliahId);

        if (! $model instanceof ProgramKuliah) {
            return $this->error('ProgramKuliah not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ProgramKuliahResource::make(
                $action->execute((string) $programKuliahId, $request->header('X-Request-Id'))
            )->resolve($request),
            'ProgramKuliah deleted successfully.'
        );
    }
}