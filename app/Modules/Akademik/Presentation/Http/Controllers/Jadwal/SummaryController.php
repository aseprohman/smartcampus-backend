<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Jadwal;

use App\Core\Application\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use App\Modules\Akademik\Presentation\Http\Resources\Jadwal\VwSummaryJadwalSemesterResource;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\SummarySemesterRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\VwSummaryJadwalSemester;
use App\Modules\Akademik\Application\Queries\Jadwal\GetVwSummaryJadwalSemesterReadModelQuery;

final class SummaryController extends ApiController
{
    // <readmodel-block table=vw_summary_jadwal_semester action=summarySemester>
    public function summarySemester(
        SummarySemesterRequest $request,
        GetVwSummaryJadwalSemesterReadModelQuery $query
    ): JsonResponse
    {
        Gate::authorize('summarySemester', VwSummaryJadwalSemester::class);

        $paginator = $query->execute($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwSummaryJadwalSemester $model): array => VwSummaryJadwalSemesterResource::make($model)->resolve($request),
                $paginator->items()
            ),
            'Summary Semester read model retrieved successfully.'
        );
    }
    // </readmodel-block>
}