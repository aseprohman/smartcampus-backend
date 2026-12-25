<?php

use App\Core\Application\Exceptions\ApiException;
use App\Core\Application\Http\ApiResponse;
use App\Core\Shared\Enums\ErrorCode;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Sentry\Laravel\Integration;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withCommands([
        app_path('Core/Application/Commands'),
        app_path('Modules/Akademik/Infrastructure/Commands'),
        app_path('Modules/HR/Infrastructure/Commands'),
        app_path('Modules/IAM/Application/Commands'),
        app_path('Modules/IAM/Infrastructure/Console/Commands'),
        app_path('Modules/Keuangan/Infrastructure/Commands'),
        app_path('Modules/Master/Infrastructure/Commands'),
        app_path('Modules/PMB/Infrastructure/Commands'),
        app_path('Modules/Shared/Application/Commands'),
        app_path('Modules/Tenant/Infrastructure/Commands'),
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(static function (Request $request): ?string {
            if ($request->expectsJson() || $request->is('api/*')) {
                return null;
            }

            return route('iam.web.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Integration::handles($exceptions);

        $exceptions->dontReport([
            ApiException::class,
        ]);

        $exceptions->render(function (ApiException $exception, Request $request) {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                $exception->getMessage(),
                $exception->statusCode(),
                $exception->errors(),
                $exception->errorCode()
            );
        });

        $exceptions->render(function (ValidationException $exception, Request $request) {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                $exception->getMessage(),
                422,
                $exception->errors(),
                ErrorCode::VALIDATION_ERROR->value
            );
        });
    })->create();
