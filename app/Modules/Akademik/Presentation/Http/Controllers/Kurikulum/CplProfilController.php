<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\BulkUpsertObeProfilLulusanCplAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\BulkUpsertObeProfilLulusanCplRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeProfilLulusanCplAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeProfilLulusanCplRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteObeProfilLulusanCplAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeProfilLulusanCplAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeProfilLulusanCplRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeProfilLulusanCplDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeProfilLulusanCplListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeProfilLulusanCplRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeProfilLulusanCpl;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeProfilLulusanCplResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class CplProfilController extends ApiController
{
    public function index(
        IndexObeProfilLulusanCplRequest $request,
        GetObeProfilLulusanCplListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ObeProfilLulusanCpl::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (ObeProfilLulusanCpl $model): array => ObeProfilLulusanCplResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $obeProfilLulusanCplId,
        GetObeProfilLulusanCplDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($obeProfilLulusanCplId);

        if (! $model instanceof ObeProfilLulusanCpl) {
            return $this->error('ObeProfilLulusanCpl not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ObeProfilLulusanCplResource::make($model)->resolve(request()));
    }

    public function store(
        StoreObeProfilLulusanCplRequest $request,
        CreateObeProfilLulusanCplAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeProfilLulusanCpl::class);

        return $this->created(
            ObeProfilLulusanCplResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $obeProfilLulusanCplId,
        UpdateObeProfilLulusanCplRequest $request,
        GetObeProfilLulusanCplDetailQuery $query,
        UpdateObeProfilLulusanCplAction $action,
    ): JsonResponse {
        $model = $query->execute($obeProfilLulusanCplId);

        if (! $model instanceof ObeProfilLulusanCpl) {
            return $this->error('ObeProfilLulusanCpl not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ObeProfilLulusanCplResource::make(
                $action->execute(
                    id: (string) $obeProfilLulusanCplId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'ObeProfilLulusanCpl updated successfully.'
        );
    }

    public function destroy(
        string $obeProfilLulusanCplId,
        GetObeProfilLulusanCplDetailQuery $query,
        DeleteObeProfilLulusanCplAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($obeProfilLulusanCplId);

        if (! $model instanceof ObeProfilLulusanCpl) {
            return $this->error('ObeProfilLulusanCpl not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ObeProfilLulusanCplResource::make(
                $action->execute((string) $obeProfilLulusanCplId, $request->header('X-Request-Id'))
            )->resolve($request),
            'ObeProfilLulusanCpl deleted successfully.'
        );
    }

public function bulkUpsert(
        BulkUpsertObeProfilLulusanCplRequest $request,
        BulkUpsertObeProfilLulusanCplAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeProfilLulusanCpl::class);

        $records = $action->execute(
            $request->toData(),
            $request->header('X-Request-Id')
        );

        return $this->success(
            $records->map(fn (ObeProfilLulusanCpl $model): array => ObeProfilLulusanCplResource::make($model)->resolve($request))->values()->all(),
            'ObeProfilLulusanCpl bulk upsert completed successfully.'
        );
    }
}