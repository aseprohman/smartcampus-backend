<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\MetodeAssesmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/metode-assesment')
    ->name('kurikulum.metode-assesment.')
    ->controller(MetodeAssesmentController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.metode_assesment.index');

        Route::get('{obeMetodeAssesmentId}', 'show')
            ->name('show')
            ->whereNumber('obeMetodeAssesmentId')
            ->middleware('permission:akademik.kurikulum.metode_assesment.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.metode_assesment.store');

        Route::put('{obeMetodeAssesmentId}', 'update')
            ->name('update')
            ->whereNumber('obeMetodeAssesmentId')
            ->middleware('permission:akademik.kurikulum.metode_assesment.update');

        Route::delete('{obeMetodeAssesmentId}', 'destroy')
            ->name('destroy')
            ->whereNumber('obeMetodeAssesmentId')
            ->middleware('permission:akademik.kurikulum.metode_assesment.destroy');
    });