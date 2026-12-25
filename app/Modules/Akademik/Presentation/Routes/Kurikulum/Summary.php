<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\SummaryController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum')
    ->name('kurikulum.')
    ->controller(SummaryController::class)
    ->group(function (): void {
        // <readmodel-block table=vw_kurikulum_obe action=summaryObe>
        Route::get('summary-obe', 'summaryObe')
            ->name('summary-obe')
            ->middleware('permission:akademik.kurikulum.summary_obe');
        // </readmodel-block>

        // <readmodel-block table=vw_kurikulum_summary_semester action=summaryKurikulumSemester>
        Route::get('summary-kurikulum-semester', 'summaryKurikulumSemester')
            ->name('summary-kurikulum-semester')
            ->middleware('permission:akademik.kurikulum.summary_kurikulum_semester');
        // </readmodel-block>

        // <readmodel-block table=vw_program_kuliah_resume action=summaryProgramKuliah>
        Route::get('summary-program-kuliah', 'summaryProgramKuliah')
            ->name('summary-program-kuliah')
            ->middleware('permission:akademik.report.summary_program_kuliah');
        // </readmodel-block>

        // <readmodel-block table=vw_summary_profil_lulusan action=summaryProfilLulusan>
        Route::get('summary-profil-lulusan', 'summaryProfilLulusan')
            ->name('summary-profil-lulusan')
            ->middleware('permission:akademik.kurikulum.summary_profil_lulusan');
        // </readmodel-block>

        // <readmodel-block table=vw_summary_profil_matkul action=summaryProfilMatkul>
        Route::get('summary-profil-matkul', 'summaryProfilMatkul')
            ->name('summary-profil-matkul')
            ->middleware('permission:akademik.kurikulum.summary_profil_matkul');
        // </readmodel-block>

        // <readmodel-block table=vw_matrix_cpl_profil action=summaryMatrixCpl>
        Route::get('summary-matrix-cpl', 'summaryMatrixCpl')
            ->name('summary-matrix-cpl')
            ->middleware('permission:akademik.kurikulum.summary_matrix_cpl');
        // </readmodel-block>
    });
