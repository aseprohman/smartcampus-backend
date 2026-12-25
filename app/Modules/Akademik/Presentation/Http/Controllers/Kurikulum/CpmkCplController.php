<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\BulkUpsertObeCpmkCplAction;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeHierarchyTreeBuilder;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\BulkUpsertObeCpmkCplRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeCpmkCplAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeCpmkCplRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteObeCpmkCplAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeCpmkCplAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeCpmkCplRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeCpmkCplDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeCpmkCplListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeCpmkCplRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmkCpl;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeCpmkCplResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class CpmkCplController extends ApiController
{
    public function index(
        IndexObeCpmkCplRequest $request,
        GetObeCpmkCplListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ObeCpmkCpl::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (ObeCpmkCpl $model): array => ObeCpmkCplResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $obeCpmkCplId,
        GetObeCpmkCplDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($obeCpmkCplId);

        if (! $model instanceof ObeCpmkCpl) {
            return $this->error('ObeCpmkCpl not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ObeCpmkCplResource::make($model)->resolve(request()));
    }

    public function treeCPL(
        int|string $mKurikulumId,
        Request $request,
        ObeHierarchyTreeBuilder $treeBuilder,
    ): JsonResponse {
        Gate::authorize('viewAny', ObeCpmkCpl::class);

        return $this->success(
            $treeBuilder->build($mKurikulumId, $request->boolean('isJson')),
            'OBE CPL-CPMK tree retrieved successfully.'
        );
    }

    public function store(
        StoreObeCpmkCplRequest $request,
        CreateObeCpmkCplAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeCpmkCpl::class);

        return $this->created(
            ObeCpmkCplResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $obeCpmkCplId,
        UpdateObeCpmkCplRequest $request,
        GetObeCpmkCplDetailQuery $query,
        UpdateObeCpmkCplAction $action,
    ): JsonResponse {
        $model = $query->execute($obeCpmkCplId);

        if (! $model instanceof ObeCpmkCpl) {
            return $this->error('ObeCpmkCpl not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ObeCpmkCplResource::make(
                $action->execute(
                    id: (string) $obeCpmkCplId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'ObeCpmkCpl updated successfully.'
        );
    }

    public function destroy(
        string $obeCpmkCplId,
        GetObeCpmkCplDetailQuery $query,
        DeleteObeCpmkCplAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($obeCpmkCplId);

        if (! $model instanceof ObeCpmkCpl) {
            return $this->error('ObeCpmkCpl not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ObeCpmkCplResource::make(
                $action->execute((string) $obeCpmkCplId, $request->header('X-Request-Id'))
            )->resolve($request),
            'ObeCpmkCpl deleted successfully.'
        );
    }

    public function bulkUpsert(
        BulkUpsertObeCpmkCplRequest $request,
        BulkUpsertObeCpmkCplAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeCpmkCpl::class);

        $records = $request->usesRelationSyncPayload()
            ? $action->upsertForCpl(
                kurikulumId: (int) $request->relationSyncKurikulumId(),
                cplId: (int) $request->relationSyncCplId(),
                items: $request->toData(),
                actorId: $request->header('X-Request-Id'),
            )
            : $action->execute(
                $request->toData(),
                $request->header('X-Request-Id')
            );

        return $this->success(
            $records->map(fn (ObeCpmkCpl $model): array => ObeCpmkCplResource::make($model)->resolve($request))->values()->all(),
            'ObeCpmkCpl bulk upsert completed successfully.'
        );
    }
}
