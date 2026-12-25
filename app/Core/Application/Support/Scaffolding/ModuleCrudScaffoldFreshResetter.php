<?php

namespace App\Core\Application\Support\Scaffolding;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;

final class ModuleCrudScaffoldFreshResetter
{
    private const KEPT_MODULES = ['IAM'];

    public function __construct(
        private readonly Filesystem $files,
        private readonly ModuleDirectoryBackupArchiverInterface $archiver,
        private readonly ?string $basePath = null,
    ) {}

    public function reset(CrudScaffoldFreshResetOptions $options): CrudScaffoldFreshResetResult
    {
        $result = new CrudScaffoldFreshResetResult();

        if (! $options->dryRun && ! $options->force) {
            throw new RuntimeException('Gunakan --force untuk mengeksekusi reset massal atau --dry-run untuk preview.');
        }

        $modulesRoot = $this->modulesRoot();

        if (! $this->files->isDirectory($modulesRoot)) {
            throw new RuntimeException('Direktori app/Modules tidak ditemukan.');
        }

        $targets = $this->targetModules($modulesRoot);
        $backupZipPath = $this->backupZipPath();
        $result->backupZipPath = $backupZipPath;

        if ($targets === []) {
            $result->addSkipped($modulesRoot);
            $this->updateBootstrapProviders([], $options, $result);

            return $result;
        }

        foreach ($targets as $module => $path) {
            $result->addPlannedModule($module);
            $result->addPlanned($path);
        }

        if ($options->dryRun) {
            $result->addPlanned($backupZipPath);
            $this->updateBootstrapProviders(array_keys($targets), $options, $result);

            return $result;
        }

        $this->archiver->create($backupZipPath, array_values($targets), $this->basePath());

        foreach ($targets as $module => $path) {
            if (! $this->files->isDirectory($path)) {
                $result->addSkipped($path);

                continue;
            }

            $this->files->deleteDirectory($path);
            $result->addDeletedModule($module);
            $result->addDeleted($path);
        }

        $this->updateBootstrapProviders(array_keys($targets), $options, $result);

        return $result;
    }

    /**
     * @return array<string, string>
     */
    private function targetModules(string $modulesRoot): array
    {
        $targets = [];

        foreach ($this->files->directories($modulesRoot) as $directory) {
            $module = basename($directory);

            if (in_array($module, self::KEPT_MODULES, true)) {
                continue;
            }

            $targets[$module] = $directory;
        }

        ksort($targets);

        return $targets;
    }

    /**
     * @param array<int, string> $modules
     */
    private function updateBootstrapProviders(array $modules, CrudScaffoldFreshResetOptions $options, CrudScaffoldFreshResetResult $result): void
    {
        $path = $this->bootstrapProvidersPath();

        if (! $this->files->exists($path)) {
            $result->addSkipped($path);

            return;
        }

        $contents = $this->files->get($path);
        $updated = $contents;

        foreach ($modules as $module) {
            $provider = '    App\\Modules\\'.$module.'\\Infrastructure\\'.$module.'ServiceProvider::class,'.PHP_EOL;
            $updated = str_replace($provider, '', $updated);
        }

        $updated = preg_replace("/\n{3,}/", "\n\n", $updated) ?? $updated;

        if ($updated === $contents) {
            $result->addSkipped($path);

            return;
        }

        if ($options->dryRun) {
            $result->addPlanned($path);

            return;
        }

        $this->files->put($path, $updated);
        $result->addUpdated($path);
    }

    private function backupZipPath(): string
    {
        return $this->basePath().DIRECTORY_SEPARATOR.'modules-backup-before-scaffold-fresh-'.date('Ymd-His').'.zip';
    }

    private function modulesRoot(): string
    {
        return $this->basePath().DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'Modules';
    }

    private function bootstrapProvidersPath(): string
    {
        return $this->basePath().DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'providers.php';
    }

    private function basePath(): string
    {
        return rtrim($this->basePath ?? base_path(), DIRECTORY_SEPARATOR);
    }
}
