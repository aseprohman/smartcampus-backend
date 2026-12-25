<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\Programmability\DatabaseObjectListGenerator;
use Illuminate\Console\Command;
use RuntimeException;

final class ListModuleDatabaseObjectsCommand extends Command
{
    protected $signature = 'core:module:db-objects:list
        {module : Nama modul, mis. Keuangan atau IAM}
        {--folder= : Folder namespace/path target seperti pada scaffold v3}
        {--connection= : Nama koneksi database PostgreSQL}
        {--schema=public : Nama schema PostgreSQL}
        {--only=function,procedure,trigger : Filter jenis object database}
        {--out= : Override direktori output daftar/manifest}
        {--force : Timpa file daftar dan manifest yang sudah ada}';

    protected $description = 'Baca object PostgreSQL non-Eloquent, urutkan berdasar dependency, lalu simpan daftar txt dan manifest json.';

    public function __construct(
        private readonly DatabaseObjectListGenerator $generator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $types = $this->parseTypes((string) $this->option('only'));
            $result = $this->generator->generate(
                module: (string) $this->argument('module'),
                folder: $this->option('folder') !== null ? (string) $this->option('folder') : null,
                connection: $this->option('connection') !== null ? trim((string) $this->option('connection')) : null,
                schema: trim((string) $this->option('schema')),
                types: $types,
                out: $this->option('out') !== null ? trim((string) $this->option('out')) : null,
                force: (bool) $this->option('force'),
            );
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Database object list generated.');
        $this->line(sprintf(' - objects: %d', count($result->manifest->objects)));
        $this->line(' - txt: '.$result->textPath);
        $this->line(' - json: '.$result->manifestPath);

        return self::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    private function parseTypes(string $value): array
    {
        $items = array_values(array_unique(array_filter(array_map(
            static fn (string $item): string => strtolower(trim($item)),
            explode(',', $value)
        ))));

        if ($items === []) {
            throw new RuntimeException('Option --only wajib berisi minimal satu tipe object database.');
        }

        foreach ($items as $item) {
            if (! in_array($item, ['function', 'procedure', 'trigger'], true)) {
                throw new RuntimeException('Option --only hanya mendukung function, procedure, trigger.');
            }
        }

        return $items;
    }
}
