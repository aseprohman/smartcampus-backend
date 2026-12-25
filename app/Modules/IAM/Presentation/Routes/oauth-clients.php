<?php

use App\Modules\IAM\Presentation\Http\Controllers\OAuthClientController;
use Illuminate\Support\Facades\Route;

Route::prefix('oauth-clients')
    ->name('oauth-clients.')
    ->controller(OAuthClientController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.oauth_client.index');

        Route::get('{id}', 'show')
            ->name('show')
            ->whereUuid('id')
            ->middleware('permission:iam.oauth_client.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:iam.oauth_client.store');

        Route::put('{id}', 'update')
            ->name('update')
            ->whereUuid('id')
            ->middleware('permission:iam.oauth_client.update');

        Route::post('{id}/activate', 'activate')
            ->name('activate')
            ->whereUuid('id')
            ->middleware('permission:iam.oauth_client.activate');

        Route::post('{id}/deactivate', 'deactivate')
            ->name('deactivate')
            ->whereUuid('id')
            ->middleware('permission:iam.oauth_client.deactivate');

        Route::post('{id}/revoke', 'revoke')
            ->name('revoke')
            ->whereUuid('id')
            ->middleware('permission:iam.oauth_client.revoke');

        Route::post('{id}/rotate-secret', 'rotateSecret')
            ->name('rotate-secret')
            ->whereUuid('id')
            ->middleware('permission:iam.oauth_client.rotate_secret');

        Route::delete('{id}', 'destroy')
            ->name('destroy')
            ->whereUuid('id')
            ->middleware('permission:iam.oauth_client.destroy');

        Route::post('{id}/restore', 'restore')
            ->name('restore')
            ->whereUuid('id')
            ->middleware('permission:iam.oauth_client.restore');
    });
