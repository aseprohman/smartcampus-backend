<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\BulkUpsertObeCplAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\BulkUpsertObeCplRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeCplAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeCplRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteObeCplAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeCplAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeCplRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeCplDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeCplListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeCplRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpl;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeCplResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class CplController extends ApiController
{
    public function index(
        string $mKurikulumId,
        IndexObeCplRequest $request,
        GetObeCplListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ObeCpl::class);

        $paginator = $query->execute($request->toData(), [
                'id_kurikulum' => $mKurikulumId,
            ]);

        return $this->paginated($paginator, array_map(
            fn (ObeCpl $model): array => ObeCplResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mKurikulumId,
        string $obeCplId,
        GetObeCplDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($obeCplId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof ObeCpl) {
            return $this->error('ObeCpl not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ObeCplResource::make($model)->resolve(request()));
    }

    public function store(
        string $mKurikulumId,
        StoreObeCplRequest $request,
        CreateObeCplAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeCpl::class);

        return $this->created(
            ObeCplResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    forcedAttributes: [
                'id_kurikulum' => $mKurikulumId,
            ],

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mKurikulumId,
        string $obeCplId,
        UpdateObeCplRequest $request,
        GetObeCplDetailQuery $query,
        UpdateObeCplAction $action,
    ): JsonResponse {
        $model = $query->execute($obeCplId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof ObeCpl) {
            return $this->error('ObeCpl not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ObeCplResource::make(
                $action->execute(
                    id: (string) $obeCplId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    constraints: [
                'id_kurikulum' => $mKurikulumId,
            ],
                    forcedAttributes: [
                'id_kurikulum' => $mKurikulumId,
            ],

                )
            )->resolve($request),
            'ObeCpl updated successfully.'
        );
    }

    public function destroy(
        string $mKurikulumId,
        string $obeCplId,
        GetObeCplDetailQuery $query,
        DeleteObeCplAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($obeCplId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof ObeCpl) {
            return $this->error('ObeCpl not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ObeCplResource::make(
                $action->execute((string) $obeCplId, $request->header('X-Request-Id'), [
                'id_kurikulum' => $mKurikulumId,
            ])
            )->resolve($request),
            'ObeCpl deleted successfully.'
        );
    }

public function bulkUpsert(
        string $mKurikulumId,
        BulkUpsertObeCplRequest $request,
        BulkUpsertObeCplAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeCpl::class);

        $records = $action->execute(
            $request->toData(),
            $request->header('X-Request-Id'), [
                'id_kurikulum' => $mKurikulumId,
            ], [
                'id_kurikulum' => $mKurikulumId,
            ]
        );

        return $this->success(
            $records->map(fn (ObeCpl $model): array => ObeCplResource::make($model)->resolve($request))->values()->all(),
            'ObeCpl bulk upsert completed successfully.'
        );
    }
}