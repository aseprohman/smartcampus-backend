<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Scaffolding\CrudScaffoldResetOptions;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldResetter;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use RuntimeException;

final class ResetModuleCrudScaffoldCommand extends Command
{
    protected $signature = 'core:module:reset
        {module : Nama modul, mis. IAM atau Akademik}
        {--table= : Tabel target scaffold}
        {--route= : Route target scaffold, mis. wilayah/provinsi/kota}
        {--folder= : Override folder target scaffold. Kosong berarti reset artefak root modul}
        {--parent= : Parent table atau foreign key untuk validasi metadata subresource}
        {--connection= : Nama koneksi database untuk introspeksi schema}
        {--force : Izinkan reset saat ada mismatch ringan}
        {--dry-run : Tampilkan target reset tanpa menghapus file}';

    protected $description = 'Reset artefak scaffold v3 per module, table, folder, dan route.';

    public function __construct(
        private readonly ModuleCrudScaffoldResetter $resetter,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $table = trim((string) ($this->option('table') ?? ''));
            $route = trim((string) ($this->option('route') ?? ''));
            $rawFolder = (string) ($this->option('folder') ?? '');
            $folder = trim($rawFolder) === '' ? null : $this->parseFolderOption($rawFolder);

            if ($table === '') {
                $this->error('Option --table wajib diisi.');

                return self::FAILURE;
            }

            if ($route === '') {
                $this->error('Option --route wajib diisi.');

                return self::FAILURE;
            }

            if (trim($rawFolder) !== '' && $folder === null) {
                $this->error('Option --folder hanya boleh berisi segmen folder yang dipisahkan slash, mis. Wilayah atau Beasiswa/Rekap.');

                return self::FAILURE;
            }

            $result = $this->resetter->reset(new CrudScaffoldResetOptions(
                module: (string) $this->argument('module'),
                table: $table,
                route: $route,
                folder: $folder,
                parent: $this->option('parent') !== null ? trim((string) $this->option('parent')) : null,
                dryRun: (bool) $this->option('dry-run'),
                force: (bool) $this->option('force'),
                connection: $this->option('connection') !== null ? trim((string) $this->option('connection')) : null,
            ));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Scaffold reset completed.');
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

    private function parseFolderOption(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        $segments = preg_split('#/+?#', str_replace('\\', '/', $value)) ?: [];
        $normalized = [];

        foreach ($segments as $segment) {
            $segment = trim($segment);

            if ($segment === '') {
                return null;
            }

            $slug = Str::kebab($segment);

            if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
                return null;
            }

            $normalized[] = Str::studly($slug);
        }

        return implode('/', $normalized);
    }
}
