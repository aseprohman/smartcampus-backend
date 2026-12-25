<?php

use App\Modules\IAM\Presentation\Http\Controllers\SecurityEventController;
use Illuminate\Support\Facades\Route;

Route::prefix('security-events')
    ->name('security-events.')
    ->controller(SecurityEventController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.security_event.index');
    });
