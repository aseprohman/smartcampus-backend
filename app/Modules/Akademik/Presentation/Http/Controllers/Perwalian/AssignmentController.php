<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Perwalian;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Perwalian\BulkUpsertDosenPerwalianAction;
use App\Modules\Akademik\Application\Actions\Perwalian\DeleteDosenPerwalianAction;
use App\Modules\Akademik\Application\Actions\Perwalian\UpdateDosenPerwalianAction;
use App\Modules\Akademik\Application\Queries\Perwalian\GetDosenPerwalianDetailQuery;
use App\Modules\Akademik\Application\Queries\Perwalian\GetDosenPerwalianListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Perwalian\DosenPerwalian;
use App\Modules\Akademik\Presentation\Http\Requests\Perwalian\BulkUpsertDosenPerwalianRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Perwalian\IndexDosenPerwalianRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Perwalian\UpdateDosenPerwalianRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Perwalian\DosenPerwalianResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class AssignmentController extends ApiController
{
    public function index(
        IndexDosenPerwalianRequest $request,
        GetDosenPerwalianListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', DosenPerwalian::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (DosenPerwalian $model): array => DosenPerwalianResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $dosenPerwalianId,
        GetDosenPerwalianDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($dosenPerwalianId);

        if (! $model instanceof DosenPerwalian) {
            return $this->error('DosenPerwalian not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(DosenPerwalianResource::make($model)->resolve(request()));
    }

    public function assign(
        BulkUpsertDosenPerwalianRequest $request,
        BulkUpsertDosenPerwalianAction $action,
    ): JsonResponse
    {
        Gate::authorize('create', DosenPerwalian::class);

        $records = $action->execute(
            $request->toData(),
            $request->user() !== null ? (string) $request->user()->getAuthIdentifier() : null,
        );

        return $this->success([
            'assigned_count' => $records->count(),
            'items' => $records
                ->map(fn (DosenPerwalian $model): array => DosenPerwalianResource::make($model)->resolve($request))
                ->values()
                ->all(),
        ], 'Dosen wali berhasil ditetapkan.');
    }

    public function update(
        string $dosenPerwalianId,
        UpdateDosenPerwalianRequest $request,
        GetDosenPerwalianDetailQuery $query,
        UpdateDosenPerwalianAction $action,
    ): JsonResponse
    {
        $model = $query->execute($dosenPerwalianId);

        if (! $model instanceof DosenPerwalian) {
            return $this->error('DosenPerwalian not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            DosenPerwalianResource::make(
                $action->execute(
                    id: (string) $dosenPerwalianId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'DosenPerwalian updated successfully.'
        );
    }

    public function destroy(
        string $dosenPerwalianId,
        GetDosenPerwalianDetailQuery $query,
        DeleteDosenPerwalianAction $action,
        Request $request,
    ): JsonResponse
    {
        $model = $query->execute($dosenPerwalianId);

        if (! $model instanceof DosenPerwalian) {
            return $this->error('DosenPerwalian not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            DosenPerwalianResource::make(
                $action->execute((string) $dosenPerwalianId, $request->header('X-Request-Id'))
            )->resolve($request),
            'DosenPerwalian deleted successfully.'
        );
    }
}
