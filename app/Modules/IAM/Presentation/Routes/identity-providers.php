<?php

use App\Modules\IAM\Presentation\Http\Controllers\IdentityProviderController;
use Illuminate\Support\Facades\Route;

Route::prefix('identity-providers')
    ->name('identity-providers.')
    ->controller(IdentityProviderController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.identity_provider.index');

        Route::get('{id}', 'show')
            ->name('show')
            ->whereUuid('id')
            ->middleware('permission:iam.identity_provider.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:iam.identity_provider.store');

        Route::put('{id}', 'update')
            ->name('update')
            ->whereUuid('id')
            ->middleware('permission:iam.identity_provider.update');

        Route::delete('{id}', 'destroy')
            ->name('destroy')
            ->whereUuid('id')
            ->middleware('permission:iam.identity_provider.destroy');

        Route::post('{id}/enable', 'enable')
            ->name('enable')
            ->whereUuid('id')
            ->middleware('permission:iam.identity_provider.enable');

        Route::post('{id}/disable', 'disable')
            ->name('disable')
            ->whereUuid('id')
            ->middleware('permission:iam.identity_provider.disable');

        Route::post('{id}/restore', 'restore')
            ->name('restore')
            ->whereUuid('id')
            ->middleware('permission:iam.identity_provider.restore');

        Route::post('test', 'test')
            ->name('test')
            ->middleware('permission:iam.identity_provider.test');
    });
