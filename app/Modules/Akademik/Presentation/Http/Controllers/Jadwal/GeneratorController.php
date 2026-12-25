<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Jadwal;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Jadwal\GenerateJadwalAction;
use App\Modules\Akademik\Application\Actions\Jadwal\GetGenerateJadwalResultAction;
use App\Modules\Akademik\Application\Actions\Jadwal\PrepareJadwalConfigAction;
use App\Modules\Akademik\Application\Actions\Jadwal\PrepareProgramKuliahAction;
use App\Modules\Akademik\Application\Actions\Jadwal\PreviewJadwalAction;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\GenerateJadwalRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\PrepareProgramKuliahRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GeneratorController extends ApiController
{
    public function prepareConfig(
        Request $request,
        PrepareJadwalConfigAction $action,
    ): JsonResponse {
        return $this->success(
            $action->execute($request->header('X-Request-Id')),
            'Schedule configuration prepared successfully.'
        );
    }

    public function prepareProgramKuliah(
        PrepareProgramKuliahRequest $request,
        PrepareProgramKuliahAction $action,
    ): JsonResponse {
        return $this->success(
            $action->execute(
                $request->validatedPayload(),
                $request->header('X-Request-Id'),
            ),
            'Study program prepared successfully.'
        );
    }

    public function generateJadwal(
        GenerateJadwalRequest $request,
        GenerateJadwalAction $action,
    ): JsonResponse {
        $data = $action->execute(
            $request->validatedPayload(),
            (string) $request->user()->getAuthIdentifier(),
            $request->header('X-Request-Id'),
        );
        $data['status_url'] = route(
            'akademik.jadwal.generator.generate-status',
            ['jobId' => $data['job_id']],
            false,
        );

        return $this->success(
            $data,
            'Schedule generation queued successfully.',
            202,
        );
    }

    public function generateJadwalStatus(
        Request $request,
        string $jobId,
        GetGenerateJadwalResultAction $action,
    ): JsonResponse {
        return $this->success(
            $action->execute(
                $jobId,
                (string) $request->user()->getAuthIdentifier(),
            ),
            'Schedule generation status retrieved successfully.',
        );
    }

    public function previewJadwal(
        GenerateJadwalRequest $request,
        PreviewJadwalAction $action,
    ): JsonResponse {
        return $this->success(
            $action->execute(
                $request->validatedPayload(),
                $request->header('X-Request-Id'),
            ),
            'Schedule preview generated successfully.'
        );
    }
}
