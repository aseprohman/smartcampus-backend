<?php

use App\Modules\IAM\Presentation\Http\Controllers\AccessScopeTypeController;
use Illuminate\Support\Facades\Route;

Route::prefix('access-scope-types')
    ->name('access-scope-types.')
    ->controller(AccessScopeTypeController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.access_scope_type.index');

        Route::get('{accessScopeTypeId}', 'show')
            ->name('show')
            ->whereUuid('accessScopeTypeId')
            ->middleware('permission:iam.access_scope_type.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:iam.access_scope_type.store');

        Route::put('{accessScopeTypeId}', 'update')
            ->name('update')
            ->whereUuid('accessScopeTypeId')
            ->middleware('permission:iam.access_scope_type.update');

        Route::delete('{accessScopeTypeId}', 'destroy')
            ->name('destroy')
            ->whereUuid('accessScopeTypeId')
            ->middleware('permission:iam.access_scope_type.destroy');

        Route::post('{accessScopeTypeId}/activate', 'activate')
            ->name('activate')
            ->whereUuid('accessScopeTypeId')
            ->middleware('permission:iam.access_scope_type.activate');

        Route::post('{accessScopeTypeId}/deactivate', 'deactivate')
            ->name('deactivate')
            ->whereUuid('accessScopeTypeId')
            ->middleware('permission:iam.access_scope_type.deactivate');
    });
