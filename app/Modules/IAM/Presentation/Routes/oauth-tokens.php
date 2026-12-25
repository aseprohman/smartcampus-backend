<?php

use App\Modules\IAM\Presentation\Http\Controllers\OAuthTokenController;
use Illuminate\Support\Facades\Route;

Route::prefix('oauth/tokens')
    ->name('oauth.tokens.')
    ->controller(OAuthTokenController::class)
    ->group(function (): void {
        Route::post('revoke', 'revoke')
            ->name('revoke')
            ->middleware('permission:iam.oauth.tokens.revoke');

        Route::delete('/', 'destroy')
            ->name('destroy')
            ->middleware('permission:iam.oauth.tokens.revoke');
    });
