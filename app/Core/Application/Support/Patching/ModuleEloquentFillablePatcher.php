<?php

namespace App\Core\Application\Support\Patching;

use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;

final class ModuleEloquentFillablePatcher
{
    private const EXCLUDED_COLUMNS = [
        'created_at',
        'updated_at',
        'deleted_at',
        'created_by',
        'updated_by',
        'deleted_by',
        'is_system',
    ];

    public function __construct(
        private readonly SchemaInspectorInterface $inspector,
        private readonly Filesystem $files,
        private readonly ?string $basePath = null,
    ) {}

    public function patchModule(string $module, bool $dryRun = false, ?string $connection = null): ModuleEloquentFillablePatchResult
    {
        $module = Str::studly(trim($module));

        if ($module === '') {
            throw new RuntimeException('Module name is required.');
        }

        $eloquentPath = $this->basePath().'/app/Modules/'.$module.'/Infrastructure/Eloquent';

        if (! $this->files->isDirectory($eloquentPath)) {
            throw new RuntimeException(sprintf('Eloquent directory for module [%s] was not found.', $module));
        }

        $result = new ModuleEloquentFillablePatchResult();

        foreach ($this->files->files($eloquentPath) as $file) {
            if (strtolower($file->getExtension()) !== 'php') {
                continue;
            }

            $path = $file->getPathname();
            $contents = $this->files->get($path);
            $table = $this->extractTableName($contents);

            if ($table === null || ! $this->inspector->hasTable($table, $connection)) {
                $result->addSkipped($path);

                continue;
            }

            $schema = $this->inspector->inspectTable($table, $connection);
            $fillable = $this->buildFillableColumns($schema);
            $updated = $this->patchModelContents($contents, $fillable);

            if ($updated === $contents) {
                $result->addSkipped($path);

                continue;
            }

            if ($dryRun) {
                $result->addPlanned($path);

                continue;
            }

            $this->files->put($path, $updated);
            $result->addWritten($path);
        }

        return $result;
    }

    private function basePath(): string
    {
        return $this->basePath ?? base_path();
    }

    private function extractTableName(string $contents): ?string
    {
        if (! preg_match('/protected\s+\$table\s*=\s*\'([^\']+)\'\s*;/', $contents, $matches)) {
            return null;
        }

        return trim((string) ($matches[1] ?? ''));
    }

    /**
     * @param array{table:string,columns:array<int,array<string,mixed>>,indexes:array<int,array<string,mixed>>,foreign_keys:array<int,array<string,mixed>>} $schema
     * @return array<int, string>
     */
    private function buildFillableColumns(array $schema): array
    {
        $primaryColumns = [];

        foreach ($schema['indexes'] as $index) {
            if (($index['primary'] ?? false) === true) {
                $primaryColumns = array_map(static fn (mixed $column): string => (string) $column, (array) ($index['columns'] ?? []));
                break;
            }
        }

        $fillable = [];

        foreach ($schema['columns'] as $column) {
            $name = (string) ($column['name'] ?? '');

            if ($name === '' || in_array($name, $primaryColumns, true) || in_array($name, self::EXCLUDED_COLUMNS, true)) {
                continue;
            }

            $fillable[] = $name;
        }

        return $fillable;
    }

    /**
     * @param array<int, string> $fillable
     */
    private function patchModelContents(string $contents, array $fillable): string
    {
        $fillableBlock = $this->renderFillableBlock($fillable);
        $updated = preg_replace('/\n\s*protected\s+\$guarded\s*=\s*\[[\s\S]*?\];\n/s', "\n", $contents, 1);

        if (! is_string($updated)) {
            throw new RuntimeException('Unable to remove guarded property from model.');
        }

        if (preg_match('/protected\s+\$fillable\s*=\s*\[[\s\S]*?\];/s', $updated) === 1) {
            $updated = preg_replace_callback(
                '/protected\s+\$fillable\s*=\s*\[[\s\S]*?\];/s',
                static fn (): string => $fillableBlock,
                $updated,
                1
            ) ?? throw new RuntimeException('Unable to replace fillable property in model.');
        } elseif (preg_match('/protected\s+\$table\s*=\s*\'[^\']+\'\s*;/', $updated) === 1) {
            $updated = preg_replace_callback(
                '/(protected\s+\$table\s*=\s*\'[^\']+\'\s*;)/',
                static fn (array $matches): string => $matches[1]."\n\n    ".$fillableBlock,
                $updated,
                1
            ) ?? throw new RuntimeException('Unable to insert fillable property into model.');
        } else {
            throw new RuntimeException('Unable to locate table property for fillable insertion.');
        }

        return preg_replace("/\n{3,}/", "\n\n", $updated) ?? $updated;
    }

    /**
     * @param array<int, string> $fillable
     */
    private function renderFillableBlock(array $fillable): string
    {
        if ($fillable === []) {
            return 'protected $fillable = [];';
        }

        $lines = array_map(
            static fn (string $field): string => "        '{$field}',",
            $fillable
        );

        return "protected \$fillable = [\n".implode("\n", $lines)."\n    ];";
    }
}
