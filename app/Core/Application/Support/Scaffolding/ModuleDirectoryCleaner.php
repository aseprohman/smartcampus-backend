<?php

namespace App\Core\Application\Support\Scaffolding;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;

final class ModuleDirectoryCleaner
{
    public function __construct(
        private readonly Filesystem $files,
        private readonly ModuleDirectoryBackupArchiverInterface $archiver,
        private readonly ?string $basePath = null,
    ) {}

    public function clean(string $module, CrudScaffoldFreshResetOptions $options): CrudScaffoldFreshResetResult
    {
        $result = new CrudScaffoldFreshResetResult();

        if (! $options->dryRun && ! $options->force) {
            throw new RuntimeException('Gunakan --force untuk menghapus modul atau --dry-run untuk preview.');
        }

        $module = Str::studly(trim($module));

        if ($module === '') {
            throw new RuntimeException('Module name is required.');
        }

        $modulesRoot = $this->modulesRoot();

        if (! $this->files->isDirectory($modulesRoot)) {
            throw new RuntimeException('Direktori app/Modules tidak ditemukan.');
        }

        $modulePath = $modulesRoot.DIRECTORY_SEPARATOR.$module;

        if (! $this->files->isDirectory($modulePath)) {
            throw new RuntimeException(sprintf('Module [%s] tidak ditemukan.', $module));
        }

        $backupZipPath = $this->backupZipPath($module);
        $result->backupZipPath = $backupZipPath;
        $result->addPlannedModule($module);
        $result->addPlanned($modulePath);

        if ($options->dryRun) {
            $result->addPlanned($backupZipPath);
            $this->updateBootstrapProviders($module, $options, $result);

            return $result;
        }

        $this->archiver->create($backupZipPath, [$modulePath], $this->basePath());

        $this->files->deleteDirectory($modulePath);
        $result->addDeletedModule($module);
        $result->addDeleted($modulePath);

        $this->updateBootstrapProviders($module, $options, $result);

        return $result;
    }

    private function updateBootstrapProviders(string $module, CrudScaffoldFreshResetOptions $options, CrudScaffoldFreshResetResult $result): void
    {
        $path = $this->bootstrapProvidersPath();

        if (! $this->files->exists($path)) {
            $result->addSkipped($path);

            return;
        }

        $contents = $this->files->get($path);
        $provider = '    App\\Modules\\'.$module.'\\Infrastructure\\'.$module.'ServiceProvider::class,'.PHP_EOL;
        $updated = str_replace($provider, '', $contents);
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

    private function backupZipPath(string $module): string
    {
        return $this->basePath().DIRECTORY_SEPARATOR
            .'module-backup-before-clean-'.Str::kebab($module).'-'.date('Ymd-His').'.zip';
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
