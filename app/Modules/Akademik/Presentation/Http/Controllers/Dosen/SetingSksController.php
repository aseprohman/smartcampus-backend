<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Dosen;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Dosen\CloneDosenSetingSksAction;
use App\Modules\Akademik\Application\Actions\Dosen\CreateDosenSetingSksAction;
use App\Modules\Akademik\Application\Actions\Dosen\DeleteDosenSetingSksAction;
use App\Modules\Akademik\Application\Actions\Dosen\UpdateDosenSetingSksAction;
use App\Modules\Akademik\Application\Queries\Dosen\GetDosenSetingSksDetailQuery;
use App\Modules\Akademik\Application\Queries\Dosen\GetDosenSetingSksListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenSetingSks;
use App\Modules\Akademik\Presentation\Http\Requests\Dosen\CloneDosenSetingSksRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Dosen\IndexDosenSetingSkRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Dosen\StoreDosenSetingSkRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Dosen\UpdateDosenSetingSkRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Dosen\DosenSetingSksResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class SetingSksController extends ApiController
{
    public function index(
        IndexDosenSetingSkRequest $request,
        GetDosenSetingSksListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', DosenSetingSks::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (DosenSetingSks $model): array => DosenSetingSksResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $dosenSetingSkId,
        GetDosenSetingSksDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($dosenSetingSkId);

        if (! $model instanceof DosenSetingSks) {
            return $this->error('DosenSetingSk not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(DosenSetingSksResource::make($model)->resolve(request()));
    }

    public function store(
        StoreDosenSetingSkRequest $request,
        CreateDosenSetingSksAction $action
    ): JsonResponse
    {
        Gate::authorize('create', DosenSetingSks::class);

        return $this->created(
            DosenSetingSksResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function clone(
        CloneDosenSetingSksRequest $request,
        CloneDosenSetingSksAction $action,
    ): JsonResponse
    {
        Gate::authorize('create', DosenSetingSks::class);

        $records = $action->execute(
            $request->toData(),
            $request->user() !== null ? (string) $request->user()->getAuthIdentifier() : null,
        );

        return $this->success([
            'cloned_count' => $records->count(),
            'items' => $records
                ->map(fn (DosenSetingSks $model): array => DosenSetingSksResource::make($model)->resolve($request))
                ->values()
                ->all(),
        ], 'Setting SKS dosen berhasil dikloning.');
    }

    public function update(
        string $dosenSetingSkId,
        UpdateDosenSetingSkRequest $request,
        GetDosenSetingSksDetailQuery $query,
        UpdateDosenSetingSksAction $action,
    ): JsonResponse {
        $model = $query->execute($dosenSetingSkId);

        if (! $model instanceof DosenSetingSks) {
            return $this->error('DosenSetingSk not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            DosenSetingSksResource::make(
                $action->execute(
                    id: (string) $dosenSetingSkId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'DosenSetingSk updated successfully.'
        );
    }

    public function destroy(
        string $dosenSetingSkId,
        GetDosenSetingSksDetailQuery $query,
        DeleteDosenSetingSksAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($dosenSetingSkId);

        if (! $model instanceof DosenSetingSks) {
            return $this->error('DosenSetingSk not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            DosenSetingSksResource::make(
                $action->execute((string) $dosenSetingSkId, $request->header('X-Request-Id'))
            )->resolve($request),
            'DosenSetingSk deleted successfully.'
        );
    }
}
