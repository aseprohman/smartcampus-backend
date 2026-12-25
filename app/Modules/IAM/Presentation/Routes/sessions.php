<?php

use App\Modules\IAM\Presentation\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::prefix('sessions')
    ->name('sessions.')
    ->controller(SessionController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.session.index');

        Route::get('{session}', 'show')
            ->name('show')
            ->middleware('permission:iam.session.show');

        Route::delete('{session}', 'destroy')
            ->name('destroy')
            ->middleware('permission:iam.session.destroy');
    });
