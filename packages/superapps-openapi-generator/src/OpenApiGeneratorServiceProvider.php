<?php

declare(strict_types=1);

namespace Superapps\OpenApiGenerator;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Superapps\OpenApiGenerator\Console\GenerateModuleOpenApiCommand;
use Superapps\OpenApiGenerator\Services\ResourceSchemaExtractor;

final class OpenApiGeneratorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/openapi-generator.php', 'openapi-generator');

        $this->app->singleton(ResourceSchemaExtractor::class, fn ($app): ResourceSchemaExtractor => new ResourceSchemaExtractor(
            $app->make(\App\Core\Application\Support\Scaffolding\SchemaInspectorInterface::class),
        ));
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/openapi-generator.php' => config_path('openapi-generator.php'),
        ], 'superapps-openapi-config');

        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'superapps-openapi');

        if ((bool) config('openapi-generator.swagger_ui.enabled', true)) {
            $this->registerSwaggerUiRoutes();
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                GenerateModuleOpenApiCommand::class,
            ]);
        }
    }

    private function registerSwaggerUiRoutes(): void
    {
        $prefix = trim((string) config('openapi-generator.swagger_ui.route_prefix', 'docs'), '/');
        $middleware = config('openapi-generator.swagger_ui.middleware', ['web']);

        Route::middleware($middleware)->group(function () use ($prefix): void {
            Route::get($prefix, function () {
                return view('superapps-openapi::docs-index', [
                    'title' => config('openapi-generator.title', 'Superapps Kampus API'),
                    'modules' => $this->availableModules(),
                    'docsPrefix' => '/'.trim((string) config('openapi-generator.swagger_ui.route_prefix', 'docs'), '/'),
                ]);
            })->name('superapps.openapi.index');

            Route::get($prefix . '/spec/{module}', function (string $module, ResponseFactory $response) {
                $format = strtolower((string) config('openapi-generator.default_format', 'json'));
                $extension = $format === 'yaml' ? 'yaml' : 'json';
                $path = $this->resolveSpecPath($module, $extension);

                abort_unless(File::exists($path), 404);

                $contentType = $extension === 'yaml'
                    ? 'application/yaml; charset=UTF-8'
                    : 'application/json; charset=UTF-8';

                return $response->file($path, [
                    'Content-Type' => $contentType,
                    'Cache-Control' => 'no-store, no-cache, must-revalidate',
                ]);
            })->name('superapps.openapi.spec');

            Route::get($prefix . '/{module}', static function (string $module) {
                $normalizedModule = Str::of($module)
                    ->replaceMatches('/[^A-Za-z0-9]+/', '')
                    ->toString();

                return view('superapps-openapi::swagger-ui', [
                    'module' => $module,
                    'specUrl' => route('superapps.openapi.spec', ['module' => $normalizedModule]),
                    'title' => config('openapi-generator.title', 'Superapps Kampus API'),
                    'cssUrl' => config('openapi-generator.swagger_ui.cdn_css'),
                    'jsUrl' => config('openapi-generator.swagger_ui.cdn_js'),
                ]);
            })->name('superapps.openapi.swagger-ui');
        });
    }

    /** @return list<array{name:string,slug:string,spec_path:string}> */
    private function availableModules(): array
    {
        $outputDir = rtrim((string) config('openapi-generator.default_output_path', base_path('storage/api-docs')), DIRECTORY_SEPARATOR);

        if (! File::isDirectory($outputDir)) {
            return [];
        }

        return collect(File::files($outputDir))
            ->map(function (\SplFileInfo $file): ?array {
                $filename = $file->getFilename();

                if (! preg_match('/^(.+)\.openapi\.(json|yaml)$/', $filename, $matches)) {
                    return null;
                }

                $slug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '', (string) $matches[1]));

                if ($slug === '') {
                    return null;
                }

                return [
                    'name' => $this->displayModuleName($slug),
                    'slug' => $slug,
                    'spec_path' => $file->getPathname(),
                ];
            })
            ->filter()
            ->sortBy('name')
            ->values()
            ->all();
    }

    private function resolveSpecPath(string $module, string $extension): string
    {
        $outputDir = rtrim((string) config('openapi-generator.default_output_path', base_path('storage/api-docs')), DIRECTORY_SEPARATOR);
        $candidates = collect([
            trim($module),
            Str::of($module)->replaceMatches('/[^A-Za-z0-9]+/', '')->toString(),
            Str::of($module)->replaceMatches('/[^A-Za-z0-9]+/', '')->upper()->toString(),
            Str::of($module)->kebab()->toString(),
            Str::of(str_replace('-', '', $module))->upper()->kebab()->toString(),
        ])->filter()->unique()->values();

        foreach ($candidates as $candidate) {
            $path = $outputDir . DIRECTORY_SEPARATOR . $candidate . '.openapi.' . $extension;

            if (File::exists($path)) {
                return $path;
            }
        }

        return $outputDir . DIRECTORY_SEPARATOR . Str::of($module)->kebab()->toString() . '.openapi.' . $extension;
    }

    private function displayModuleName(string $slug): string
    {
        if (preg_match('/^[A-Z0-9]+$/', $slug) === 1) {
            return $slug;
        }

        return Str::of(str_replace('-', ' ', $slug))->title()->toString();
    }
}
