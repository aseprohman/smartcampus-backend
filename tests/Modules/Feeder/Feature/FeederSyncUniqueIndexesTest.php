<?php

namespace Tests\Modules\Feeder\Feature;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class FeederSyncUniqueIndexesTest extends TestCase
{
    /**
     * @param list<string> $columns
     */
    #[DataProvider('installedIndexes')]
    public function test_feeder_sync_unique_index_is_installed(
        string $index,
        string $table,
        array $columns,
    ): void {
        $definition = DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->where('tablename', $table)
            ->where('indexname', $index)
            ->value('indexdef');

        self::assertIsString($definition);
        self::assertStringContainsString('CREATE UNIQUE INDEX', $definition);
        foreach ($columns as $column) {
            self::assertStringContainsString($column, $definition);
        }
    }

    /**
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function installedIndexes(): iterable
    {
        yield 'student semester recap' => [
            'uq_feeder_sync_mahasiswa_rekap_studi',
            'mahasiswa_rekap_studi',
            ['id_mahasiswa', 'id_tahun_akademik'],
        ];
        yield 'lecturer teaching' => [
            'uq_feeder_sync_dosen_mengajar',
            'dosen_mengajar',
            ['id_dosen', 'id_tahun_akademik', 'id_jadwal_kelas_matkul'],
        ];
        yield 'identity' => [
            'uq_feeder_sync_hr_biodata',
            'hr_biodata',
            ['id_feeder'],
        ];
        yield 'class lecturer' => [
            'uq_feeder_sync_jadwal_kelas_dosen',
            'jadwal_kelas_dosen',
            ['id_jadwal_kelas_matkul', 'id_dosen'],
        ];
        yield 'study period' => [
            'uq_feeder_sync_periode_perkuliahan',
            'periode_perkuliahan',
            ['id_prodi', 'id_tahun_akademik'],
        ];
        yield 'lecturer position' => [
            'uq_feeder_sync_hr_riwayat_jabatan',
            'hr_riwayat_jabatan',
            ['id_hr_biodata', 'id_jabatan'],
        ];
        yield 'lecturer rank' => [
            'uq_feeder_sync_hr_riwayat_pangkat',
            'hr_riwayat_pangkat',
            ['id_hr_biodata', 'id_pangkat_golongan'],
        ];
        yield 'lecturer education' => [
            'uq_feeder_sync_hr_pendidikan_tinggi',
            'hr_pendidikan_tinggi',
            [
                'id_hr_biodata',
                'id_jenjang_pendidikan',
                'id_perguruan_tinggi',
                'tahun_lulus',
            ],
        ];
        yield 'lecturer research' => [
            'uq_feeder_sync_dosen_penelitian',
            'dosen_penelitian',
            ['id_feeder', 'id_dosen'],
        ];
        yield 'lecturer certification' => [
            'uq_feeder_sync_hr_sertifikat_kompetensi',
            'hr_sertifikat_kompetensi',
            ['id_hr_biodata', 'id_jenis_sertifikasi', 'nomor_sertifikat', 'tahun'],
        ];
        yield 'subject' => [
            'uq_feeder_sync_m_matkul',
            'm_matkul',
            ['id_feeder'],
        ];
        yield 'student study plan' => [
            'uq_feeder_sync_krs_mahasiswa',
            'krs_mahasiswa',
            ['id_mahasiswa', 'id_tahun_akademik'],
        ];
        yield 'student study plan subject' => [
            'uq_feeder_sync_krs_mahasiswa_matkul',
            'krs_mahasiswa_matkul',
            ['id_krs_mahasiswa', 'id_matkul', 'id_jadwal_kelas_matkul'],
        ];
        yield 'student conversion' => [
            'uq_feeder_sync_mahasiswa_konversi',
            'mahasiswa_konversi',
            ['id_mahasiswa', 'id_tahun_akademik'],
        ];
        yield 'student conversion grade' => [
            'uq_feeder_sync_mahasiswa_konversi_nilai',
            'mahasiswa_konversi_nilai',
            ['id_mahasiswa_konversi', 'id_matkul'],
        ];
        yield 'curriculum subject' => [
            'uq_feeder_sync_m_kurikulum_matkul',
            'm_kurikulum_matkul',
            ['id_kurikulum', 'id_matkul'],
        ];
        yield 'student subject grade' => [
            'uq_feeder_sync_mahasiswa_nilai_matkul',
            'mahasiswa_nilai_matkul',
            ['id_krs_mahasiswa_matkul'],
        ];
        yield 'student activity member' => [
            'uq_feeder_sync_mahasiswa_aktivitas_personel',
            'mahasiswa_aktivitas_personel',
            ['id_mahasiswa_aktivitas', 'id_mahasiswa', 'jenis_peran'],
        ];
        yield 'lecturer assignment year' => [
            'uq_feeder_sync_dosen_penugasan',
            'dosen_penugasan',
            ['id_registrasi_dosen', 'tahun'],
        ];
    }

    public function test_refined_lecturer_indexes_exclude_optional_fields(): void
    {
        $position = DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->where('indexname', 'uq_feeder_sync_hr_riwayat_jabatan')
            ->value('indexdef');
        $rank = DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->where('indexname', 'uq_feeder_sync_hr_riwayat_pangkat')
            ->value('indexdef');
        $assignment = DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->where('indexname', 'uq_feeder_sync_dosen_penugasan')
            ->value('indexdef');
        $education = DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->where('indexname', 'uq_feeder_sync_hr_pendidikan_tinggi')
            ->value('indexdef');

        self::assertIsString($position);
        self::assertStringNotContainsString('tanggal', $position);
        self::assertStringNotContainsString('nomor_sk', $position);
        self::assertIsString($rank);
        self::assertStringNotContainsString('tanggal_mulai', $rank);
        self::assertStringNotContainsString('nomor_sk', $rank);

        self::assertIsString($assignment);
        self::assertStringNotContainsString('id_prodi', $assignment);
        self::assertStringNotContainsString('(id_dosen,', $assignment);

        self::assertIsString($education);
        self::assertStringContainsString('id_perguruan_tinggi', $education);
    }

    public function test_student_activity_member_uses_integer_student_foreign_key(): void
    {
        $column = DB::table('information_schema.columns')
            ->where('table_schema', 'public')
            ->where('table_name', 'mahasiswa_aktivitas_personel')
            ->where('column_name', 'id_mahasiswa')
            ->first(['data_type', 'udt_name']);

        self::assertNotNull($column);
        self::assertSame('integer', $column->data_type);
        self::assertSame('int4', $column->udt_name);

        $constraint = DB::selectOne(
            <<<'SQL'
                SELECT pg_get_constraintdef(oid) AS definition
                FROM pg_constraint
                WHERE conname = 'mahasiswa_aktivitas_personel_fk_1'
                SQL
        );
        $foreignKey = $constraint?->definition;

        self::assertIsString($foreignKey);
        self::assertStringContainsString(
            'FOREIGN KEY (id_mahasiswa) REFERENCES mahasiswa(id)',
            $foreignKey,
        );
    }
}
