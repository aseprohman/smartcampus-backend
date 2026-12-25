<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\VwMatrixCplProfilResource;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\SummaryMatrixCplRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwMatrixCplProfil;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetVwMatrixCplProfilReadModelQuery;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\VwSummaryProfilMatkulResource;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\SummaryProfilMatkulRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwSummaryProfilMatkul;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetVwSummaryProfilMatkulReadModelQuery;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\VwSummaryProfilLulusanResource;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\SummaryProfilLulusanRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwSummaryProfilLulusan;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetVwSummaryProfilLulusanReadModelQuery;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\VwProgramKuliahResumeResource;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\SummaryProgramKuliahRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwProgramKuliahResume;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetVwProgramKuliahResumeReadModelQuery;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\VwKurikulumSummarySemesterResource;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\SummaryKurikulumSemesterRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwKurikulumSummarySemester;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetVwKurikulumSummarySemesterReadModelQuery;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\VwKurikulumObeResource;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\SummaryObeRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwKurikulumObe;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetVwKurikulumObeReadModelQuery;

final class SummaryController extends ApiController
{
    // <readmodel-block table=vw_kurikulum_obe action=summaryObe>
    public function summaryObe(
        SummaryObeRequest $request,
        GetVwKurikulumObeReadModelQuery $query
    ): JsonResponse {
        Gate::authorize('summaryObe', VwKurikulumObe::class);

        $paginator = $query->execute($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn(VwKurikulumObe $model): array => VwKurikulumObeResource::make($model)->resolve($request),
                $paginator->items()
            ),
            'Summary Obe read model retrieved successfully.'
        );
    }
    // </readmodel-block>    

    // <readmodel-block table=vw_kurikulum_summary_semester action=summaryKurikulumSemester>
    public function summaryKurikulumSemester(
        SummaryKurikulumSemesterRequest $request,
        GetVwKurikulumSummarySemesterReadModelQuery $query
    ): JsonResponse
    {
        Gate::authorize('summaryKurikulumSemester', VwKurikulumSummarySemester::class);

        $paginator = $query->execute($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwKurikulumSummarySemester $model): array => VwKurikulumSummarySemesterResource::make($model)->resolve($request),
                $paginator->items()
            ),
            'Summary Kurikulum Semester read model retrieved successfully.'
        );
    }
    // </readmodel-block>

    // <readmodel-block table=vw_program_kuliah_resume action=summaryProgramKuliah>
    public function summaryProgramKuliah(
        SummaryProgramKuliahRequest $request,
        GetVwProgramKuliahResumeReadModelQuery $query
    ): JsonResponse
    {
        Gate::authorize('summaryProgramKuliah', VwProgramKuliahResume::class);

        $paginator = $query->execute($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwProgramKuliahResume $model): array => VwProgramKuliahResumeResource::make($model)->resolve($request),
                $paginator->items()
            ),
            'Summary Program Kuliah read model retrieved successfully.'
        );
    }
    // </readmodel-block>

    // <readmodel-block table=vw_summary_profil_lulusan action=summaryProfilLulusan>
    public function summaryProfilLulusan(
        SummaryProfilLulusanRequest $request,
        GetVwSummaryProfilLulusanReadModelQuery $query
    ): JsonResponse
    {
        Gate::authorize('summaryProfilLulusan', VwSummaryProfilLulusan::class);

        $paginator = $query->execute($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwSummaryProfilLulusan $model): array => VwSummaryProfilLulusanResource::make($model)->resolve($request),
                $paginator->items()
            ),
            'Summary Profil Lulusan read model retrieved successfully.'
        );
    }
    // </readmodel-block>

    // <readmodel-block table=vw_summary_profil_matkul action=summaryProfilMatkul>
    public function summaryProfilMatkul(
        SummaryProfilMatkulRequest $request,
        GetVwSummaryProfilMatkulReadModelQuery $query
    ): JsonResponse
    {
        Gate::authorize('summaryProfilMatkul', VwSummaryProfilMatkul::class);

        $paginator = $query->execute($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwSummaryProfilMatkul $model): array => VwSummaryProfilMatkulResource::make($model)->resolve($request),
                $paginator->items()
            ),
            'Summary Profil Matkul read model retrieved successfully.'
        );
    }
    // </readmodel-block>

    // <readmodel-block table=vw_matrix_cpl_profil action=summaryMatrixCpl>
    public function summaryMatrixCpl(
        SummaryMatrixCplRequest $request,
        GetVwMatrixCplProfilReadModelQuery $query
    ): JsonResponse
    {
        Gate::authorize('summaryMatrixCpl', VwMatrixCplProfil::class);

        $paginator = $query->execute($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwMatrixCplProfil $model): array => VwMatrixCplProfilResource::make($model)->resolve($request),
                $paginator->items()
            ),
            'Summary Matrix Cpl read model retrieved successfully.'
        );
    }
    // </readmodel-block>
}
