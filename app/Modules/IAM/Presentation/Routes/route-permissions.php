<?php

use App\Modules\IAM\Presentation\Http\Controllers\RoutePermissionController;
use Illuminate\Support\Facades\Route;

Route::prefix('route-permissions')
    ->name('route-permissions.')
    ->controller(RoutePermissionController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.route_permission.index');

        Route::get('{routePermissionId}', 'show')
            ->name('show')
            ->whereNumber('routePermissionId')
            ->middleware('permission:iam.route_permission.show');

        Route::get('lookup/{method}/{uriPattern}', 'lookup')
            ->name('lookup')
            ->where('uriPattern', '.*')
            ->middleware('permission:iam.route_permission.lookup');

        Route::post('sync', 'sync')
            ->name('sync')
            ->middleware('permission:iam.route_permission.sync');
    });
