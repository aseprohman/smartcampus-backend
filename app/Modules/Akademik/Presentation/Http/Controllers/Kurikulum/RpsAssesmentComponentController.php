<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeAssesmentComponentAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeAssesmentComponentRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteObeAssesmentComponentAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeAssesmentComponentAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeAssesmentComponentRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeAssesmentComponentDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeAssesmentComponentListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeAssesmentComponentRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeAssesmentComponent;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeAssesmentComponentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class RpsAssesmentComponentController extends ApiController
{
    public function index(
        string $obeRpId,
        IndexObeAssesmentComponentRequest $request,
        GetObeAssesmentComponentListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ObeAssesmentComponent::class);

        $paginator = $query->execute($request->toData(), [
                'id_obe_rps' => $obeRpId,
            ]);

        return $this->paginated($paginator, array_map(
            fn (ObeAssesmentComponent $model): array => ObeAssesmentComponentResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $obeRpId,
        string $obeAssesmentComponentId,
        GetObeAssesmentComponentDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($obeAssesmentComponentId, [
                'id_obe_rps' => $obeRpId,
            ]);

        if (! $model instanceof ObeAssesmentComponent) {
            return $this->error('ObeAssesmentComponent not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ObeAssesmentComponentResource::make($model)->resolve(request()));
    }

    public function store(
        string $obeRpId,
        StoreObeAssesmentComponentRequest $request,
        CreateObeAssesmentComponentAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeAssesmentComponent::class);

        return $this->created(
            ObeAssesmentComponentResource::make(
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
        string $obeAssesmentComponentId,
        UpdateObeAssesmentComponentRequest $request,
        GetObeAssesmentComponentDetailQuery $query,
        UpdateObeAssesmentComponentAction $action,
    ): JsonResponse {
        $model = $query->execute($obeAssesmentComponentId, [
                'id_obe_rps' => $obeRpId,
            ]);

        if (! $model instanceof ObeAssesmentComponent) {
            return $this->error('ObeAssesmentComponent not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ObeAssesmentComponentResource::make(
                $action->execute(
                    id: (string) $obeAssesmentComponentId,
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
            'ObeAssesmentComponent updated successfully.'
        );
    }

    public function destroy(
        string $obeRpId,
        string $obeAssesmentComponentId,
        GetObeAssesmentComponentDetailQuery $query,
        DeleteObeAssesmentComponentAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($obeAssesmentComponentId, [
                'id_obe_rps' => $obeRpId,
            ]);

        if (! $model instanceof ObeAssesmentComponent) {
            return $this->error('ObeAssesmentComponent not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ObeAssesmentComponentResource::make(
                $action->execute((string) $obeAssesmentComponentId, $request->header('X-Request-Id'), [
                'id_obe_rps' => $obeRpId,
            ])
            )->resolve($request),
            'ObeAssesmentComponent deleted successfully.'
        );
    }
}