<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Aktivitas;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Aktivitas\CreateMahasiswaAktivitasLogbookAction;
use App\Modules\Akademik\Application\Actions\Aktivitas\DeleteMahasiswaAktivitasLogbookAction;
use App\Modules\Akademik\Application\Actions\Aktivitas\UpdateMahasiswaAktivitasLogbookAction;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMahasiswaAktivitasLogbookDetailQuery;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMahasiswaAktivitasLogbookListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbook;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\IndexMahasiswaAktivitasLogbookRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\StoreMahasiswaAktivitasLogbookRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Aktivitas\UpdateMahasiswaAktivitasLogbookRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Aktivitas\MahasiswaAktivitasLogbookResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class LogbookController extends ApiController
{
    public function index(
        IndexMahasiswaAktivitasLogbookRequest $request,
        GetMahasiswaAktivitasLogbookListQuery $query
    ): JsonResponse {
        Gate::authorize('viewAny', MahasiswaAktivitasLogbook::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MahasiswaAktivitasLogbook $model): array => MahasiswaAktivitasLogbookResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mahasiswaAktivitasLogbookId,
        GetMahasiswaAktivitasLogbookDetailQuery $query
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitasLogbookId);

        if (! $model instanceof MahasiswaAktivitasLogbook) {
            return $this->error('MahasiswaAktivitasLogbook not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MahasiswaAktivitasLogbookResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMahasiswaAktivitasLogbookRequest $request,
        CreateMahasiswaAktivitasLogbookAction $action
    ): JsonResponse {
        Gate::authorize('create', MahasiswaAktivitasLogbook::class);

        return $this->created(
            MahasiswaAktivitasLogbookResource::make(
                $action->execute(
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request)
        );
    }

    public function update(
        string $mahasiswaAktivitasLogbookId,
        UpdateMahasiswaAktivitasLogbookRequest $request,
        GetMahasiswaAktivitasLogbookDetailQuery $query,
        UpdateMahasiswaAktivitasLogbookAction $action,
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitasLogbookId);

        if (! $model instanceof MahasiswaAktivitasLogbook) {
            return $this->error('MahasiswaAktivitasLogbook not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MahasiswaAktivitasLogbookResource::make(
                $action->execute(
                    id: (string) $mahasiswaAktivitasLogbookId,
                    data: $request->toData(),
                    actorId: $request->header('X-Request-Id'),

                )
            )->resolve($request),
            'MahasiswaAktivitasLogbook updated successfully.'
        );
    }

    public function destroy(
        string $mahasiswaAktivitasLogbookId,
        GetMahasiswaAktivitasLogbookDetailQuery $query,
        DeleteMahasiswaAktivitasLogbookAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mahasiswaAktivitasLogbookId);

        if (! $model instanceof MahasiswaAktivitasLogbook) {
            return $this->error('MahasiswaAktivitasLogbook not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MahasiswaAktivitasLogbookResource::make(
                $action->execute((string) $mahasiswaAktivitasLogbookId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MahasiswaAktivitasLogbook deleted successfully.'
        );
    }
}
