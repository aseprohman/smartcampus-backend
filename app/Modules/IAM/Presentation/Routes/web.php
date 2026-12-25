<?php

use Illuminate\Support\Facades\Route;

if (! config('iam.web_monitoring.enabled', true)) {
    return;
}

Route::middleware(['web', 'request.id', 'security.headers'])
    ->group(function (): void {
        require __DIR__.'/web-auth.php';
        require __DIR__.'/web-monitoring.php';
    });
