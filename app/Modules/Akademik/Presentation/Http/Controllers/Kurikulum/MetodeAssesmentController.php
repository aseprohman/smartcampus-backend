<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeMetodeAssesmentAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeMetodeAssesmentRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteObeMetodeAssesmentAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeMetodeAssesmentAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeMetodeAssesmentRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeMetodeAssesmentDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeMetodeAssesmentListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeMetodeAssesmentRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeMetodeAssesment;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeMetodeAssesmentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MetodeAssesmentController extends ApiController
{
    public function index(
        IndexObeMetodeAssesmentRequest $request,
        GetObeMetodeAssesmentListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ObeMetodeAssesment::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (ObeMetodeAssesment $model): array => ObeMetodeAssesmentResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $obeMetodeAssesmentId,
        GetObeMetodeAssesmentDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($obeMetodeAssesmentId);

        if (! $model instanceof ObeMetodeAssesment) {
            return $this->error('ObeMetodeAssesment not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ObeMetodeAssesmentResource::make($model)->resolve(request()));
    }

    public function store(
        StoreObeMetodeAssesmentRequest $request,
        CreateObeMetodeAssesmentAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeMetodeAssesment::class);

        return $this->created(
            ObeMetodeAssesmentResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $obeMetodeAssesmentId,
        UpdateObeMetodeAssesmentRequest $request,
        GetObeMetodeAssesmentDetailQuery $query,
        UpdateObeMetodeAssesmentAction $action,
    ): JsonResponse {
        $model = $query->execute($obeMetodeAssesmentId);

        if (! $model instanceof ObeMetodeAssesment) {
            return $this->error('ObeMetodeAssesment not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ObeMetodeAssesmentResource::make(
                $action->execute(
                    id: (string) $obeMetodeAssesmentId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'ObeMetodeAssesment updated successfully.'
        );
    }

    public function destroy(
        string $obeMetodeAssesmentId,
        GetObeMetodeAssesmentDetailQuery $query,
        DeleteObeMetodeAssesmentAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($obeMetodeAssesmentId);

        if (! $model instanceof ObeMetodeAssesment) {
            return $this->error('ObeMetodeAssesment not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ObeMetodeAssesmentResource::make(
                $action->execute((string) $obeMetodeAssesmentId, $request->header('X-Request-Id'))
            )->resolve($request),
            'ObeMetodeAssesment deleted successfully.'
        );
    }
}