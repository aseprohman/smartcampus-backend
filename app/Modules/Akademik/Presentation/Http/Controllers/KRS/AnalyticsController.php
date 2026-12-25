<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\KRS;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Queries\KRS\GetKrsAnalyticsReadModelQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwMonitoringKrsMahasiswaAktif;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwResumeKrsSemester;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwResumeStudiAngkatan;
use App\Modules\Akademik\Presentation\Http\Requests\KRS\KrsAnalyticsRequest;
use App\Modules\Akademik\Presentation\Http\Resources\KRS\MonitoringKrsResource;
use App\Modules\Akademik\Presentation\Http\Resources\KRS\ResumeKrsSemesterResource;
use App\Modules\Akademik\Presentation\Http\Resources\KRS\ResumeStudiAngkatanResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class AnalyticsController extends ApiController
{
    public function monitoring(KrsAnalyticsRequest $request, GetKrsAnalyticsReadModelQuery $query): JsonResponse
    {
        Gate::authorize('viewAny', VwMonitoringKrsMahasiswaAktif::class);
        $paginator = $query->monitoring($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwMonitoringKrsMahasiswaAktif $model): array => MonitoringKrsResource::make($model)->resolve($request),
                $paginator->items(),
            ),
            'Monitoring KRS retrieved successfully.',
        );
    }

    public function kontrakMahasiswa(KrsAnalyticsRequest $request, GetKrsAnalyticsReadModelQuery $query): JsonResponse
    {
        Gate::authorize('viewAny', VwResumeKrsSemester::class);
        $paginator = $query->kontrakMahasiswa($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwResumeKrsSemester $model): array => ResumeKrsSemesterResource::make($model)->resolve($request),
                $paginator->items(),
            ),
            'Kontrak mahasiswa retrieved successfully.',
        );
    }

    public function resume(KrsAnalyticsRequest $request, GetKrsAnalyticsReadModelQuery $query): JsonResponse
    {
        Gate::authorize('viewAny', VwResumeStudiAngkatan::class);
        $paginator = $query->resume($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwResumeStudiAngkatan $model): array => ResumeStudiAngkatanResource::make($model)->resolve($request),
                $paginator->items(),
            ),
            'Resume KRS retrieved successfully.',
        );
    }
}
