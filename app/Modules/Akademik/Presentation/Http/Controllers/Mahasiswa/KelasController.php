<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Mahasiswa;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Mahasiswa\CreateMahasiswaKelasAction;
use App\Modules\Akademik\Presentation\Http\Requests\Mahasiswa\StoreMahasiswaKelaRequest;
use App\Modules\Akademik\Application\Actions\Mahasiswa\DeleteMahasiswaKelasAction;
use App\Modules\Akademik\Application\Actions\Mahasiswa\UpdateMahasiswaKelasAction;
use App\Modules\Akademik\Presentation\Http\Requests\Mahasiswa\UpdateMahasiswaKelaRequest;
use App\Modules\Akademik\Application\Queries\Mahasiswa\GetMahasiswaKelasDetailQuery;
use App\Modules\Akademik\Application\Queries\Mahasiswa\GetMahasiswaKelasListQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Mahasiswa\IndexMahasiswaKelaRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Mahasiswa\MahasiswaKelas;
use App\Modules\Akademik\Presentation\Http\Resources\Mahasiswa\MahasiswaKelaResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class KelasController extends ApiController
{
    public const DESCRIPTION = 'Endpoint Akademik untuk Mahasiswa Kelas.';

    public function index(
        IndexMahasiswaKelaRequest $request,
        GetMahasiswaKelasListQuery $query
    ): JsonResponse
    {
        Gate::authorize('viewAny', MahasiswaKelas::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MahasiswaKelas $model): array => MahasiswaKelaResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $mahasiswaKelaId,
        GetMahasiswaKelasDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($mahasiswaKelaId);

        if (! $model instanceof MahasiswaKelas) {
            return $this->error('MahasiswaKela not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(MahasiswaKelaResource::make($model)->resolve(request()));
    }

    public function store(
        StoreMahasiswaKelaRequest $request,
        CreateMahasiswaKelasAction $action
    ): JsonResponse
    {
        Gate::authorize('create', MahasiswaKelas::class);

        return $this->created(
            MahasiswaKelaResource::make(
                $action->execute($request->toData(), $request->header('X-Request-Id'))
            )->resolve($request)
        );
    }

    public function update(
        string $mahasiswaKelaId,
        UpdateMahasiswaKelaRequest $request,
        GetMahasiswaKelasDetailQuery $query,
        UpdateMahasiswaKelasAction $action,
    ): JsonResponse {
        $model = $query->execute($mahasiswaKelaId);

        if (! $model instanceof MahasiswaKelas) {
            return $this->error('MahasiswaKela not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            MahasiswaKelaResource::make(
                $action->execute(
                    (string) $mahasiswaKelaId,
                    $request->toData(),
                    $request->header('X-Request-Id')
                )
            )->resolve($request),
            'MahasiswaKela updated successfully.'
        );
    }

    public function destroy(
        string $mahasiswaKelaId,
        GetMahasiswaKelasDetailQuery $query,
        DeleteMahasiswaKelasAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($mahasiswaKelaId);

        if (! $model instanceof MahasiswaKelas) {
            return $this->error('MahasiswaKela not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            MahasiswaKelaResource::make(
                $action->execute((string) $mahasiswaKelaId, $request->header('X-Request-Id'))
            )->resolve($request),
            'MahasiswaKela deleted successfully.'
        );
    }
}