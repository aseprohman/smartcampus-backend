<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\RpsAssesmentComponentController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/{obeRpId}/rps-assesment-component')
    ->name('kurikulum.rps-assesment-component.')
    ->whereNumber('obeRpId')
    ->controller(RpsAssesmentComponentController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.rps_assesment_component.index');

        Route::get('{obeAssesmentComponentId}', 'show')
            ->name('show')
            ->whereNumber('obeAssesmentComponentId')
            ->middleware('permission:akademik.kurikulum.rps_assesment_component.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.rps_assesment_component.store');

        Route::put('{obeAssesmentComponentId}', 'update')
            ->name('update')
            ->whereNumber('obeAssesmentComponentId')
            ->middleware('permission:akademik.kurikulum.rps_assesment_component.update');

        Route::delete('{obeAssesmentComponentId}', 'destroy')
            ->name('destroy')
            ->whereNumber('obeAssesmentComponentId')
            ->middleware('permission:akademik.kurikulum.rps_assesment_component.destroy');
    });