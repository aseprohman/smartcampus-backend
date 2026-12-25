<?php

use App\Modules\Akademik\Presentation\Http\Controllers\KRS\RegisterController;
use Illuminate\Support\Facades\Route;

Route::prefix('krs/register')
    ->name('krs.register.')
    ->controller(RegisterController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.krs.register.index');

        Route::get('{krsMahasiswaId}', 'show')
            ->name('show')
            ->whereNumber('krsMahasiswaId')
            ->middleware('permission:akademik.krs.register.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.krs.register.store');

        Route::post('{krsMahasiswaId}/submit-workflow', 'submitWorkflow')
            ->name('submit-workflow')
            ->whereNumber('krsMahasiswaId')
            ->middleware('permission:akademik.krs.register.submit');

        Route::put('{krsMahasiswaId}', 'update')
            ->name('update')
            ->whereNumber('krsMahasiswaId')
            ->middleware('permission:akademik.krs.register.update');

        Route::delete('{krsMahasiswaId}', 'destroy')
            ->name('destroy')
            ->whereNumber('krsMahasiswaId')
            ->middleware('permission:akademik.krs.register.destroy');
    });
