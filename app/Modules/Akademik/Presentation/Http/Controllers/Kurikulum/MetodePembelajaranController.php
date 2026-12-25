<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeMetodePembelajaranAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeMetodePembelajaranRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteObeMetodePembelajaranAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeMetodePembelajaranAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeMetodePembelajaranRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeMetodePembelajaranDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeMetodePembelajaranListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeMetodePembelajaranRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeMetodePembelajaran;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeMetodePembelajaranResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MetodePembelajaranController extends ApiController
{
    public function index(
        IndexObeMetodePembelajaranRequest $request,
        GetObeMetodePembelajaranListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ObeMetodePembelajaran::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (ObeMetodePembelajaran $model): array => ObeMetodePembelajaranResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $obeMetodePembelajaranId,
        GetObeMetodePembelajaranDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($obeMetodePembelajaranId);

        if (! $model instanceof ObeMetodePembelajaran) {
            return $this->error('ObeMetodePembelajaran not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ObeMetodePembelajaranResource::make($model)->resolve(request()));
    }

    public function store(
        StoreObeMetodePembelajaranRequest $request,
        CreateObeMetodePembelajaranAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeMetodePembelajaran::class);

        return $this->created(
            ObeMetodePembelajaranResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $obeMetodePembelajaranId,
        UpdateObeMetodePembelajaranRequest $request,
        GetObeMetodePembelajaranDetailQuery $query,
        UpdateObeMetodePembelajaranAction $action,
    ): JsonResponse {
        $model = $query->execute($obeMetodePembelajaranId);

        if (! $model instanceof ObeMetodePembelajaran) {
            return $this->error('ObeMetodePembelajaran not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ObeMetodePembelajaranResource::make(
                $action->execute(
                    id: (string) $obeMetodePembelajaranId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'ObeMetodePembelajaran updated successfully.'
        );
    }

    public function destroy(
        string $obeMetodePembelajaranId,
        GetObeMetodePembelajaranDetailQuery $query,
        DeleteObeMetodePembelajaranAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($obeMetodePembelajaranId);

        if (! $model instanceof ObeMetodePembelajaran) {
            return $this->error('ObeMetodePembelajaran not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ObeMetodePembelajaranResource::make(
                $action->execute((string) $obeMetodePembelajaranId, $request->header('X-Request-Id'))
            )->resolve($request),
            'ObeMetodePembelajaran deleted successfully.'
        );
    }
}