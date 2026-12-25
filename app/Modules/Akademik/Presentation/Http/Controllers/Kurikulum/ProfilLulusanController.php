<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\BulkUpsertObeProfilLulusanAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\BulkUpsertObeProfilLulusanRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeProfilLulusanAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeProfilLulusanRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteObeProfilLulusanAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeProfilLulusanAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeProfilLulusanRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeProfilLulusanDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeProfilLulusanListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeProfilLulusanRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeProfilLulusan;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeProfilLulusanResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ProfilLulusanController extends ApiController
{
    public function index(
        string $mKurikulumId,
        IndexObeProfilLulusanRequest $request,
        GetObeProfilLulusanListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ObeProfilLulusan::class);

        $paginator = $query->execute($request->toData(), [
                'id_kurikulum' => $mKurikulumId,
            ]);

        return $this->paginated($paginator, array_map(
            fn (ObeProfilLulusan $model): array => ObeProfilLulusanResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mKurikulumId,
        string $obeProfilLulusanId,
        GetObeProfilLulusanDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($obeProfilLulusanId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof ObeProfilLulusan) {
            return $this->error('ObeProfilLulusan not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ObeProfilLulusanResource::make($model)->resolve(request()));
    }

    public function store(
        string $mKurikulumId,
        StoreObeProfilLulusanRequest $request,
        CreateObeProfilLulusanAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeProfilLulusan::class);

        return $this->created(
            ObeProfilLulusanResource::make(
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
        string $obeProfilLulusanId,
        UpdateObeProfilLulusanRequest $request,
        GetObeProfilLulusanDetailQuery $query,
        UpdateObeProfilLulusanAction $action,
    ): JsonResponse {
        $model = $query->execute($obeProfilLulusanId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof ObeProfilLulusan) {
            return $this->error('ObeProfilLulusan not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ObeProfilLulusanResource::make(
                $action->execute(
                    id: (string) $obeProfilLulusanId,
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
            'ObeProfilLulusan updated successfully.'
        );
    }

    public function destroy(
        string $mKurikulumId,
        string $obeProfilLulusanId,
        GetObeProfilLulusanDetailQuery $query,
        DeleteObeProfilLulusanAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($obeProfilLulusanId, [
                'id_kurikulum' => $mKurikulumId,
            ]);

        if (! $model instanceof ObeProfilLulusan) {
            return $this->error('ObeProfilLulusan not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ObeProfilLulusanResource::make(
                $action->execute((string) $obeProfilLulusanId, $request->header('X-Request-Id'), [
                'id_kurikulum' => $mKurikulumId,
            ])
            )->resolve($request),
            'ObeProfilLulusan deleted successfully.'
        );
    }

public function bulkUpsert(
        string $mKurikulumId,
        BulkUpsertObeProfilLulusanRequest $request,
        BulkUpsertObeProfilLulusanAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeProfilLulusan::class);

        $records = $action->execute(
            $request->toData(),
            $request->header('X-Request-Id'), [
                'id_kurikulum' => $mKurikulumId,
            ], [
                'id_kurikulum' => $mKurikulumId,
            ]
        );

        return $this->success(
            $records->map(fn (ObeProfilLulusan $model): array => ObeProfilLulusanResource::make($model)->resolve($request))->values()->all(),
            'ObeProfilLulusan bulk upsert completed successfully.'
        );
    }
}