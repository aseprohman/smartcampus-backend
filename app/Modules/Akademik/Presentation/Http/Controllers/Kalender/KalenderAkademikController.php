<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kalender;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Kalender\CreateKalenderAkademikAction;
use App\Modules\Akademik\Application\Actions\Kalender\DeleteKalenderAkademikAction;
use App\Modules\Akademik\Application\Actions\Kalender\UpdateKalenderAkademikAction;
use App\Modules\Akademik\Application\Queries\Kalender\GetKalenderAkademikDetailQuery;
use App\Modules\Akademik\Application\Queries\Kalender\GetKalenderAkademikListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Kalender\KalenderAkademik;
use App\Modules\Akademik\Presentation\Http\Requests\Kalender\IndexKalenderAkademikRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Kalender\StoreKalenderAkademikRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Kalender\UpdateKalenderAkademikRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Kalender\KalenderAkademikResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class KalenderAkademikController extends ApiController
{
    public function index(IndexKalenderAkademikRequest $request, GetKalenderAkademikListQuery $query): JsonResponse
    {
        Gate::authorize('viewAny', KalenderAkademik::class);
        $paginator = $query->execute($request->toData());

        return $this->paginated(
            $paginator,
            array_map(
                fn (KalenderAkademik $model): array => KalenderAkademikResource::make($model)->resolve($request),
                $paginator->items(),
            ),
        );
    }

    public function show(string $kalenderAkademikId, Request $request, GetKalenderAkademikDetailQuery $query): JsonResponse
    {
        $model = $query->execute($kalenderAkademikId);

        if (! $model instanceof KalenderAkademik) {
            return $this->error('Kalender akademik not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(KalenderAkademikResource::make($model)->resolve($request));
    }

    public function store(StoreKalenderAkademikRequest $request, CreateKalenderAkademikAction $action): JsonResponse
    {
        Gate::authorize('create', KalenderAkademik::class);

        return $this->created(KalenderAkademikResource::make($action->execute(
            $request->toData(),
            $request->header('X-Request-Id'),
            $request->idFileDokumenFile(),
        ))->resolve($request));
    }

    public function update(string $kalenderAkademikId, UpdateKalenderAkademikRequest $request, GetKalenderAkademikDetailQuery $query, UpdateKalenderAkademikAction $action): JsonResponse
    {
        $model = $query->execute($kalenderAkademikId);

        if (! $model instanceof KalenderAkademik) {
            return $this->error('Kalender akademik not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(KalenderAkademikResource::make($action->execute(
            $kalenderAkademikId,
            $request->toData(),
            $request->header('X-Request-Id'),
            $request->idFileDokumenFile(),
        ))->resolve($request));
    }

    public function destroy(string $kalenderAkademikId, Request $request, GetKalenderAkademikDetailQuery $query, DeleteKalenderAkademikAction $action): JsonResponse
    {
        $model = $query->execute($kalenderAkademikId);

        if (! $model instanceof KalenderAkademik) {
            return $this->error('Kalender akademik not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(KalenderAkademikResource::make($action->execute($kalenderAkademikId, $request->header('X-Request-Id')))->resolve($request), 'Kalender akademik deleted successfully.');
    }
}
