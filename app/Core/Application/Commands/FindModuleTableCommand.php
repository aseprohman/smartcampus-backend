<?php

namespace App\Core\Application\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;

final class FindModuleTableCommand extends Command
{
    protected $signature = 'core:module:findtabel
        {nama_tabel : Nama tabel yang dicari, mis. dosen_staff atau public.dosen_staff}';

    protected $description = 'Cari tabel pada model Eloquent dan tampilkan nama modul beserta lokasi file model.';

    public function __construct(
        private readonly Filesystem $files,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $table = $this->normalizeTable((string) $this->argument('nama_tabel'));

            if ($table === '') {
                throw new RuntimeException('Argument {nama_tabel} wajib diisi.');
            }

            $matches = $this->findMatches($table);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($matches === []) {
            $this->warn(sprintf('Tidak ditemukan model Eloquent untuk tabel [%s].', $table));

            return self::SUCCESS;
        }

        $this->info(sprintf('Ditemukan %d model untuk tabel [%s].', count($matches), $table));

        foreach ($matches as $match) {
            $this->line(sprintf(' - module: %s', $match['module']));
            $this->line(sprintf('   class: %s', $match['class']));
            $this->line(sprintf('   path: %s', $match['path']));
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{module:string,class:string,path:string}>
     */
    private function findMatches(string $table): array
    {
        $root = app_path('Modules');

        if (! $this->files->isDirectory($root)) {
            throw new RuntimeException(sprintf(
                'Direktori modules tidak ditemukan di [%s].',
                $root,
            ));
        }

        $matches = [];

        foreach ($this->files->allFiles($root) as $file) {
            $path = $file->getPathname();
            $normalizedPath = str_replace('\\', '/', $path);

            if (! str_contains($normalizedPath, '/Infrastructure/Eloquent/')) {
                continue;
            }

            $metadata = $this->extractModelMetadata($this->files->get($path));

            if ($metadata === null || $metadata['table'] !== $table) {
                continue;
            }

            $module = $this->extractModuleFromPath($normalizedPath);

            if ($module === null) {
                continue;
            }

            $matches[] = [
                'module' => $module,
                'class' => $metadata['fqcn'],
                'path' => $path,
            ];
        }

        usort($matches, static function (array $left, array $right): int {
            $moduleComparison = strcmp($left['module'], $right['module']);

            if ($moduleComparison !== 0) {
                return $moduleComparison;
            }

            return strcmp($left['path'], $right['path']);
        });

        return $matches;
    }

    /**
     * @return array{table:string,fqcn:string}|null
     */
    private function extractModelMetadata(string $contents): ?array
    {
        if (preg_match('/^\s*(?:abstract\s+)?(?:final\s+)?(?:trait|interface)\s+/m', $contents) === 1) {
            return null;
        }

        if (! preg_match('/^\s*namespace\s+([^;]+);/m', $contents, $namespaceMatch)) {
            return null;
        }

        if (! preg_match('/^\s*(?:final\s+)?class\s+([A-Za-z_][A-Za-z0-9_]*)\b/m', $contents, $classMatch)) {
            return null;
        }

        if (! preg_match('/protected\s+(?:string\s+)?\$table\s*=\s*[\'"]([^\'"]+)[\'"]\s*;/m', $contents, $tableMatch)) {
            return null;
        }

        $namespace = trim((string) $namespaceMatch[1]);
        $class = trim((string) $classMatch[1]);
        $table = $this->normalizeTable((string) $tableMatch[1]);

        if ($namespace === '' || $class === '' || $table === '') {
            return null;
        }

        return [
            'table' => $table,
            'fqcn' => $namespace.'\\'.$class,
        ];
    }

    private function extractModuleFromPath(string $path): ?string
    {
        if (! preg_match('#/app/Modules/([^/]+)/#', $path, $matches)) {
            return null;
        }

        return trim((string) $matches[1]) ?: null;
    }

    private function normalizeTable(string $table): string
    {
        $table = trim($table);

        if ($table === '') {
            return '';
        }

        return str_contains($table, '.')
            ? (string) Str::afterLast($table, '.')
            : $table;
    }
}
