<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Perwalian;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Queries\Perwalian\GetVwDosenWaliInformasiReadModelQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Perwalian\VwDosenWaliInformasi;
use App\Modules\Akademik\Presentation\Http\Requests\Perwalian\DosenRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Perwalian\VwDosenWaliInformasiResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class DosenController extends ApiController
{
    // <readmodel-block table=vw_dosen_wali_informasi action=dosen>
    public function dosen(
        DosenRequest $request,
        GetVwDosenWaliInformasiReadModelQuery $query
    ): JsonResponse {
        Gate::authorize('dosen', VwDosenWaliInformasi::class);

        $paginator = $query->execute($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwDosenWaliInformasi $model): array => VwDosenWaliInformasiResource::make($model)->resolve($request),
                $paginator->items()
            ),
            'Dosen read model retrieved successfully.'
        );
    }
    // </readmodel-block>
}
