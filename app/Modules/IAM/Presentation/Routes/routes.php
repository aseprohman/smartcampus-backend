<?php

use App\Modules\IAM\Presentation\Http\Controllers\RoutesController;
use Illuminate\Support\Facades\Route;

Route::prefix('routes')
    ->name('routes.')
    ->controller(RoutesController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.routes.index');

        Route::get('{routesId}', 'show')
            ->name('show')            
            ->middleware('permission:iam.routes.show');

        Route::put('{routesId}', 'update')
            ->name('update')
            ->whereUuid('routesId')
            ->middleware('permission:iam.routes.update');

    });
