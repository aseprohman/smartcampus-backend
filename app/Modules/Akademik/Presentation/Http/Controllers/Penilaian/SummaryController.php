<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Penilaian;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Actions\Penilaian\BulkSaveKelasNilaiAction;
use App\Modules\Akademik\Application\Actions\Penilaian\BulkSaveKelasNilaiCpmkCplAction;
use App\Modules\Akademik\Application\Queries\Penilaian\GetKelasNilaiWorkspaceQuery;
use App\Modules\Akademik\Presentation\Http\Resources\Penilaian\VwSummaryKelasPenilaianResource;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\BulkSaveKelasNilaiCpmkCplRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\BulkSaveKelasNilaiRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\SummaryKelasRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\VwSummaryKelasPenilaian;
use App\Modules\Akademik\Application\Queries\Penilaian\GetVwSummaryKelasPenilaianReadModelQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaNilaiMatkul;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use App\Modules\Akademik\Presentation\Http\Resources\Penilaian\VwResumeIpSemesterResource;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\ResumeIpSemesterRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\VwResumeIpSemester;
use App\Modules\Akademik\Application\Queries\Penilaian\GetVwResumeIpSemesterReadModelQuery;
use App\Modules\Akademik\Presentation\Http\Resources\Penilaian\VwResumeIpkProdiAngkatanResource;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\SummaryIpkProdiAngkatanRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\VwResumeIpkProdiAngkatan;
use App\Modules\Akademik\Application\Queries\Penilaian\GetVwResumeIpkProdiAngkatanReadModelQuery;
use App\Modules\Akademik\Presentation\Http\Resources\Penilaian\VwResumeIpkProdiResource;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\SummaryIpkProdiRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\VwResumeIpkProdi;
use App\Modules\Akademik\Application\Queries\Penilaian\GetVwResumeIpkProdiReadModelQuery;
use App\Modules\Akademik\Presentation\Http\Resources\Penilaian\VwIpkHistorisMahasiswaResource;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\SummaryIpkHistorisRequest;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\VwIpkHistorisMahasiswa;
use App\Modules\Akademik\Application\Queries\Penilaian\GetVwIpkHistorisMahasiswaReadModelQuery;
use App\Modules\Akademik\Application\Queries\Penilaian\GetPenilaianDashboardOverviewQuery;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\PenilaianDashboardOverviewRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Penilaian\PenilaianDashboardOverviewResource;

final class SummaryController extends ApiController
{
    public function dashboard(
        PenilaianDashboardOverviewRequest $request,
        GetPenilaianDashboardOverviewQuery $query,
    ): JsonResponse {
        Gate::authorize('summaryKelas', VwSummaryKelasPenilaian::class);

        return $this->success(
            PenilaianDashboardOverviewResource::make(
                $query->execute($request->toFilters()),
            )->resolve($request),
            'Dashboard penilaian retrieved successfully.',
        );
    }

    public function dashboardSection(
        string $section,
        PenilaianDashboardOverviewRequest $request,
        GetPenilaianDashboardOverviewQuery $query,
    ): JsonResponse {
        Gate::authorize('summaryKelas', VwSummaryKelasPenilaian::class);

        return $this->success(
            $query->executeSection($section, $request->toFilters()),
            'Dashboard penilaian section retrieved successfully.',
        );
    }

    // <readmodel-block table=vw_summary_kelas_penilaian action=summaryKelas>
    public function summaryKelas(
        SummaryKelasRequest $request,
        GetVwSummaryKelasPenilaianReadModelQuery $query
    ): JsonResponse
    {
        Gate::authorize('summaryKelas', VwSummaryKelasPenilaian::class);

        $paginator = $query->execute($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwSummaryKelasPenilaian $model): array => VwSummaryKelasPenilaianResource::make($model)->resolve($request),
                $paginator->items()
            ),
            'Summary Kelas read model retrieved successfully.'
        );
    }

    public function kelasNilaiWorkspace(
        string $jadwalKelasMatkulId,
        GetKelasNilaiWorkspaceQuery $query,
    ): JsonResponse {
        Gate::authorize('summaryKelas', VwSummaryKelasPenilaian::class);

        $workspace = $query->execute((int) $jadwalKelasMatkulId);

        if ($workspace === null) {
            return $this->error('Kelas mata kuliah tidak ditemukan.', 404);
        }

        return $this->success($workspace, 'Workspace nilai kelas retrieved successfully.');
    }

    public function bulkSaveKelasNilai(
        string $jadwalKelasMatkulId,
        BulkSaveKelasNilaiRequest $request,
        BulkSaveKelasNilaiAction $action,
    ): JsonResponse {
        $records = $action->execute(
            (int) $jadwalKelasMatkulId,
            $request->items(),
            (string) $request->user()?->getAuthIdentifier(),
        );

        return $this->success(
            array_map(
                static fn (MahasiswaNilaiMatkul $record): array => [
                    'id' => $record->id,
                    'id_krs_mahasiswa_matkul' => $record->id_krs_mahasiswa_matkul,
                    'nilai' => $record->nilai,
                    'bobot' => $record->bobot,
                    'grade' => $record->grade,
                    'is_lulus' => $record->is_lulus,
                    'is_publish' => $record->is_publish,
                    'is_final' => $record->is_final,
                ],
                $records,
            ),
            'Nilai kelas berhasil disimpan.',
        );
    }

    public function bulkSaveKelasNilaiCpmkCpl(
        string $jadwalKelasMatkulId,
        BulkSaveKelasNilaiCpmkCplRequest $request,
        BulkSaveKelasNilaiCpmkCplAction $action,
    ): JsonResponse {
        $records = $action->execute(
            (int) $jadwalKelasMatkulId,
            $request->items(),
            (string) $request->user()?->getAuthIdentifier(),
        );

        return $this->success(
            array_map(
                static fn ($record): array => [
                    'id' => $record->id,
                    'id_mahasiswa' => $record->id_mahasiswa,
                    'id_obe_cpmk_cpl' => $record->id_obe_cpmk_cpl,
                    'nilai' => $record->nilai,
                    'is_final' => $record->is_final,
                ],
                $records,
            ),
            'Nilai CPMK-CPL berhasil disimpan.',
        );
    }
    // </readmodel-block>

    // <readmodel-block table=vw_ipk_historis_mahasiswa action=summaryIpkHistoris>
    public function summaryIpkHistoris(
        SummaryIpkHistorisRequest $request,
        GetVwIpkHistorisMahasiswaReadModelQuery $query
    ): JsonResponse
    {
        Gate::authorize('summaryIpkHistoris', VwIpkHistorisMahasiswa::class);

        $paginator = $query->execute($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwIpkHistorisMahasiswa $model): array => VwIpkHistorisMahasiswaResource::make($model)->resolve($request),
                $paginator->items()
            ),
            'Summary Ipk Historis read model retrieved successfully.'
        );
    }
    // </readmodel-block>

    // <readmodel-block table=vw_resume_ipk_prodi action=summaryIpkProdi>
    public function summaryIpkProdi(
        SummaryIpkProdiRequest $request,
        GetVwResumeIpkProdiReadModelQuery $query
    ): JsonResponse
    {
        Gate::authorize('summaryIpkProdi', VwResumeIpkProdi::class);

        $paginator = $query->execute($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwResumeIpkProdi $model): array => VwResumeIpkProdiResource::make($model)->resolve($request),
                $paginator->items()
            ),
            'Summary Ipk Prodi read model retrieved successfully.'
        );
    }
    // </readmodel-block>
    // <readmodel-block table=vw_resume_ipk_prodi_angkatan action=summaryIpkProdiAngkatan>
    public function summaryIpkProdiAngkatan(
        SummaryIpkProdiAngkatanRequest $request,
        GetVwResumeIpkProdiAngkatanReadModelQuery $query
    ): JsonResponse
    {
        Gate::authorize('summaryIpkProdiAngkatan', VwResumeIpkProdiAngkatan::class);

        $paginator = $query->execute($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwResumeIpkProdiAngkatan $model): array => VwResumeIpkProdiAngkatanResource::make($model)->resolve($request),
                $paginator->items()
            ),
            'Summary Ipk Prodi Angkatan read model retrieved successfully.'
        );
    }
    // </readmodel-block>

    // <readmodel-block table=vw_resume_ip_semester action=resumeIpSemester>
    public function resumeIpSemester(
        ResumeIpSemesterRequest $request,
        GetVwResumeIpSemesterReadModelQuery $query
    ): JsonResponse
    {
        Gate::authorize('resumeIpSemester', VwResumeIpSemester::class);

        $paginator = $query->execute($request->toCriteria());

        return $this->paginated(
            $paginator,
            array_map(
                fn (VwResumeIpSemester $model): array => VwResumeIpSemesterResource::make($model)->resolve($request),
                $paginator->items()
            ),
            'Resume Ip Semester read model retrieved successfully.'
        );
    }
    // </readmodel-block>
}
