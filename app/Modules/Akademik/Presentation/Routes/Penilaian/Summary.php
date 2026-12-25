<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Penilaian\SummaryController;
use Illuminate\Support\Facades\Route;

Route::prefix('penilaian')
    ->name('penilaian.')
    ->controller(SummaryController::class)
    ->group(function (): void {
        Route::get('dashboard', 'dashboard')
            ->name('dashboard')
            ->middleware('permission:akademik.penilaian.summary_kelas');

        Route::get('dashboard/{section}', 'dashboardSection')
            ->name('dashboard.section')
            ->whereIn('section', ['metadata', 'kpis', 'completion-by-program', 'grade-distribution'])
            ->middleware('permission:akademik.penilaian.summary_kelas');

        // <readmodel-block table=vw_summary_kelas_penilaian action=summaryKelas>
        Route::get('summary-kelas', 'summaryKelas')
            ->name('summary-kelas')
            ->middleware('permission:akademik.penilaian.summary_kelas');

        Route::get('summary-kelas/{jadwalKelasMatkulId}', 'kelasNilaiWorkspace')
            ->name('summary-kelas.workspace')
            ->whereNumber('jadwalKelasMatkulId')
            ->middleware('permission:akademik.penilaian.summary_kelas');

        Route::post('summary-kelas/{jadwalKelasMatkulId}/nilai/bulk', 'bulkSaveKelasNilai')
            ->name('summary-kelas.nilai.bulk')
            ->whereNumber('jadwalKelasMatkulId')
            ->middleware([
                'iam.active',
                'permission:akademik.penilaian.nilai_matkul.bulk',
            ]);

        Route::post('summary-kelas/{jadwalKelasMatkulId}/nilai-cpmk-cpl/bulk', 'bulkSaveKelasNilaiCpmkCpl')
            ->name('summary-kelas.nilai-cpmk-cpl.bulk')
            ->whereNumber('jadwalKelasMatkulId')
            ->middleware([
                'iam.active',
                'permission:akademik.penilaian.nilai_matkul.bulk',
            ]);
        // </readmodel-block>

        // <readmodel-block table=vw_ipk_historis_mahasiswa action=summaryIpkHistoris>
        Route::get('summary-ipk-historis', 'summaryIpkHistoris')
            ->name('summary-ipk-historis')
            ->middleware('permission:akademik.report.summary_ipk_historis');
        // </readmodel-block>

        // <readmodel-block table=vw_resume_ipk_prodi action=summaryIpkProdi>
        Route::get('summary-ipk-prodi', 'summaryIpkProdi')
            ->name('summary-ipk-prodi')
            ->middleware('permission:akademik.report.summary_ipk_prodi');
        // </readmodel-block>
        // <readmodel-block table=vw_resume_ipk_prodi_angkatan action=summaryIpkProdiAngkatan>
        Route::get('summary-ipk-prodi-angkatan', 'summaryIpkProdiAngkatan')
            ->name('summary-ipk-prodi-angkatan')
            ->middleware('permission:akademik.report.summary_ipk_prodi_angkatan');
        // </readmodel-block>

        // <readmodel-block table=vw_resume_ip_semester action=resumeIpSemester>
        Route::get('resume-ip-semester', 'resumeIpSemester')
            ->name('resume-ip-semester')
            ->middleware('permission:akademik.penilaian.resume_ip_semester');
        // </readmodel-block>
    });
