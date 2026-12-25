<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Scaffolding\ModuleStatusActionScaffoldGenerator;
use App\Core\Application\Support\Scaffolding\StatusActionScaffoldOptions;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use RuntimeException;

final class GenerateModuleStatusActionScaffoldCommand extends Command
{
    protected $signature = 'core:module:scaffold-action
        {module : Nama modul, mis. PMB atau Akademik}
        {--table= : Tabel target existing scaffold}
        {--route= : Route path existing, mis. seting/jalur}
        {--folder= : Folder namespace/path existing, mis. Seting}
        {--parent= : Parent table atau foreign key untuk subresource}
        {--status= : Daftar status action, mis. approve,reject}
        {--connection= : Nama koneksi database untuk introspeksi schema}
        {--force : Ganti block yang sebelumnya dibuat command ini}
        {--dry-run : Tampilkan target perubahan tanpa menulis file}';

    protected $description = 'Tambahkan endpoint status action secara incremental ke entity hasil scaffold v4.';

    public function __construct(
        private readonly ModuleStatusActionScaffoldGenerator $generator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $table = trim((string) ($this->option('table') ?? ''));
        $statuses = $this->parseStatuses((string) ($this->option('status') ?? ''));
        $rawFolder = (string) ($this->option('folder') ?? '');
        $folder = trim($rawFolder) === '' ? null : $this->parseFolder($rawFolder);

        if ($table === '') {
            $this->error('Option --table wajib diisi.');

            return self::FAILURE;
        }

        if ($statuses === null || $statuses === []) {
            $this->error('Option --status wajib berisi slug status yang dipisahkan koma, mis. approve,reject.');

            return self::FAILURE;
        }

        if (trim($rawFolder) !== '' && $folder === null) {
            $this->error('Option --folder hanya boleh berisi segmen folder yang dipisahkan slash, mis. Seting atau Beasiswa/Rekap.');

            return self::FAILURE;
        }

        try {
            $result = $this->generator->generate(new StatusActionScaffoldOptions(
                module: (string) $this->argument('module'),
                table: $table,
                statuses: $statuses,
                route: $this->nullableOption('route'),
                folder: $folder,
                parent: $this->nullableOption('parent'),
                connection: $this->nullableOption('connection'),
                force: (bool) $this->option('force'),
                dryRun: (bool) $this->option('dry-run'),
            ));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Status action scaffold generation completed.');
        $this->line(sprintf(' - written: %d', count($result->written)));
        $this->line(sprintf(' - updated: %d', count($result->updated)));
        $this->line(sprintf(' - skipped: %d', count($result->skipped)));
        $this->line(sprintf(' - planned: %d', count($result->planned)));

        foreach ($result->written as $path) {
            $this->line('   [written] '.$path);
        }

        foreach ($result->updated as $path) {
            $this->line('   [updated] '.$path);
        }

        foreach ($result->planned as $path) {
            $this->line('   [planned] '.$path);
        }

        return self::SUCCESS;
    }

    /** @return array<int, string>|null */
    private function parseStatuses(string $value): ?array
    {
        $items = array_values(array_unique(array_filter(array_map(
            static fn (string $item): string => strtolower(trim($item)),
            explode(',', trim($value)),
        ))));

        foreach ($items as $item) {
            if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $item) !== 1) {
                return null;
            }
        }

        return $items;
    }

    private function parseFolder(string $value): ?string
    {
        $segments = preg_split('#/+?#', str_replace('\\', '/', trim($value))) ?: [];
        $normalized = [];

        foreach ($segments as $segment) {
            $slug = Str::kebab(trim($segment));

            if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
                return null;
            }

            $normalized[] = Str::studly($slug);
        }

        return $normalized === [] ? null : implode('/', $normalized);
    }

    private function nullableOption(string $name): ?string
    {
        $value = $this->option($name);

        return $value === null || trim((string) $value) === '' ? null : trim((string) $value);
    }
}
