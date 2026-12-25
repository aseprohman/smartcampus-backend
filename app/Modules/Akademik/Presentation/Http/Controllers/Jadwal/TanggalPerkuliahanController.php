<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Jadwal;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Jadwal\GenerateTanggalPerkuliahanAction;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkul;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\GenerateTanggalPerkuliahanRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class TanggalPerkuliahanController extends ApiController
{
    public function store(
        GenerateTanggalPerkuliahanRequest $request,
        GenerateTanggalPerkuliahanAction $action,
    ): JsonResponse {
        Gate::authorize('create', JadwalKelasMatkul::class);

        return $this->success(
            $action->execute($request->toData(), (string) $request->user()->getAuthIdentifier()),
            'Tanggal perkuliahan berhasil dibuat.',
        );
    }
}
