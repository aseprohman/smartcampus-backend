<?php

namespace App\Core\Application\Support\Programmability;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;

final readonly class DatabaseObjectMigrationGenerator
{
    public function __construct(
        private DatabaseObjectPathResolver $pathResolver,
        private DatabaseObjectManifestRepository $manifestRepository,
        private DatabaseObjectNumberRangeParser $numberParser,
        private Filesystem $files,
    ) {}

    public function generate(
        string $module,
        ?string $folder,
        string $numbers,
        ?string $fromList,
        string $schema,
        bool $force = false,
        bool $dryRun = false,
    ): DatabaseObjectMigrationResult {
        $normalizedFolder = $this->pathResolver->normalizeFolder($folder);
        $selectedNumbers = $this->numberParser->parse($numbers);
        $manifestPath = $this->resolveManifestPath($module, $normalizedFolder, $schema, $fromList);
        $textPath = $this->resolveTextPath($module, $normalizedFolder, $schema, $fromList);
        $manifest = $this->manifestRepository->read($manifestPath);
        $objectMap = [];

        foreach ($manifest->objects as $object) {
            $objectMap[$object->manifestNumber] = $object;
        }

        $missing = array_values(array_filter(
            $selectedNumbers,
            static fn (int $number): bool => ! array_key_exists($number, $objectMap)
        ));

        if ($missing !== []) {
            throw new RuntimeException(sprintf(
                'Nomor object [%s] tidak ditemukan di manifest.',
                implode(', ', $missing)
            ));
        }

        $closure = $this->resolveDependencyClosure($selectedNumbers, $objectMap);
        $autoIncludedNumbers = array_values(array_diff($closure, $selectedNumbers));
        sort($autoIncludedNumbers);

        $objects = array_map(
            static fn (int $number): DatabaseObjectDefinition => $objectMap[$number],
            $closure
        );

        $groups = [
            'function' => [],
            'procedure' => [],
            'trigger' => [],
        ];

        foreach ($objects as $object) {
            $groups[$object->type][] = $object;
        }

        $migrationDirectory = $this->pathResolver->migrationDirectory($module, $normalizedFolder);
        $timestamp = date('Y_m_d_His');
        $folderSlug = $this->pathResolver->folderSlug($module, $normalizedFolder);
        $writtenPaths = [];
        $plannedPaths = [];

        foreach (['function' => 'functions', 'procedure' => 'procedures', 'trigger' => 'triggers'] as $type => $suffix) {
            if ($groups[$type] === []) {
                continue;
            }

            $filename = sprintf('%s_create_%s_%s.php', $timestamp, $folderSlug, $suffix);
            $path = $migrationDirectory.'/'.$filename;

            if ($this->files->exists($path) && ! $force) {
                throw new RuntimeException(sprintf('File migration [%s] sudah ada. Gunakan --force untuk menimpa.', $path));
            }

            $plannedPaths[] = $path;

            if ($dryRun) {
                continue;
            }

            $this->files->ensureDirectoryExists(dirname($path));
            $this->files->put($path, $this->renderMigration($groups[$type]));
            $writtenPaths[] = $path;
        }

        if (! $dryRun && $fromList === null) {
            $this->cleanupTemporaryListArtifacts($manifestPath, $textPath);
        }

        return new DatabaseObjectMigrationResult($selectedNumbers, $autoIncludedNumbers, $writtenPaths, $plannedPaths);
    }

    private function resolveManifestPath(string $module, ?string $folder, string $schema, ?string $fromList): string
    {
        if ($fromList === null || trim($fromList) === '') {
            return $this->pathResolver->programmabilityDirectory($module, $folder).'/db_objects_'.$schema.'_ordered.json';
        }

        $path = trim($fromList);

        if (Str::endsWith($path, '.json')) {
            return $path;
        }

        if (Str::endsWith($path, '.txt')) {
            return substr($path, 0, -4).'.json';
        }

        return rtrim($path, '/').'/db_objects_'.$schema.'_ordered.json';
    }

    private function resolveTextPath(string $module, ?string $folder, string $schema, ?string $fromList): string
    {
        if ($fromList === null || trim($fromList) === '') {
            return $this->pathResolver->programmabilityDirectory($module, $folder).'/db_objects_'.$schema.'_ordered.txt';
        }

        $path = trim($fromList);

        if (Str::endsWith($path, '.txt')) {
            return $path;
        }

        if (Str::endsWith($path, '.json')) {
            return substr($path, 0, -5).'.txt';
        }

        return rtrim($path, '/').'/db_objects_'.$schema.'_ordered.txt';
    }

    /**
     * @param array<int, int> $selectedNumbers
     * @param array<int, DatabaseObjectDefinition> $objectMap
     * @return array<int, int>
     */
    private function resolveDependencyClosure(array $selectedNumbers, array $objectMap): array
    {
        $resolved = [];
        $visiting = [];

        $visit = function (int $number) use (&$visit, &$resolved, &$visiting, $objectMap): void {
            if (isset($resolved[$number])) {
                return;
            }

            if (isset($visiting[$number])) {
                throw new RuntimeException(sprintf('Dependency object database membentuk siklus di nomor [%d].', $number));
            }

            $visiting[$number] = true;

            foreach ($objectMap[$number]->dependsOn as $dependency) {
                if (! array_key_exists($dependency, $objectMap)) {
                    continue;
                }

                $visit($dependency);
            }

            unset($visiting[$number]);
            $resolved[$number] = true;
        };

        foreach ($selectedNumbers as $number) {
            $visit($number);
        }

        $numbers = array_map('intval', array_keys($resolved));
        sort($numbers);

        return $numbers;
    }

    /**
     * @param array<int, DatabaseObjectDefinition> $objects
     */
    private function renderMigration(array $objects): string
    {
        $upSql = implode("\n\n", array_map(
            static fn (DatabaseObjectDefinition $object): string => trim($object->createSql),
            $objects
        ));
        $downSql = implode("\n", array_map(
            static fn (DatabaseObjectDefinition $object): string => trim($object->dropSql),
            array_reverse($objects)
        ));

        return <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
{$upSql}
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
{$downSql}
SQL);
    }
};
PHP;
    }

    private function cleanupTemporaryListArtifacts(string $manifestPath, string $textPath): void
    {
        foreach ([$manifestPath, $textPath] as $path) {
            if ($this->files->exists($path)) {
                $this->files->delete($path);
            }
        }
    }
}
