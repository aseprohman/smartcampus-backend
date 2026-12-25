<?php

use App\Modules\IAM\Presentation\Http\Controllers\RoutesOnPermissionsController;
use Illuminate\Support\Facades\Route;

Route::prefix('routes-on-permissions')
    ->name('routes-on-permissions.')
    ->controller(RoutesOnPermissionsController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.routes_on_permissions.index');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:iam.routes_on_permissions.store');

        Route::delete('{routesPermissionId}', 'delete')
            ->name('delete')
            ->whereNumber('routesPermissionId')
            ->middleware('permission:iam.routes_on_permissions.delete');
    });
