<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeRpsPertemuanAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeRpsPertemuanRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteObeRpsPertemuanAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeRpsPertemuanAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeRpsPertemuanRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeRpsPertemuanDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeRpsPertemuanListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeRpsPertemuanRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRpsPertemuan;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeRpsPertemuanResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class RpsPertemuanController extends ApiController
{
    public function index(
        string $obeRpId,
        IndexObeRpsPertemuanRequest $request,
        GetObeRpsPertemuanListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ObeRpsPertemuan::class);

        $paginator = $query->execute($request->toData(), [
                'id_obe_rps' => $obeRpId,
            ]);

        return $this->paginated($paginator, array_map(
            fn (ObeRpsPertemuan $model): array => ObeRpsPertemuanResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $obeRpId,
        string $obeRpsPertemuanId,
        GetObeRpsPertemuanDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($obeRpsPertemuanId, [
                'id_obe_rps' => $obeRpId,
            ]);

        if (! $model instanceof ObeRpsPertemuan) {
            return $this->error('ObeRpsPertemuan not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ObeRpsPertemuanResource::make($model)->resolve(request()));
    }

    public function store(
        string $obeRpId,
        StoreObeRpsPertemuanRequest $request,
        CreateObeRpsPertemuanAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeRpsPertemuan::class);

        return $this->created(
            ObeRpsPertemuanResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    forcedAttributes: [
                'id_obe_rps' => $obeRpId,
            ],

                )
            )->resolve($request)
        );
    }

    public function update(
        string $obeRpId,
        string $obeRpsPertemuanId,
        UpdateObeRpsPertemuanRequest $request,
        GetObeRpsPertemuanDetailQuery $query,
        UpdateObeRpsPertemuanAction $action,
    ): JsonResponse {
        $model = $query->execute($obeRpsPertemuanId, [
                'id_obe_rps' => $obeRpId,
            ]);

        if (! $model instanceof ObeRpsPertemuan) {
            return $this->error('ObeRpsPertemuan not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ObeRpsPertemuanResource::make(
                $action->execute(
                    id: (string) $obeRpsPertemuanId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),
                    constraints: [
                'id_obe_rps' => $obeRpId,
            ],
                    forcedAttributes: [
                'id_obe_rps' => $obeRpId,
            ],

                )
            )->resolve($request),
            'ObeRpsPertemuan updated successfully.'
        );
    }

    public function destroy(
        string $obeRpId,
        string $obeRpsPertemuanId,
        GetObeRpsPertemuanDetailQuery $query,
        DeleteObeRpsPertemuanAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($obeRpsPertemuanId, [
                'id_obe_rps' => $obeRpId,
            ]);

        if (! $model instanceof ObeRpsPertemuan) {
            return $this->error('ObeRpsPertemuan not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ObeRpsPertemuanResource::make(
                $action->execute((string) $obeRpsPertemuanId, $request->header('X-Request-Id'), [
                'id_obe_rps' => $obeRpId,
            ])
            )->resolve($request),
            'ObeRpsPertemuan deleted successfully.'
        );
    }
}