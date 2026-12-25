<?php

namespace App\Core\Application\Support\DataCopy;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use RuntimeException;

final readonly class CopyMahasiswaService
{
    private const DOSEN_PLACEHOLDER_STATUS_ID = -30001;
    private const DOSEN_PLACEHOLDER_IKATAN_ID = -30002;
    private const DOSEN_PLACEHOLDER_BIODATA_ID = -30003;

    private const MASTER_TABLES = [
        'm_status_mahasiswa',
        'm_ref_data',
        'pmb_sekolah',
        'mahasiswa_kelas',
        'm_perguruan_tinggi',
        'm_prodi',
        'm_prodi_all',
        'm_jenis_pembiayaan',
    ];

    private const HELPER_TABLES = [
        'm_status_dosen_staf',
        'm_ikatan_kerja',
        'm_pangkat_golongan',
        'm_jabatan',
        'm_unit_kerja',
        'm_jenis_aktivitas',
        'm_matkul_sifat',
        'm_matkul_kelompok',
        'm_kurikulum_jenis',
    ];

    public function __construct(
        private MahasiswaSyncSourceGatewayInterface $sourceGateway,
        private MahasiswaSyncTargetRepositoryInterface $targetRepository,
        private TransactionManagerInterface $transactions,
    ) {}

    public function execute(CopyMahasiswaOptions $options): CopyMahasiswaResult
    {
        $result = new CopyMahasiswaResult();

        $process = function () use ($options, $result): void {
            $tahunMappings = $this->targetRepository->getTahunMappingByLogicalKey();

            if ($tahunMappings === []) {
                throw new RuntimeException('Target public.m_tahun_mapping harus terisi sebelum sync mahasiswa dijalankan.');
            }

            foreach (self::MASTER_TABLES as $table) {
                $this->syncIdenticalTable($table, $options, $result);
            }

            $programKuliahMappings = $this->syncProgramKuliah($options, $result, $tahunMappings);
            $this->syncJalurPendaftaran($options, $result);
            $this->syncMahasiswa($options, $result, $tahunMappings, $programKuliahMappings);
            $this->syncChildTable('mahasiswa_rekap_studi', $options, $result, $tahunMappings, $programKuliahMappings);
            $this->syncChildTable('krs_mahasiswa', $options, $result, $tahunMappings, $programKuliahMappings);
            $this->syncChildTable('pmb_calon', $options, $result, $tahunMappings, $programKuliahMappings);

            foreach (self::HELPER_TABLES as $table) {
                $this->syncIdenticalTable($table, $options, $result);
            }

            $this->syncHrBiodata($options, $result);
            $this->syncDosenPlaceholders($options, $result);
            $this->syncMataKuliah($options, $result);
            $this->syncDosenStaff($options, $result);
            $this->syncMahasiswaAktivitas($options, $result, $tahunMappings);
            $this->syncChildTable('mahasiswa_konversi', $options, $result, $tahunMappings, $programKuliahMappings);
            $this->syncChildTable('mahasiswa_aktivitas_personel', $options, $result, $tahunMappings, $programKuliahMappings);
            $this->syncJadwalKelasMatkul($options, $result, $tahunMappings, $programKuliahMappings);
            $this->syncKrsMahasiswaMatkul($options, $result);
            $this->syncChildTable('mahasiswa_konversi_nilai', $options, $result, $tahunMappings, $programKuliahMappings);
            $this->syncChildTable('mahasiswa_nilai_matkul', $options, $result, $tahunMappings, $programKuliahMappings);

            if (! $options->dryRun) {
                foreach (array_keys($result->tableStats) as $table) {
                    $result->setSequenceValue($table, $this->targetRepository->resetSequence($table));
                }
            }
        };

        if ($options->dryRun) {
            $process();

            return $result;
        }

        $this->transactions->run($process);

        return $result;
    }

    /**
     * @param array<string, int> $tahunMappings
     * @return array<int, int>
     */
    private function syncProgramKuliah(CopyMahasiswaOptions $options, CopyMahasiswaResult $result, array $tahunMappings): array
    {
        $table = 'program_kuliah';
        $sourceColumns = array_keys($this->sourceGateway->getColumnMetadata($table, $options));
        $targetColumns = array_keys($this->targetRepository->getColumnMetadata($table));
        $columns = array_values(array_intersect($sourceColumns, $targetColumns));
        $result->addSourceRows($table, $this->sourceGateway->countRows($table, $options));
        $sourceIdToLogicalKey = [];
        $buffer = [];

        foreach ($this->sourceGateway->iterateRows($table, $options) as $row) {
            $payload = [];

            foreach ($columns as $column) {
                $payload[$column] = $row[$column] ?? null;
            }

            $payload['id_tahun_akademik_source'] = $row['id_tahun_akademik'] ?? null;
            $payload['source_id'] = (int) ($row['id'] ?? 0);
            $buffer[] = $payload;

            if (count($buffer) >= $options->chunk) {
                $this->flushProgramKuliahRows($buffer, $options, $result, $tahunMappings, $sourceIdToLogicalKey);
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->flushProgramKuliahRows($buffer, $options, $result, $tahunMappings, $sourceIdToLogicalKey);
        }

        $targetByLogicalKey = $this->targetRepository->programKuliahIdsByLogicalKey();
        $mapped = [];

        foreach ($sourceIdToLogicalKey as $sourceId => $logicalKey) {
            if (isset($targetByLogicalKey[$logicalKey])) {
                $mapped[$sourceId] = $targetByLogicalKey[$logicalKey];
            }
        }

        return $mapped;
    }

    private function syncIdenticalTable(string $table, CopyMahasiswaOptions $options, CopyMahasiswaResult $result): void
    {
        $sourceColumns = array_keys($this->sourceGateway->getColumnMetadata($table, $options));
        $targetColumns = array_keys($this->targetRepository->getColumnMetadata($table));
        $columns = array_values(array_intersect($sourceColumns, $targetColumns));
        $result->addSourceRows($table, $this->sourceGateway->countRows($table, $options));

        $buffer = [];

        foreach ($this->sourceGateway->iterateRows($table, $options) as $row) {
            $payload = [];

            foreach ($columns as $column) {
                $payload[$column] = $row[$column] ?? null;
            }

            $buffer[] = $payload;

            if (count($buffer) >= $options->chunk) {
                $this->flushTableRows($table, $buffer, $options, $result);
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->flushTableRows($table, $buffer, $options, $result);
        }
    }

    private function syncJalurPendaftaran(CopyMahasiswaOptions $options, CopyMahasiswaResult $result): void
    {
        $table = 'm_jalur_pendaftaran';
        $result->addSourceRows($table, $this->sourceGateway->countRows('pmb_jalur', $options));
        $buffer = [];

        foreach ($this->sourceGateway->iterateRows('pmb_jalur', $options) as $row) {
            $buffer[] = [
                'id' => (int) $row['id'],
                'jalur_registrasi' => $row['jalur_pmb'] ?? null,
                'keterangan' => $row['keterangan'] ?? null,
                'info' => $row['info'] ?? null,
                'is_active' => $row['is_active'] ?? null,
                'created_at' => $row['created_at'] ?? null,
                'updated_at' => $row['updated_at'] ?? null,
                'deleted_at' => $row['deleted_at'] ?? null,
                'id_feeder' => $row['id_feeder'] ?? null,
            ];

            if (count($buffer) >= $options->chunk) {
                $this->flushTableRows($table, $buffer, $options, $result);
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->flushTableRows($table, $buffer, $options, $result);
        }
    }

    /**
     * @param array<string, int> $tahunMappings
     */
    private function syncMahasiswa(CopyMahasiswaOptions $options, CopyMahasiswaResult $result, array $tahunMappings, array $programKuliahMappings): void
    {
        $table = 'mahasiswa';
        $sourceColumns = array_keys($this->sourceGateway->getColumnMetadata('mahasiswa', $options));
        $targetMetadata = $this->targetRepository->getColumnMetadata($table);
        $targetColumns = array_keys($targetMetadata);
        $columns = array_values(array_intersect($sourceColumns, $targetColumns));
        $result->addSourceRows($table, $this->sourceGateway->countRows('mahasiswa', $options));
        $buffer = [];

        foreach ($this->sourceGateway->iterateRows('mahasiswa', $options) as $row) {
            $payload = [];

            foreach ($columns as $column) {
                $payload[$column] = $row[$column] ?? null;
            }

            $payload['nim'] = isset($payload['nim']) ? trim((string) $payload['nim']) : null;
            $payload['nisn'] = isset($payload['nisn']) && $payload['nisn'] !== null
                ? trim((string) $payload['nisn'])
                : '';
            $payload['id_program_kuliah'] = isset($row['id_program_kuliah'])
                ? ($programKuliahMappings[(int) $row['id_program_kuliah']] ?? null)
                : null;
            $payload['id_jalur_pendaftaran'] = $row['id_pmb_jalur'] ?? null;
            $payload['id_periode_masuk_source'] = $row['id_periode_masuk'] ?? null;
            $payload['id_periode_keluar_source'] = $row['id_periode_keluar'] ?? null;
            $payload['is_active'] = ($row['deleted_at'] ?? null) === null;

            if (! $this->passesRequiredMahasiswaFields($payload)) {
                $result->addSkippedRow($table, 'required_field_missing', $row);
                continue;
            }

            $buffer[] = $payload;

            if (count($buffer) >= $options->chunk) {
                $this->applyMahasiswaTahunMappings($buffer, $options, $tahunMappings);
                $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForMahasiswa());
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->applyMahasiswaTahunMappings($buffer, $options, $tahunMappings);
            $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForMahasiswa());
        }
    }

    private function syncMataKuliah(CopyMahasiswaOptions $options, CopyMahasiswaResult $result): void
    {
        $table = 'm_matkul';
        $sourceColumns = array_keys($this->sourceGateway->getColumnMetadata($table, $options));
        $targetMetadata = $this->targetRepository->getColumnMetadata($table);
        $columns = array_values(array_intersect($sourceColumns, array_keys($targetMetadata)));
        $result->addSourceRows($table, $this->sourceGateway->countRows($table, $options));
        $buffer = [];

        foreach ($this->sourceGateway->iterateRows($table, $options) as $row) {
            $payload = [];

            foreach ($columns as $column) {
                $payload[$column] = $row[$column] ?? null;
            }

            $buffer[] = $payload;

            if (count($buffer) >= $options->chunk) {
                $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForMatkul());
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForMatkul());
        }
    }

    private function syncHrBiodata(CopyMahasiswaOptions $options, CopyMahasiswaResult $result): void
    {
        $table = 'hr_biodata';
        $sourceColumns = array_keys($this->sourceGateway->getColumnMetadata($table, $options));
        $targetMetadata = $this->targetRepository->getColumnMetadata($table);
        $columns = array_values(array_intersect($sourceColumns, array_keys($targetMetadata)));
        $result->addSourceRows($table, $this->sourceGateway->countRows($table, $options));
        $buffer = [];

        foreach ($this->sourceGateway->iterateRows($table, $options) as $row) {
            $payload = [];

            foreach ($columns as $column) {
                $payload[$column] = $row[$column] ?? null;
            }

            $payload['gender'] = isset($payload['gender']) && trim((string) $payload['gender']) !== ''
                ? $payload['gender']
                : 'L';
            $buffer[] = $payload;

            if (count($buffer) >= $options->chunk) {
                $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForHrBiodata());
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForHrBiodata());
        }
    }

    private function syncDosenStaff(CopyMahasiswaOptions $options, CopyMahasiswaResult $result): void
    {
        $table = 'dosen_staff';
        $sourceColumns = array_keys($this->sourceGateway->getColumnMetadata($table, $options));
        $targetMetadata = $this->targetRepository->getColumnMetadata($table);
        $columns = array_values(array_intersect($sourceColumns, array_keys($targetMetadata)));
        $result->addSourceRows($table, $this->sourceGateway->countRows($table, $options));
        $buffer = [];

        foreach ($this->sourceGateway->iterateRows($table, $options) as $row) {
            $payload = [];

            foreach ($columns as $column) {
                $payload[$column] = $row[$column] ?? null;
            }

            $payload['id_status_dosen_staf'] = $payload['id_status_dosen_staf'] ?? self::DOSEN_PLACEHOLDER_STATUS_ID;
            $payload['id_ikatan_kerja'] = $payload['id_ikatan_kerja'] ?? self::DOSEN_PLACEHOLDER_IKATAN_ID;
            $payload['id_hr_biodata'] = $payload['id_hr_biodata'] ?? self::DOSEN_PLACEHOLDER_BIODATA_ID;
            $buffer[] = $payload;

            if (count($buffer) >= $options->chunk) {
                $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForDosenStaff());
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForDosenStaff());
        }
    }

    /**
     * @param array<string, int> $tahunMappings
     */
    private function syncMahasiswaAktivitas(CopyMahasiswaOptions $options, CopyMahasiswaResult $result, array $tahunMappings): void
    {
        $table = 'mahasiswa_aktivitas';
        $sourceColumns = array_keys($this->sourceGateway->getColumnMetadata($table, $options));
        $targetMetadata = $this->targetRepository->getColumnMetadata($table);
        $columns = array_values(array_intersect($sourceColumns, array_keys($targetMetadata)));
        $result->addSourceRows($table, $this->sourceGateway->countRows($table, $options));
        $buffer = [];

        foreach ($this->sourceGateway->iterateRows($table, $options) as $row) {
            $payload = [];

            foreach ($columns as $column) {
                $payload[$column] = $row[$column] ?? null;
            }

            $payload['id_tahun_akademik_source'] = $row['id_tahun_akademik'] ?? null;
            $buffer[] = $payload;

            if (count($buffer) >= $options->chunk) {
                $this->applyTahunAkademikMappings($buffer, 'id_tahun_akademik_source', 'id_tahun_akademik', $options, $tahunMappings);
                $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForMahasiswaAktivitas());
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->applyTahunAkademikMappings($buffer, 'id_tahun_akademik_source', 'id_tahun_akademik', $options, $tahunMappings);
            $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForMahasiswaAktivitas());
        }
    }

    /**
     * @param array<string, int> $tahunMappings
     */
    private function syncJadwalKelasMatkul(CopyMahasiswaOptions $options, CopyMahasiswaResult $result, array $tahunMappings, array $programKuliahMappings): void
    {
        $table = 'jadwal_kelas_matkul';
        $sourceColumns = array_keys($this->sourceGateway->getColumnMetadata($table, $options));
        $targetMetadata = $this->targetRepository->getColumnMetadata($table);
        $columns = array_values(array_intersect($sourceColumns, array_keys($targetMetadata)));
        $result->addSourceRows($table, $this->sourceGateway->countRows($table, $options));
        $buffer = [];

        foreach ($this->sourceGateway->iterateRows($table, $options) as $row) {
            $payload = [];

            foreach ($columns as $column) {
                $payload[$column] = $row[$column] ?? null;
            }

            $payload['id_program_kuliah'] = isset($row['id_program_kuliah'])
                ? ($programKuliahMappings[(int) $row['id_program_kuliah']] ?? null)
                : null;
            $payload['id_tahun_akademik_source'] = $row['id_tahun_akademik'] ?? null;
            $buffer[] = $payload;

            if (count($buffer) >= $options->chunk) {
                $this->applyTahunAkademikMappings($buffer, 'id_tahun_akademik_source', 'id_tahun_akademik', $options, $tahunMappings);
                $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForJadwalKelasMatkul());
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->applyTahunAkademikMappings($buffer, 'id_tahun_akademik_source', 'id_tahun_akademik', $options, $tahunMappings);
            $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForJadwalKelasMatkul());
        }
    }

    private function syncKrsMahasiswaMatkul(CopyMahasiswaOptions $options, CopyMahasiswaResult $result): void
    {
        $table = 'krs_mahasiswa_matkul';
        $sourceColumns = array_keys($this->sourceGateway->getColumnMetadata($table, $options));
        $targetMetadata = $this->targetRepository->getColumnMetadata($table);
        $columns = array_values(array_intersect($sourceColumns, array_keys($targetMetadata)));
        $result->addSourceRows($table, $this->sourceGateway->countRows($table, $options));
        $buffer = [];

        foreach ($this->sourceGateway->iterateRows($table, $options) as $row) {
            $payload = [];

            foreach ($columns as $column) {
                $payload[$column] = $row[$column] ?? null;
            }

            $payload['notes'] = $row['notes_pa'] ?? null;
            $buffer[] = $payload;

            if (count($buffer) >= $options->chunk) {
                $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForKrsMahasiswaMatkul());
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForKrsMahasiswaMatkul());
        }
    }

    /**
     * @param array<string, int> $tahunMappings
     */
    private function syncChildTable(string $table, CopyMahasiswaOptions $options, CopyMahasiswaResult $result, array $tahunMappings, array $programKuliahMappings): void
    {
        $sourceColumns = array_keys($this->sourceGateway->getColumnMetadata($table, $options));
        $targetMetadata = $this->targetRepository->getColumnMetadata($table);
        $targetColumns = array_keys($targetMetadata);
        $columns = array_values(array_intersect($sourceColumns, $targetColumns));
        $result->addSourceRows($table, $this->sourceGateway->countRows($table, $options));
        $buffer = [];

        foreach ($this->sourceGateway->iterateRows($table, $options) as $row) {
            $payload = [];

            foreach ($columns as $column) {
                $payload[$column] = $row[$column] ?? null;
            }

            if ($table === 'pmb_calon') {
                $payload['id_jalur_pendaftaran'] = $row['id_pmb_jalur'] ?? null;
                $payload['id_periode_masuk_source'] = $row['id_periode_masuk'] ?? null;
                $payload['id_program_kuliah'] = isset($row['id_program_kuliah'])
                    ? ($programKuliahMappings[(int) $row['id_program_kuliah']] ?? null)
                    : null;
            }

            if ($table === 'mahasiswa_konversi_nilai') {
                $payload['id_tahun_akademik_source'] = $row['id_tahun_akademik'] ?? null;
            }

            if (in_array($table, ['krs_mahasiswa', 'mahasiswa_nilai_matkul', 'mahasiswa_rekap_studi'], true)) {
                $payload['id_tahun_akademik_source'] = $row['id_tahun_akademik'] ?? null;
            }

            $buffer[] = $payload;

            if (count($buffer) >= $options->chunk) {
                $this->applyChildMappings($table, $buffer, $options, $tahunMappings, $result);
                $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForChild($table));
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->applyChildMappings($table, $buffer, $options, $tahunMappings, $result);
            $this->flushValidatedTableRows($table, $buffer, $options, $result, $targetMetadata, $this->foreignKeyMapForChild($table));
        }
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function flushTableRows(string $table, array $rows, CopyMahasiswaOptions $options, CopyMahasiswaResult $result): void
    {
        if (! $options->dryRun) {
            $result->addUpsertedRows($table, $this->targetRepository->upsertRows($table, $rows));

            return;
        }

        $result->addUpsertedRows($table, count($rows));
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array<string, array{nullable:bool}> $targetMetadata
     * @param array<string, string> $foreignKeyMap
     */
    private function flushValidatedTableRows(
        string $table,
        array $rows,
        CopyMahasiswaOptions $options,
        CopyMahasiswaResult $result,
        array $targetMetadata,
        array $foreignKeyMap,
    ): void {
        $dependencyIdsByTable = [];

        foreach ($rows as $row) {
            foreach ($foreignKeyMap as $column => $dependencyTable) {
                $value = $row[$column] ?? null;

                if ($value !== null) {
                    $dependencyIdsByTable[$dependencyTable][] = $value;
                }
            }
        }

        $existingByTable = [];

        foreach ($dependencyIdsByTable as $dependencyTable => $ids) {
            $existingByTable[$dependencyTable] = $this->targetRepository->existingIds($dependencyTable, array_values(array_unique($ids)));
        }

        $validRows = [];

        foreach ($rows as $row) {
            if (! $this->passesTargetNullability($row, $targetMetadata)) {
                $result->addSkippedRow($table, 'required_field_missing', $row);
                continue;
            }

            foreach ($foreignKeyMap as $column => $dependencyTable) {
                $value = $row[$column] ?? null;

                if ($value === null) {
                    continue;
                }

                if (! isset($existingByTable[$dependencyTable][$value])) {
                    $isNullable = $targetMetadata[$column]['nullable'] ?? true;

                    if ($isNullable) {
                        $row[$column] = null;
                        continue;
                    }

                    $result->addSkippedRow($table, $dependencyTable . '_missing', $row);
                    continue 2;
                }
            }

            $validRows[] = $row;
        }

        if ($table === 'pmb_calon') {
            $this->flushPmbCalonRows($validRows, $options, $result);

            return;
        }

        $this->flushTableRows($table, $validRows, $options, $result);
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, array{nullable:bool}> $targetMetadata
     */
    private function passesTargetNullability(array $row, array $targetMetadata): bool
    {
        foreach ($targetMetadata as $column => $metadata) {
            if (($metadata['nullable'] ?? true) === true) {
                continue;
            }

            if (! array_key_exists($column, $row) || $row[$column] === null || $row[$column] === '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function passesRequiredMahasiswaFields(array $payload): bool
    {
        foreach (['nim', 'id_program_kuliah', 'id_status_mahasiswa', 'id_prodi'] as $field) {
            if (! isset($payload[$field]) || $payload[$field] === '' || $payload[$field] === null) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, int> $tahunMappings
     */
    private function mapTahunRows(array $sourceIds, CopyMahasiswaOptions $options, array $tahunMappings): array
    {
        $sourceIds = array_values(array_unique(array_map(
            static fn (mixed $id): int => (int) $id,
            array_filter($sourceIds, static fn (mixed $id): bool => $id !== null && $id !== '')
        )));

        if ($sourceIds === []) {
            return [];
        }

        $tahunRows = $this->sourceGateway->getTahunAkademikRowsByIds($sourceIds, $options);
        $mapped = [];

        foreach ($tahunRows as $sourceId => $tahunRow) {
            $jenis = match (true) {
                ($tahunRow['is_ganjil'] ?? false) === true && ($tahunRow['is_genap'] ?? false) === false => 'GANJIL',
                ($tahunRow['is_genap'] ?? false) === true && ($tahunRow['is_ganjil'] ?? false) === false => 'GENAP',
                default => null,
            };

            if ($jenis === null) {
                $mapped[(int) $sourceId] = null;
                continue;
            }

            $key = sprintf('%d|%d|%s', $tahunRow['tahun_1'], $tahunRow['tahun_2'], $jenis);
            $mapped[(int) $sourceId] = $tahunMappings[$key] ?? null;
        }

        return $mapped;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array<string, int> $tahunMappings
     */
    private function applyMahasiswaTahunMappings(array &$rows, CopyMahasiswaOptions $options, array $tahunMappings): void
    {
        $mapped = $this->mapTahunRows(array_merge(
            array_column($rows, 'id_periode_masuk_source'),
            array_column($rows, 'id_periode_keluar_source'),
        ), $options, $tahunMappings);

        foreach ($rows as &$row) {
            $masukSource = $row['id_periode_masuk_source'] ?? null;
            $keluarSource = $row['id_periode_keluar_source'] ?? null;
            $row['id_periode_masuk'] = $masukSource !== null && $masukSource !== '' ? ($mapped[(int) $masukSource] ?? null) : null;
            $row['id_periode_keluar'] = $keluarSource !== null && $keluarSource !== '' ? ($mapped[(int) $keluarSource] ?? null) : null;
            unset($row['id_periode_masuk_source'], $row['id_periode_keluar_source']);
        }
        unset($row);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array<string, int> $tahunMappings
     */
    private function applyTahunAkademikMappings(
        array &$rows,
        string $sourceColumn,
        string $targetColumn,
        CopyMahasiswaOptions $options,
        array $tahunMappings,
    ): void {
        $mapped = $this->mapTahunRows(array_column($rows, $sourceColumn), $options, $tahunMappings);

        foreach ($rows as &$row) {
            $sourceId = $row[$sourceColumn] ?? null;
            $row[$targetColumn] = $sourceId !== null && $sourceId !== '' ? ($mapped[(int) $sourceId] ?? null) : null;
            unset($row[$sourceColumn]);
        }
        unset($row);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array<string, int> $tahunMappings
     */
    private function applyChildMappings(
        string $table,
        array &$rows,
        CopyMahasiswaOptions $options,
        array $tahunMappings,
        CopyMahasiswaResult $result,
    ): void {
        $mappedTahun = $this->mapTahunRows(array_merge(
            array_column($rows, 'id_tahun_akademik_source'),
            array_column($rows, 'id_periode_masuk_source'),
        ), $options, $tahunMappings);

        $mahasiswaIds = $table === 'krs_mahasiswa'
            ? array_values(array_unique(array_map(
                static fn (mixed $id): int => (int) $id,
                array_filter(array_column($rows, 'id_mahasiswa'), static fn (mixed $id): bool => $id !== null && $id !== '')
            )))
            : [];
        $mahasiswaProdiByIds = $table === 'krs_mahasiswa'
            ? $this->targetRepository->mahasiswaProdiByIds($mahasiswaIds)
            : [];

        $filteredRows = [];

        foreach ($rows as $row) {
            if (array_key_exists('id_tahun_akademik_source', $row)) {
                $sourceId = $row['id_tahun_akademik_source'];
                $row['id_tahun_akademik'] = $sourceId !== null && $sourceId !== '' ? ($mappedTahun[(int) $sourceId] ?? null) : null;
                unset($row['id_tahun_akademik_source']);
            }

            if (array_key_exists('id_periode_masuk_source', $row)) {
                $sourceId = $row['id_periode_masuk_source'];
                $row['id_periode_masuk'] = $sourceId !== null && $sourceId !== '' ? ($mappedTahun[(int) $sourceId] ?? null) : null;
                unset($row['id_periode_masuk_source']);
            }

            if ($table === 'krs_mahasiswa') {
                $mahasiswaId = isset($row['id_mahasiswa']) ? (int) $row['id_mahasiswa'] : null;

                if ($mahasiswaId === null) {
                    $result->addSkippedRow($table, 'mahasiswa_missing', $row);
                    continue;
                }

                $idProdi = $mahasiswaProdiByIds[$mahasiswaId] ?? null;

                if ($idProdi === null) {
                    $result->addSkippedRow($table, 'mahasiswa_prodi_missing', $row);
                    continue;
                }

                $row['id_prodi'] = $idProdi;
            }

            $filteredRows[] = $row;
        }

        $rows = $filteredRows;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array<string, int> $tahunMappings
     * @param array<int, string> $sourceIdToLogicalKey
     */
    private function flushProgramKuliahRows(
        array $rows,
        CopyMahasiswaOptions $options,
        CopyMahasiswaResult $result,
        array $tahunMappings,
        array &$sourceIdToLogicalKey,
    ): void {
        $mappedTahun = $this->mapTahunRows(array_column($rows, 'id_tahun_akademik_source'), $options, $tahunMappings);
        $validRows = [];

        foreach ($rows as $row) {
            $sourceId = (int) ($row['source_id'] ?? 0);
            $tahunSource = $row['id_tahun_akademik_source'] ?? null;
            $row['id_tahun_akademik'] = $tahunSource !== null && $tahunSource !== '' ? ($mappedTahun[(int) $tahunSource] ?? null) : null;
            unset($row['id_tahun_akademik_source'], $row['source_id']);

            if (
                ! isset($row['id_prodi'], $row['id_prodi_kelas'], $row['id_tahun_akademik'])
                || $row['id_prodi'] === null
                || $row['id_prodi_kelas'] === null
                || $row['id_tahun_akademik'] === null
            ) {
                $result->addSkippedRow('program_kuliah', 'required_field_missing', ['id' => $sourceId]);
                continue;
            }

            $sourceIdToLogicalKey[$sourceId] = $this->programKuliahLogicalKey(
                (int) $row['id_prodi'],
                (int) $row['id_tahun_akademik'],
                (int) $row['id_prodi_kelas'],
            );
            $validRows[] = $row;
        }

        if ($validRows === []) {
            return;
        }

        if (! $options->dryRun) {
            $result->addUpsertedRows('program_kuliah', $this->targetRepository->syncProgramKuliahRows($validRows));

            return;
        }

        $result->addUpsertedRows('program_kuliah', count($validRows));
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function flushPmbCalonRows(array $rows, CopyMahasiswaOptions $options, CopyMahasiswaResult $result): void
    {
        if ($rows === []) {
            return;
        }

        $rowsWithNomor = [];
        $rowsWithoutNomor = [];

        foreach ($rows as $row) {
            $nomor = isset($row['nomor']) ? trim((string) $row['nomor']) : '';

            if ($nomor === '') {
                $rowsWithoutNomor[] = $row;
                continue;
            }

            $row['nomor'] = $nomor;
            $rowsWithNomor[] = $row;
        }

        if ($options->dryRun) {
            $result->addUpsertedRows('pmb_calon', count($rows));

            return;
        }

        if ($rowsWithNomor !== []) {
            $result->addUpsertedRows('pmb_calon', $this->targetRepository->syncRowsByNaturalKey(
                'pmb_calon',
                $rowsWithNomor,
                ['nomor'],
            ));
        }

        if ($rowsWithoutNomor !== []) {
            $result->addUpsertedRows('pmb_calon', $this->targetRepository->upsertRows('pmb_calon', $rowsWithoutNomor));
        }
    }

    private function syncDosenPlaceholders(CopyMahasiswaOptions $options, CopyMahasiswaResult $result): void
    {
        $rows = [
            'm_status_dosen_staf' => [[
                'id' => self::DOSEN_PLACEHOLDER_STATUS_ID,
                'status' => 'Unknown Status Dosen',
                'is_dosen' => true,
                'keterangan' => 'Placeholder generated by copy-mahasiswa sync',
            ]],
            'm_ikatan_kerja' => [[
                'id' => self::DOSEN_PLACEHOLDER_IKATAN_ID,
                'ikatan_kerja' => 'Unknown Ikatan Kerja',
            ]],
            'hr_biodata' => [[
                'id' => self::DOSEN_PLACEHOLDER_BIODATA_ID,
                'nama_lengkap' => 'Unknown Biodata',
                'tempat_lahir' => 'Unknown',
                'gender' => 'L',
                'nomor_identitas' => 'UNKNOWN-BIODATA',
            ]],
        ];

        foreach ($rows as $table => $tableRows) {
            $this->flushTableRows($table, $tableRows, $options, $result);
        }
    }

    /**
     * @return array<string, string>
     */
    private function foreignKeyMapForMahasiswa(): array
    {
        return [
            'id_program_kuliah' => 'program_kuliah',
            'id_status_mahasiswa' => 'm_status_mahasiswa',
            'id_ref_jenis_pendaftaran' => 'm_ref_data',
            'id_jalur_pendaftaran' => 'm_jalur_pendaftaran',
            'id_ref_jenis_pj' => 'm_ref_data',
            'id_pmb_sekolah' => 'pmb_sekolah',
            'id_mahasiswa_kelas' => 'mahasiswa_kelas',
            'id_dosen_wali' => 'dosen_staff',
            'id_periode_masuk' => 'm_tahun_akademik',
            'id_periode_keluar' => 'm_tahun_akademik',
            'id_perguruan_tinggi_asal' => 'm_perguruan_tinggi',
            'id_prodi_asal' => 'm_prodi_all',
            'id_jenis_pembiayaan' => 'm_jenis_pembiayaan',
            'id_prodi' => 'm_prodi',
            'id_jenis_keluar' => 'm_status_mahasiswa',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function foreignKeyMapForMatkul(): array
    {
        return [
            'id_matkul_sifat' => 'm_matkul_sifat',
            'id_matkul_kelompok' => 'm_matkul_kelompok',
            'id_kurikulum_jenis' => 'm_kurikulum_jenis',
            'id_prodi' => 'm_prodi',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function foreignKeyMapForHrBiodata(): array
    {
        return [
            'id_ref_agama' => 'm_ref_data',
            'id_ref_marital' => 'm_ref_data',
            'id_ref_jenis_identitas' => 'm_ref_data',
            'id_ref_jenis_tinggal' => 'm_ref_data',
            'id_ref_transportasi' => 'm_ref_data',
            'id_hr_jenis' => 'hr_jenis',
            'id_kecamatan' => 'm_kecamatan',
            'id_kota' => 'm_kota',
            'id_negara' => 'm_negara',
            'id_photo' => 'file',
            'id_provinsi' => 'm_provinsi',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function foreignKeyMapForDosenStaff(): array
    {
        return [
            'id_status_dosen_staf' => 'm_status_dosen_staf',
            'id_ikatan_kerja' => 'm_ikatan_kerja',
            'id_pangkat_golongan' => 'm_pangkat_golongan',
            'id_jabatan_fungsional' => 'm_jabatan',
            'id_jabatan_struktural' => 'm_jabatan',
            'id_hr_biodata' => 'hr_biodata',
            'id_unit_kerja' => 'm_unit_kerja',
            'id_pekerjaan_pasangan' => 'm_ref_data',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function foreignKeyMapForMahasiswaAktivitas(): array
    {
        return [
            'id_jenis_aktivitas' => 'm_jenis_aktivitas',
            'id_prodi' => 'm_prodi',
            'id_tahun_akademik' => 'm_tahun_akademik',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function foreignKeyMapForJadwalKelasMatkul(): array
    {
        return [
            'id_program_kuliah' => 'program_kuliah',
            'id_prodi' => 'm_prodi',
            'id_prodi_kelas' => 'm_prodi_kelas',
            'id_tahun_akademik' => 'm_tahun_akademik',
            'id_matkul' => 'm_matkul',
            'id_hari' => 'm_hari',
            'id_ruangan' => 'm_ruangan',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function foreignKeyMapForKrsMahasiswaMatkul(): array
    {
        return [
            'id_krs_mahasiswa' => 'krs_mahasiswa',
            'id_matkul' => 'm_matkul',
            'id_jadwal_kelas_matkul' => 'jadwal_kelas_matkul',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function foreignKeyMapForChild(string $table): array
    {
        return match ($table) {
            'mahasiswa_aktivitas_personel' => [
                'id_mahasiswa' => 'mahasiswa',
                'id_mahasiswa_aktivitas' => 'mahasiswa_aktivitas',
            ],
            'mahasiswa_nilai_matkul' => [
                'id_mahasiswa' => 'mahasiswa',
                'id_tahun_akademik' => 'm_tahun_akademik',
                'id_matkul' => 'm_matkul',
                'id_krs_mahasiswa_matkul' => 'krs_mahasiswa_matkul',
                'id_mahasiswa_konversi_nilai' => 'mahasiswa_konversi_nilai',
            ],
            'mahasiswa_rekap_studi' => [
                'id_mahasiswa' => 'mahasiswa',
                'id_tahun_akademik' => 'm_tahun_akademik',
                'id_status_mahasiswa' => 'm_status_mahasiswa',
                'id_jenis_pembiayaan' => 'm_jenis_pembiayaan',
            ],
            'mahasiswa_konversi' => [
                'id_mahasiswa' => 'mahasiswa',
                'id_pt_asal' => 'm_perguruan_tinggi',
                'id_prodi_all' => 'm_prodi_all',
                'id_mahasiswa_aktivitas' => 'mahasiswa_aktivitas',
            ],
            'mahasiswa_konversi_nilai' => [
                'id_mahasiswa_konversi' => 'mahasiswa_konversi',
                'id_matkul' => 'm_matkul',
                'id_tahun_akademik' => 'm_tahun_akademik',
            ],
            'krs_mahasiswa' => [
                'id_mahasiswa' => 'mahasiswa',
                'id_tahun_akademik' => 'm_tahun_akademik',
                'id_prodi' => 'm_prodi',
            ],
            'pmb_calon' => [
                'id_program_kuliah' => 'program_kuliah',
                'id_prodi' => 'm_prodi',
                'id_prodi_kelas' => 'm_prodi_kelas',
                'id_periode_masuk' => 'm_tahun_akademik',
                'id_hr_biodata' => 'hr_biodata',
                'id_ref_jenis_pendaftaran' => 'm_ref_data',
                'id_ref_jenis_pj' => 'm_ref_data',
                'id_hr_ortu_ayah' => 'hr_biodata',
                'id_hr_ortu_ibu' => 'hr_biodata',
                'id_hr_ortu_wali' => 'hr_biodata',
                'id_pmb_jadwal_gelombang' => 'pmb_jadwal_gelombang',
                'id_jalur_pendaftaran' => 'm_jalur_pendaftaran',
                'id_ref_jenis_referral' => 'm_ref_data',
                'id_jenis_pembiayaan' => 'm_jenis_pembiayaan',
                'id_mahasiswa' => 'mahasiswa',
                'id_pmb_sekolah' => 'pmb_sekolah',
            ],
            default => [],
        };
    }

    private function programKuliahLogicalKey(int $idProdi, int $idTahunAkademik, int $idProdiKelas): string
    {
        return sprintf('%d|%d|%d', $idProdi, $idTahunAkademik, $idProdiKelas);
    }
}
