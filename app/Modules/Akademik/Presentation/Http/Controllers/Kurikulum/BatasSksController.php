<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateMKurikulumBatasSksAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreMKurikulumBatasSkRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteMKurikulumBatasSksAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateMKurikulumBatasSksAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateMKurikulumBatasSkRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMKurikulumBatasSksDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetMKurikulumBatasSksListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexMKurikulumBatasSkRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumBatasSks;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\MKurikulumBatasSksResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class BatasSksController extends ApiController
{
    public function index(
        string $mKurikulumId,
        IndexMKurikulumBatasSkRequest $request,
        GetMKurikulumBatasSksListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MKurikulumBatasSks::class);

        $paginator = $query->execute($request->toData(), [
                'id_kurikulum' => $mKurikulumId,
            ]);

        return $this->paginated($paginator, array_map(
            fn (MKurikulumBatasSks $model): array => MKurikulumBatasSksResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mKurikulumId,
        string $mKurikulumBatasSkId,
        GetMKurikulumBatasSksDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($mKurikulumBatasSkId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof MKurikulumBatasSks) {
            return $this->error('MKurikulumBatasSk not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MKurikulumBatasSksResource::make($model)->resolve(request()));
    }

    public function store(
        string $mKurikulumId,
        StoreMKurikulumBatasSkRequest $request,
        CreateMKurikulumBatasSksAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MKurikulumBatasSks::class);

        return $this->created(
            MKurikulumBatasSksResource::make(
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
        string $mKurikulumBatasSkId,
        UpdateMKurikulumBatasSkRequest $request,
        GetMKurikulumBatasSksDetailQuery $query,
        UpdateMKurikulumBatasSksAction $action,
    ): JsonResponse {
        $model = $query->execute($mKurikulumBatasSkId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof MKurikulumBatasSks) {
            return $this->error('MKurikulumBatasSk not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MKurikulumBatasSksResource::make(
                $action->execute(
                    id: (string) $mKurikulumBatasSkId,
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
            'MKurikulumBatasSk updated successfully.'
        );
    }

    public function destroy(
        string $mKurikulumId,
        string $mKurikulumBatasSkId,
        GetMKurikulumBatasSksDetailQuery $query,
        DeleteMKurikulumBatasSksAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mKurikulumBatasSkId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof MKurikulumBatasSks) {
            return $this->error('MKurikulumBatasSk not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MKurikulumBatasSksResource::make(
                $action->execute((string) $mKurikulumBatasSkId, $request->header('X-Request-Id'), [
                'id_kurikulum' => $mKurikulumId,
            ])
            )->resolve($request),
            'MKurikulumBatasSk deleted successfully.'
        );
    }
}