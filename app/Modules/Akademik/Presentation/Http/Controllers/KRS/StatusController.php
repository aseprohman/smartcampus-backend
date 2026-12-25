<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\KRS;

use App\Core\Application\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use App\Modules\Akademik\Presentation\Http\Resources\KRS\VwKontrakStudiResource;
use App\Modules\Akademik\Presentation\Http\Requests\KRS\StatusRegistrasiRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwKontrakStudi;
use App\Modules\Akademik\Application\Queries\KRS\GetVwKontrakStudiReadModelQuery;
use App\Modules\Akademik\Application\Actions\KRS\BulkRegisterKrsAction;
use App\Modules\Akademik\Application\Actions\KRS\ChangeKrsStatusAction;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswa;
use App\Modules\Akademik\Presentation\Http\Requests\KRS\BulkRegisterKrsRequest;
use App\Modules\Akademik\Presentation\Http\Requests\KRS\ChangeKrsStatusRequest;
use App\Modules\Akademik\Presentation\Http\Resources\KRS\KrsMahasiswaMatkulResource;
use App\Modules\Akademik\Presentation\Http\Resources\KRS\KrsMahasiswaResource;

final class StatusController extends ApiController
{
    // <readmodel-block table=vw_kontrak_studi action=statusRegistrasi>
    public function statusRegistrasi(
        StatusRegistrasiRequest $request,
        GetVwKontrakStudiReadModelQuery $query
    ): JsonResponse
    {
        Gate::authorize('statusRegistrasi', VwKontrakStudi::class);

        $paginator = $query->execute($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwKontrakStudi $model): array => VwKontrakStudiResource::make($model)->resolve($request),
                $paginator->items()
            ),
            'Status Registrasi read model retrieved successfully.'
        );
    }
    // </readmodel-block>
    public function registerBulk(BulkRegisterKrsRequest $request, BulkRegisterKrsAction $action): JsonResponse
    {
        Gate::authorize('create', KrsMahasiswa::class);
        $items = $action->execute($request->toData(), $request->user() ? (string) $request->user()->getAuthIdentifier() : null);
        return $this->created($items->map(fn ($item) => KrsMahasiswaMatkulResource::make($item)->resolve($request))->all(), 'Kontrak studi bulk berhasil disimpan.');
    }

    public function approve(string $krsMahasiswaId, ChangeKrsStatusRequest $request, ChangeKrsStatusAction $action): JsonResponse
    {
        return $this->changeStatus($krsMahasiswaId, 'approve', $request, $action);
    }

    public function reject(string $krsMahasiswaId, ChangeKrsStatusRequest $request, ChangeKrsStatusAction $action): JsonResponse
    {
        return $this->changeStatus($krsMahasiswaId, 'reject', $request, $action);
    }

    private function changeStatus(string $id, string $status, ChangeKrsStatusRequest $request, ChangeKrsStatusAction $action): JsonResponse
    {
        $model = KrsMahasiswa::query()->findOrFail($id);
        Gate::authorize('update', $model);
        return $this->success(KrsMahasiswaResource::make($action->execute($model, $status, $request->toData(), $request->user() ? (string) $request->user()->getAuthIdentifier() : null))->resolve($request));
    }
}
