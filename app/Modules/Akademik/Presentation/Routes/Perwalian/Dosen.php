<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Perwalian\DosenController;
use Illuminate\Support\Facades\Route;

Route::prefix('perwalian')
    ->name('perwalian.')
    ->controller(DosenController::class)
    ->group(function (): void {
        // <readmodel-block table=vw_dosen_wali_informasi action=dosen>
        Route::get('dosen', 'dosen')
            ->name('dosen')
            ->middleware('permission:akademik.perwalian.dosen');
        // </readmodel-block>
    });
