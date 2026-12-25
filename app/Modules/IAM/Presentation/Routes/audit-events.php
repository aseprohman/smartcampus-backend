<?php

use App\Modules\IAM\Presentation\Http\Controllers\AuditEventController;
use Illuminate\Support\Facades\Route;

Route::prefix('audit-events')
    ->name('audit-events.')
    ->controller(AuditEventController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.audit_event.index');
    });
