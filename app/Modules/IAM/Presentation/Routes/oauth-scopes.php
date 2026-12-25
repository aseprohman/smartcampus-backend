<?php

use App\Modules\IAM\Presentation\Http\Controllers\OAuthScopeController;
use Illuminate\Support\Facades\Route;

Route::prefix('oauth-scopes')
    ->name('oauth-scopes.')
    ->controller(OAuthScopeController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.oauth_scope.index');

        Route::get('{oauthScopeId}', 'show')
            ->name('show')
            ->whereUuid('oauthScopeId')
            ->middleware('permission:iam.oauth_scope.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:iam.oauth_scope.store');

        Route::put('{oauthScopeId}', 'update')
            ->name('update')
            ->whereUuid('oauthScopeId')
            ->middleware('permission:iam.oauth_scope.update');

        Route::delete('{oauthScopeId}', 'destroy')
            ->name('destroy')
            ->whereUuid('oauthScopeId')
            ->middleware('permission:iam.oauth_scope.destroy');

        Route::post('{oauthScopeId}/activate', 'activate')
            ->name('activate')
            ->whereUuid('oauthScopeId')
            ->middleware('permission:iam.oauth_scope.activate');

        Route::post('{oauthScopeId}/deactivate', 'deactivate')
            ->name('deactivate')
            ->whereUuid('oauthScopeId')
            ->middleware('permission:iam.oauth_scope.deactivate');
    });
