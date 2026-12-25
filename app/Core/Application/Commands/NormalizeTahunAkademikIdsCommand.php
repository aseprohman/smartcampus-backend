<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\TahunAkademikNormalization\NormalizeTahunAkademikIdsOptions;
use App\Core\Application\Support\TahunAkademikNormalization\NormalizeTahunAkademikIdsService;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

final class NormalizeTahunAkademikIdsCommand extends Command
{
    protected $signature = 'core:data:normalize-tahun-akademik-ids
        {--dry-run : Hitung rencana normalisasi tanpa menulis ke database}
        {--force : Timpa isi mapping lama bila tabel mapping sudah terisi}
        {--rebuild-mapping : Kosongkan tabel mapping lalu tulis ulang hasil mapping terbaru}';

    protected $description = 'Normalisasi id m_tahun_akademik sesuai urutan tahun dan jenis semester, lalu simpan histori mapping.';

    public function __construct(
        private readonly NormalizeTahunAkademikIdsService $service,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $result = $this->service->execute(new NormalizeTahunAkademikIdsOptions(
                dryRun: (bool) $this->option('dry-run'),
                force: (bool) $this->option('force'),
                rebuildMapping: (bool) $this->option('rebuild-mapping'),
            ));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Normalize tahun akademik completed.');
        $this->line(sprintf(' - dry run: %s', $result->dryRun ? 'yes' : 'no'));
        $this->line(sprintf(' - source rows: %d', $result->sourceRows));
        $this->line(sprintf(' - unique logical periods: %d', $result->uniqueLogicalPeriods));
        $this->line(sprintf(' - duplicate groups: %d', $result->duplicateGroups));
        $this->line(sprintf(' - merged duplicate rows: %d', $result->mergedDuplicateRows));
        $this->line(sprintf(' - foreign key references: %d', count($result->foreignKeyReferences)));
        $this->line(sprintf(' - child rows repointed: %d', $result->repointedChildRows));
        $this->line(sprintf(' - mapping rows written: %d', $result->mappingRowsWritten));
        $this->line(sprintf(' - sequence value: %s', $result->sequenceValue === null ? '-' : (string) $result->sequenceValue));

        foreach ($result->foreignKeyReferences as $reference) {
            $this->line(sprintf('   [fk] %s.%s.%s', $reference['schema_name'], $reference['table_name'], $reference['column_name']));
        }

        foreach ($result->sampleMappings as $mapping) {
            $this->line(sprintf(
                '   [mapping] old=%d new=%d tahun=%d/%d jenis=%s merged_duplicate=%s',
                $mapping['id_tahun_akademik_old'],
                $mapping['id_tahun_akademik_new'],
                $mapping['tahun_1'],
                $mapping['tahun_2'],
                $mapping['jenis'],
                $mapping['is_merged_duplicate'] ? 'true' : 'false',
            ));
        }

        return self::SUCCESS;
    }
}
