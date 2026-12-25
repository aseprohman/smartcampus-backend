<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Jadwal\SummaryController;
use Illuminate\Support\Facades\Route;

Route::prefix('jadwal')
    ->name('jadwal.')
    ->controller(SummaryController::class)
    ->group(function (): void {
        // <readmodel-block table=vw_summary_jadwal_semester action=summarySemester>
        Route::get('summary-semester', 'summarySemester')
            ->name('summary-semester')
            ->middleware('permission:akademik.jadwal.summary_semester');
        // </readmodel-block>
    });
