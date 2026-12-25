<?php

use App\Modules\IAM\Presentation\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')
    ->name('auth.')
    ->controller(AuthController::class)
    ->group(function (): void {
        Route::get('authorization', 'authorization')
            ->name('authorization');

        Route::get('me', 'me')
            ->name('me');

        Route::post('logout', 'logout')
            ->name('logout')
            ->middleware('permission:iam.auth.logout');
    });
