<?php

declare(strict_types=1);

namespace Superapps\OpenApiGenerator\Services;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;

final class OpenApiWriter
{
    public function __construct(private readonly Filesystem $files) {}

    /** @param array<string,mixed> $document */
    public function write(string $module, array $document, string $outputDir, string $format, bool $update): string
    {
        $moduleFile = $this->moduleFileName($module, $format);
        $path = rtrim($outputDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $moduleFile;
        $legacyPath = rtrim($outputDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str($module)->kebab()->toString() . '.openapi.' . ($format === 'yaml' ? 'yaml' : 'json');
        $existingPath = $this->resolveExistingPath($path, $legacyPath);

        if (! $this->files->isDirectory($outputDir)) {
            $this->files->makeDirectory($outputDir, 0755, true);
        }

        if ($existingPath !== null) {
            $existing = $this->readExisting($existingPath, $format);
            $document = $this->mergePreservingManualFields($existing, $document);
        }

        $contents = $format === 'json'
            ? json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL
            : $this->toYaml($document);

        $this->writeAtomically($path, $contents);
        $this->removeLegacyFile($legacyPath, $path);

        return $path;
    }

    private function moduleFileName(string $module, string $format): string
    {
        $normalized = preg_replace('/[^A-Za-z0-9]+/', '', trim($module)) ?: trim($module);

        return $normalized . '.openapi.' . ($format === 'yaml' ? 'yaml' : 'json');
    }

    private function resolveExistingPath(string $path, string $legacyPath): ?string
    {
        if ($this->files->exists($path)) {
            return $path;
        }

        if ($legacyPath !== $path && $this->files->exists($legacyPath)) {
            return $legacyPath;
        }

        return null;
    }

    private function removeLegacyFile(string $legacyPath, string $path): void
    {
        if ($legacyPath === $path || ! $this->files->exists($legacyPath)) {
            return;
        }

        $this->files->delete($legacyPath);
    }

    private function writeAtomically(string $path, string $contents): void
    {
        $tempPath = $path . '.tmp';

        $this->files->put($tempPath, $contents);
        $this->files->move($tempPath, $path);
    }

    /** @return array<string,mixed> */
    private function readExisting(string $path, string $format): array
    {
        $contents = $this->files->get($path);
        if ($format === 'json') {
            $decoded = json_decode($contents, true);
            return is_array($decoded) ? $decoded : [];
        }

        if (class_exists(\Symfony\Component\Yaml\Yaml::class)) {
            $decoded = \Symfony\Component\Yaml\Yaml::parse($contents);
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    /** @param array<string,mixed> $existing @param array<string,mixed> $fresh @return array<string,mixed> */
    private function mergePreservingManualFields(array $existing, array $fresh): array
    {
        $preserve = (array) config('openapi-generator.preserve_manual_fields_on_update', []);

        foreach (($fresh['paths'] ?? []) as $path => $methods) {
            foreach ($methods as $method => $operation) {
                $oldOperation = $existing['paths'][$path][$method] ?? null;
                if (! is_array($oldOperation)) {
                    continue;
                }
                foreach ($preserve as $field) {
                    if (array_key_exists($field, $oldOperation)) {
                        $fresh['paths'][$path][$method][$field] = $oldOperation[$field];
                    }
                }
            }
        }

        return $fresh;
    }

    /** @param array<string,mixed> $document */
    private function toYaml(array $document): string
    {
        if (class_exists(\Symfony\Component\Yaml\Yaml::class)) {
            return \Symfony\Component\Yaml\Yaml::dump($document, 8, 2, \Symfony\Component\Yaml\Yaml::DUMP_OBJECT_AS_MAP) . PHP_EOL;
        }

        throw new RuntimeException('YAML output requires symfony/yaml. Use --format=json or install symfony/yaml.');
    }
}
