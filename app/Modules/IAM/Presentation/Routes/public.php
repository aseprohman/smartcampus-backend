<?php

use App\Modules\IAM\Presentation\Http\Controllers\AuthController;
use App\Modules\IAM\Presentation\Http\Controllers\OAuthTokenController;
use App\Modules\IAM\Presentation\Http\Controllers\SsoAuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')
    ->name('auth.')
    ->group(function (): void {
        Route::post('login', [AuthController::class, 'login'])->middleware('iam.oauth-client:optional')->name('login');
        Route::post('verify-mfa', [AuthController::class, 'verifyMfa'])->middleware('iam.oauth-client:optional')->name('verify-mfa');
        Route::post('refresh', [OAuthTokenController::class, 'refresh'])->middleware('iam.oauth-client:optional')->name('refresh');
    });

Route::prefix('oauth/tokens')
    ->name('oauth.tokens.')
    ->controller(OAuthTokenController::class)
    ->group(function (): void {
        // @deprecated legacy alias; preserve until frontend/mobile migration is complete.
        Route::post('refresh', 'refresh')
            ->middleware('iam.oauth-client:optional')
            ->name('refresh-legacy');
    });

Route::prefix('sso')
    ->name('sso.')
    ->controller(SsoAuthController::class)
    ->group(function (): void {
        Route::get('providers', 'providers')->name('providers');
        Route::post('{providerCode}/authorize', 'authorize')
            ->where('providerCode', '[A-Za-z0-9._-]+')
            ->name('authorize');
        // @deprecated legacy alias; preserve until frontend/mobile migration is complete.
        Route::post('redirect', 'redirect')->name('redirect');
        Route::get('{providerCode}/callback', 'callback')
            ->where('providerCode', '[A-Za-z0-9._-]+')
            ->name('provider-callback');
        Route::post('{providerCode}/callback/mobile', 'mobileCallback')
            ->where('providerCode', '[A-Za-z0-9._-]+')
            ->name('provider-callback.mobile');
        // @deprecated legacy alias; preserve until frontend/mobile migration is complete.
        Route::match(['get', 'post'], 'callback', 'legacyCallback')->name('callback');
    });
