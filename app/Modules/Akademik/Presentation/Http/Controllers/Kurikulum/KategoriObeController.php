<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kurikulum\BulkUpsertObeKategoriAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\BulkUpsertObeKategoriRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\CreateObeKategoriAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeKategoriRequest;
use App\Modules\Akademik\Application\Actions\Kurikulum\DeleteObeKategoriAction;
use App\Modules\Akademik\Application\Actions\Kurikulum\UpdateObeKategoriAction;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeKategoriRequest;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeKategoriDetailQuery;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetObeKategoriListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeKategoriRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeKategori;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeKategoriResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class KategoriObeController extends ApiController
{
    public function index(
        IndexObeKategoriRequest $request,
        GetObeKategoriListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', ObeKategori::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (ObeKategori $model): array => ObeKategoriResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $obeKategoriId,
        GetObeKategoriDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($obeKategoriId);

        if (! $model instanceof ObeKategori) {
            return $this->error('ObeKategori not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(ObeKategoriResource::make($model)->resolve(request()));
    }

    public function store(
        StoreObeKategoriRequest $request,
        CreateObeKategoriAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeKategori::class);

        return $this->created(
            ObeKategoriResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $obeKategoriId,
        UpdateObeKategoriRequest $request,
        GetObeKategoriDetailQuery $query,
        UpdateObeKategoriAction $action,
    ): JsonResponse {
        $model = $query->execute($obeKategoriId);

        if (! $model instanceof ObeKategori) {
            return $this->error('ObeKategori not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            ObeKategoriResource::make(
                $action->execute(
                    id: (string) $obeKategoriId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'ObeKategori updated successfully.'
        );
    }

    public function destroy(
        string $obeKategoriId,
        GetObeKategoriDetailQuery $query,
        DeleteObeKategoriAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($obeKategoriId);

        if (! $model instanceof ObeKategori) {
            return $this->error('ObeKategori not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            ObeKategoriResource::make(
                $action->execute((string) $obeKategoriId, $request->header('X-Request-Id'))
            )->resolve($request),
            'ObeKategori deleted successfully.'
        );
    }

public function bulkUpsert(
        BulkUpsertObeKategoriRequest $request,
        BulkUpsertObeKategoriAction $action
    ): JsonResponse
    {
        Gate::authorize('create', ObeKategori::class);

        $records = $action->execute(
            $request->toData(),
            $request->header('X-Request-Id')
        );

        return $this->success(
            $records->map(fn (ObeKategori $model): array => ObeKategoriResource::make($model)->resolve($request))->values()->all(),
            'ObeKategori bulk upsert completed successfully.'
        );
    }
}