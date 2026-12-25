<?php

declare(strict_types=1);

namespace Superapps\OpenApiGenerator\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Superapps\OpenApiGenerator\Services\OpenApiDocumentBuilder;
use Superapps\OpenApiGenerator\Services\OpenApiWriter;

final class GenerateModuleOpenApiCommand extends Command
{
    protected $signature = 'core:module:docsapi
        {namamodul? : Nama modul, mis. IAM, Master, Akademik. Kosongkan bila memakai --all.}
        {--all : Generate documentation for all detected modules.}
        {--merge : Generate a merged Smartkampus OpenAPI document across all modules.}
        {--format= : Output format: json or yaml. Defaults to config value.}
        {--output= : Output directory. Defaults to storage/api-docs.}
        {--update : Compatibility flag. Existing OpenAPI files are refreshed automatically and still preserve configured manual fields.}
        {--dry-run : Show detected endpoints without writing files.}
        {--with-swagger-ui : No-op compatibility flag. Swagger UI URL is shown automatically after generate.}
        {--fail-on-missing-request : Fail if an endpoint has mutating method but no FormRequest can be detected.}
        {--fail-on-missing-resource : Fail if a controller endpoint does not expose a Resource/response schema.}';

    protected $description = 'Generate or update module-scoped OpenAPI documentation and show the module Swagger UI URL.';

    public function handle(
        Filesystem $files,
        OpenApiDocumentBuilder $builder,
        OpenApiWriter $writer
    ): int {
        $format = strtolower((string) ($this->option('format') ?: config('openapi-generator.default_format', 'json')));
        if (! in_array($format, ['json', 'yaml', 'yml'], true)) {
            $this->error('Invalid --format value. Use json or yaml.');
            return self::FAILURE;
        }
        $format = $format === 'yml' ? 'yaml' : $format;

        $outputDir = (string) ($this->option('output') ?: config('openapi-generator.default_output_path', base_path('storage/api-docs')));
        $modules = $this->resolveModules($files);
        $merge = (bool) $this->option('merge');

        if ($modules === []) {
            $this->error('No module selected. Pass {module}, use --all, or use --merge.');
            return self::FAILURE;
        }

        $exitCode = self::SUCCESS;

        if ($merge) {
            $this->line('Generating merged OpenAPI for smartkampus');

            $result = $builder->buildMerged($modules, [
                'fail_on_missing_request' => (bool) $this->option('fail-on-missing-request'),
                'fail_on_missing_resource' => (bool) $this->option('fail-on-missing-resource'),
            ]);

            if ($result->warnings !== []) {
                foreach ($result->warnings as $warning) {
                    $this->warn($warning);
                }
            }

            if ($result->errors !== []) {
                foreach ($result->errors as $error) {
                    $this->error($error);
                }
                return self::FAILURE;
            }

            if ((bool) $this->option('dry-run')) {
                foreach ($result->endpoints as $endpoint) {
                    $this->line(sprintf('%-6s %s -> %s@%s', strtoupper($endpoint['method']), $endpoint['uri'], $endpoint['controller'], $endpoint['action']));
                }
                return self::SUCCESS;
            }

            $path = $writer->write(
                module: 'smartkampus',
                document: $result->document,
                outputDir: $outputDir,
                format: $format,
                update: (bool) $this->option('update')
            );

            $this->info("Written: {$path}");
            $this->line('Swagger UI: /' . trim((string) config('openapi-generator.swagger_ui.route_prefix', 'docs'), '/') . '/smartkampus');
            $this->line('Spec URL: /' . trim((string) config('openapi-generator.swagger_ui.route_prefix', 'docs'), '/') . '/spec/smartkampus');

            return self::SUCCESS;
        }

        foreach ($modules as $module) {
            $this->line("Generating OpenAPI for module: <info>{$module}</info>");

            $result = $builder->build($module, [
                'fail_on_missing_request' => (bool) $this->option('fail-on-missing-request'),
                'fail_on_missing_resource' => (bool) $this->option('fail-on-missing-resource'),
            ]);

            if ($result->warnings !== []) {
                foreach ($result->warnings as $warning) {
                    $this->warn($warning);
                }
            }

            if ($result->errors !== []) {
                foreach ($result->errors as $error) {
                    $this->error($error);
                }
                $exitCode = self::FAILURE;
                continue;
            }

            if ((bool) $this->option('dry-run')) {
                foreach ($result->endpoints as $endpoint) {
                    $this->line(sprintf('%-6s %s -> %s@%s', strtoupper($endpoint['method']), $endpoint['uri'], $endpoint['controller'], $endpoint['action']));
                }
                continue;
            }

            $path = $writer->write(
                module: $module,
                document: $result->document,
                outputDir: $outputDir,
                format: $format,
                update: (bool) $this->option('update')
            );

            $this->info("Written: {$path}");
            $normalizedModule = str($module)->replaceMatches('/[^A-Za-z0-9]+/', '')->toString();
            $this->line('Swagger UI: /' . trim((string) config('openapi-generator.swagger_ui.route_prefix', 'docs'), '/') . '/' . $normalizedModule);
            $this->line('Spec URL: /' . trim((string) config('openapi-generator.swagger_ui.route_prefix', 'docs'), '/') . '/spec/' . $normalizedModule);
        }

        return $exitCode;
    }

    /** @return list<string> */
    private function resolveModules(Filesystem $files): array
    {
        if ((bool) $this->option('all') || (bool) $this->option('merge')) {
            $modulePath = (string) config('openapi-generator.module_path', app_path('Modules'));
            if (! $files->isDirectory($modulePath)) {
                return [];
            }

            return collect($files->directories($modulePath))
                ->map(static fn (string $dir): string => basename($dir))
                ->sort()
                ->values()
                ->all();
        }

        $module = $this->argument('namamodul');
        return $module ? [(string) $module] : [];
    }
}
