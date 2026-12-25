<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Master;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Master\BulkUpsertMProdiAllAction;
use App\Modules\Akademik\Presentation\Http\Requests\Master\BulkUpsertMProdiAllRequest;
use App\Modules\Akademik\Application\Actions\Master\CreateMProdiAllAction;
use App\Modules\Akademik\Presentation\Http\Requests\Master\StoreMProdiAllRequest;
use App\Modules\Akademik\Application\Actions\Master\DeleteMProdiAllAction;
use App\Modules\Akademik\Application\Actions\Master\UpdateMProdiAllAction;
use App\Modules\Akademik\Presentation\Http\Requests\Master\UpdateMProdiAllRequest;
use App\Modules\Akademik\Application\Queries\Master\GetMProdiAllDetailQuery;
use App\Modules\Akademik\Application\Queries\Master\GetMProdiAllListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Master\IndexMProdiAllRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MProdiAll;
use App\Modules\Akademik\Presentation\Http\Resources\Master\MProdiAllResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ProdiController extends ApiController
{
    public function index(
        IndexMProdiAllRequest $request,
        GetMProdiAllListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MProdiAll::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MProdiAll $model): array => MProdiAllResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mProdiAllId,
        GetMProdiAllDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($mProdiAllId);

        if (! $model instanceof MProdiAll) {
            return $this->error('MProdiAll not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MProdiAllResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMProdiAllRequest $request,
        CreateMProdiAllAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MProdiAll::class);

        return $this->created(
            MProdiAllResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mProdiAllId,
        UpdateMProdiAllRequest $request,
        GetMProdiAllDetailQuery $query,
        UpdateMProdiAllAction $action,
    ): JsonResponse {
        $model = $query->execute($mProdiAllId);

        if (! $model instanceof MProdiAll) {
            return $this->error('MProdiAll not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MProdiAllResource::make(
                $action->execute(
                    id: (string) $mProdiAllId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'MProdiAll updated successfully.'
        );
    }

    public function destroy(
        string $mProdiAllId,
        GetMProdiAllDetailQuery $query,
        DeleteMProdiAllAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mProdiAllId);

        if (! $model instanceof MProdiAll) {
            return $this->error('MProdiAll not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MProdiAllResource::make(
                $action->execute((string) $mProdiAllId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MProdiAll deleted successfully.'
        );
    }

public function bulkUpsert(
        BulkUpsertMProdiAllRequest $request,
        BulkUpsertMProdiAllAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MProdiAll::class);

        $records = $action->execute(
            $request->toData(),
            $request->header('X-Request-Id')
        );

        return $this->success(
            $records->map(fn (MProdiAll $model): array => MProdiAllResource::make($model)->resolve($request))->values()->all(),
            'MProdiAll bulk upsert completed successfully.'
        );
    }
}