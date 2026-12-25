<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Scaffolding\ModuleFeatureResetOptions;
use App\Core\Application\Support\Scaffolding\ModuleFeatureResetter;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use RuntimeException;

final class ResetModuleFeaturesCommand extends Command
{
    protected $signature = 'core:module:reset-features
        {target : Format Module/Folder, mis. Keuangan/Dashboard}
        {--dry-run : Tampilkan target reset tanpa menghapus file atau row database}';

    protected $description = 'Reset seluruh artefak scaffold pada satu folder feature modul.';

    public function __construct(
        private readonly ModuleFeatureResetter $resetter,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            [$module, $folderSegments] = $this->parseTarget((string) $this->argument('target'));

            $result = $this->resetter->reset(new ModuleFeatureResetOptions(
                module: $module,
                folderSegments: $folderSegments,
                dryRun: (bool) $this->option('dry-run'),
            ));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Feature reset completed.');
        $this->line(sprintf(' - deleted: %d', count($result->deleted)));
        $this->line(sprintf(' - updated: %d', count($result->updated)));
        $this->line(sprintf(' - skipped: %d', count($result->skipped)));
        $this->line(sprintf(' - planned: %d', count($result->planned)));

        foreach (array_slice($result->deleted, 0, 20) as $path) {
            $this->line('   [deleted] '.$path);
        }

        foreach (array_slice($result->updated, 0, 20) as $path) {
            $this->line('   [updated] '.$path);
        }

        foreach (array_slice($result->planned, 0, 20) as $path) {
            $this->line('   [planned] '.$path);
        }

        return self::SUCCESS;
    }

    /**
     * @return array{0: string, 1: array<int, string>}
     */
    private function parseTarget(string $target): array
    {
        $segments = preg_split('#/+?#', str_replace('\\', '/', trim($target))) ?: [];
        $segments = array_values(array_filter(array_map(static fn (string $segment): string => trim($segment), $segments)));

        if (count($segments) !== 2) {
            throw new RuntimeException('Target harus berformat Module/Folder, mis. Keuangan/Dashboard.');
        }

        $module = Str::studly($segments[0]);
        $folder = Str::studly($segments[1]);

        if ($module === '' || $folder === '') {
            throw new RuntimeException('Target harus berformat Module/Folder, mis. Keuangan/Dashboard.');
        }

        return [$module, [$folder]];
    }
}
