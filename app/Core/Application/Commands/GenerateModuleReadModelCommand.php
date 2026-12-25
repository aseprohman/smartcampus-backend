<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Scaffolding\ModuleReadModelScaffoldGenerator;
use App\Core\Application\Support\Scaffolding\ReadModelScaffoldOptions;
use Illuminate\Console\Command;
use RuntimeException;

final class GenerateModuleReadModelCommand extends Command
{
    protected $signature = 'core:module:readmodel
        {module : Nama modul, mis. Keuangan atau Akademik}
        {--table= : Tabel atau view sumber readmodel}
        {--route= : Route path lengkap, mis. dashboard/statistik-mahasiswa}
        {--folder= : Folder namespace/path shared artifact, mis. Dashboard}
        {--file= : Nama file/controller shared, mis. Charts}
        {--mode=auto : auto, incremental, atau create-new}
        {--connection= : Nama koneksi database untuk introspeksi schema}
        {--force : Timpa block/action readmodel yang sama}
        {--replace : Replace readmodel existing yang cocok pada file shared target}
        {--dry-run : Tampilkan target scaffold tanpa menulis file}';

    protected $description = 'Generate scaffold readmodel incremental ala scaffoldv4 untuk endpoint report, analytic, dan dashboard.';

    public function __construct(
        private readonly ModuleReadModelScaffoldGenerator $generator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $modeOption = strtolower(trim((string) $this->option('mode')));
            $table = trim((string) ($this->option('table') ?? ''));
            $route = trim((string) ($this->option('route') ?? ''));
            $folder = $this->parseFolderOption((string) ($this->option('folder') ?? ''));
            $file = $this->parseFileOption((string) ($this->option('file') ?? ''));

            if (! in_array($modeOption, ['auto', 'incremental', 'create-new'], true)) {
                $this->error('Option --mode harus bernilai auto, incremental, atau create-new.');

                return self::FAILURE;
            }

            if ($table === '') {
                $this->error('Option --table wajib diisi.');

                return self::FAILURE;
            }

            if ($route === '' || $this->parseRouteOption($route) === null) {
                $this->error('Option --route wajib berupa path route yang valid, mis. dashboard/statistik-mahasiswa.');

                return self::FAILURE;
            }

            if ($folder === null) {
                $this->error('Option --folder wajib berupa path folder yang valid, mis. Dashboard atau Dashboard/Charts.');

                return self::FAILURE;
            }

            if ($file === null) {
                $this->error('Option --file wajib berupa nama file/class yang valid, mis. Charts.');

                return self::FAILURE;
            }

            $result = $this->generator->generate(new ReadModelScaffoldOptions(
                module: (string) $this->argument('module'),
                table: $table,
                route: $route,
                folder: $folder,
                file: $file,
                mode: $modeOption,
                force: (bool) $this->option('force'),
                replace: (bool) $this->option('replace'),
                dryRun: (bool) $this->option('dry-run'),
                connection: $this->option('connection') !== null ? trim((string) $this->option('connection')) : null,
            ));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Readmodel scaffold generation completed.');
        $this->line(sprintf(' - written: %d', count($result->written)));
        $this->line(sprintf(' - updated: %d', count($result->updated)));
        $this->line(sprintf(' - skipped: %d', count($result->skipped)));
        $this->line(sprintf(' - planned: %d', count($result->planned)));

        foreach (array_slice($result->written, 0, 20) as $path) {
            $this->line('   [written] '.$path);
        }

        foreach (array_slice($result->updated, 0, 20) as $path) {
            $this->line('   [updated] '.$path);
        }

        foreach (array_slice($result->planned, 0, 20) as $path) {
            $this->line('   [planned] '.$path);
        }

        return self::SUCCESS;
    }

    private function parseRouteOption(string $value): ?string
    {
        $segments = preg_split('#/+?#', str_replace('\\', '/', trim($value))) ?: [];
        $normalized = [];

        foreach ($segments as $segment) {
            $segment = strtolower(trim($segment));

            if ($segment === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $segment) !== 1) {
                return null;
            }

            $normalized[] = $segment;
        }

        return $normalized === [] ? null : implode('/', $normalized);
    }

    private function parseFolderOption(string $value): ?string
    {
        $segments = preg_split('#/+?#', str_replace('\\', '/', trim($value))) ?: [];
        $normalized = [];

        foreach ($segments as $segment) {
            $segment = trim($segment);

            if ($segment === '' || preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $segment) !== 1) {
                return null;
            }

            $normalized[] = $segment;
        }

        return $normalized === [] ? null : implode('/', $normalized);
    }

    private function parseFileOption(string $value): ?string
    {
        $value = trim($value);

        if ($value === '' || preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $value) !== 1) {
            return null;
        }

        return $value;
    }
}
