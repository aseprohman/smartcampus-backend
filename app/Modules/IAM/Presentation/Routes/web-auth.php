<?php

use App\Modules\IAM\Presentation\Http\Controllers\Web\WebLoginController;
use Illuminate\Support\Facades\Route;

Route::prefix('iam')
    ->name('iam.web.')
    ->controller(WebLoginController::class)
    ->group(function (): void {
        Route::middleware('guest:web')->group(function (): void {
            Route::get('login', 'showLoginForm')->name('login');
            Route::post('login', 'login')->name('login.attempt');
        });

        Route::post('logout', 'logout')
            ->middleware(['auth:web', 'iam.active:web', 'iam.web.superuser'])
            ->name('logout');
    });
