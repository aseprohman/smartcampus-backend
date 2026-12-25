<?php

namespace Tests\Unit\DataCopy;

use App\Core\Application\Support\DataCopy\CopyMahasiswaOptions;
use App\Core\Application\Support\DataCopy\CopyMahasiswaService;
use Tests\Support\FakeMahasiswaSyncSourceGateway;
use Tests\Support\FakeMahasiswaSyncTargetRepository;
use Tests\Support\FakeTransactionManager;
use Tests\TestCase;

final class CopyMahasiswaServiceTest extends TestCase
{
    public function test_it_syncs_mahasiswa_with_tahun_and_jalur_mapping(): void
    {
        $service = new CopyMahasiswaService(
            new FakeMahasiswaSyncSourceGateway(
                rowsByTable: [
                    'program_kuliah' => [
                        [
                            'id' => 1,
                            'id_prodi' => 3,
                            'id_tahun_akademik' => 99,
                            'id_prodi_kelas' => 1,
                        ],
                    ],
                    'mahasiswa' => [
                        [
                            'id' => 10,
                            'nim' => 'A001',
                            'nisn' => '9988',
                            'id_program_kuliah' => 1,
                            'id_status_mahasiswa' => 2,
                            'id_prodi' => 3,
                            'id_pmb_jalur' => 4,
                            'id_periode_masuk' => 99,
                            'id_periode_keluar' => null,
                            'deleted_at' => null,
                        ],
                        [
                            'id' => 11,
                            'nim' => null,
                            'nisn' => '8877',
                            'id_program_kuliah' => 1,
                            'id_status_mahasiswa' => 2,
                            'id_prodi' => 3,
                            'id_pmb_jalur' => 4,
                            'id_periode_masuk' => 99,
                            'id_periode_keluar' => null,
                            'deleted_at' => null,
                        ],
                    ],
                ],
                columnsByTable: [
                    'program_kuliah' => [
                        'id' => ['nullable' => false],
                        'id_prodi' => ['nullable' => false],
                        'id_tahun_akademik' => ['nullable' => false],
                        'id_prodi_kelas' => ['nullable' => false],
                    ],
                    'm_status_mahasiswa' => ['id' => ['nullable' => false]],
                    'm_ref_data' => ['id' => ['nullable' => false]],
                    'pmb_sekolah' => ['id' => ['nullable' => false]],
                    'mahasiswa_kelas' => ['id' => ['nullable' => false]],
                    'dosen_staff' => ['id' => ['nullable' => false]],
                    'm_perguruan_tinggi' => ['id' => ['nullable' => false]],
                    'm_prodi' => ['id' => ['nullable' => false]],
                    'm_prodi_all' => ['id' => ['nullable' => false]],
                    'm_jenis_pembiayaan' => ['id' => ['nullable' => false]],
                    'pmb_jalur' => ['id' => ['nullable' => false]],
                    'mahasiswa' => [
                        'id' => ['nullable' => false],
                        'nim' => ['nullable' => false],
                        'nisn' => ['nullable' => false],
                        'id_program_kuliah' => ['nullable' => false],
                        'id_status_mahasiswa' => ['nullable' => false],
                        'id_prodi' => ['nullable' => false],
                        'id_pmb_jalur' => ['nullable' => true],
                        'id_periode_masuk' => ['nullable' => true],
                        'id_periode_keluar' => ['nullable' => true],
                        'deleted_at' => ['nullable' => true],
                    ],
                    'mahasiswa_aktivitas_personel' => ['id' => ['nullable' => false]],
                    'mahasiswa_nilai_matkul' => ['id' => ['nullable' => false]],
                    'mahasiswa_rekap_studi' => ['id' => ['nullable' => false]],
                    'mahasiswa_konversi' => ['id' => ['nullable' => false]],
                    'krs_mahasiswa' => ['id' => ['nullable' => false]],
                    'pmb_calon' => ['id' => ['nullable' => false]],
                ],
                tahunRows: [
                    99 => ['tahun_1' => 2021, 'tahun_2' => 2022, 'is_ganjil' => true, 'is_genap' => false],
                ],
            ),
            new FakeMahasiswaSyncTargetRepository(
                columnsByTable: [
                    'program_kuliah' => [
                        'id' => ['nullable' => false],
                        'id_prodi' => ['nullable' => false],
                        'id_tahun_akademik' => ['nullable' => false],
                        'id_prodi_kelas' => ['nullable' => false],
                    ],
                    'm_status_mahasiswa' => ['id' => ['nullable' => false]],
                    'm_ref_data' => ['id' => ['nullable' => false]],
                    'pmb_sekolah' => ['id' => ['nullable' => false]],
                    'mahasiswa_kelas' => ['id' => ['nullable' => false]],
                    'dosen_staff' => ['id' => ['nullable' => false]],
                    'm_perguruan_tinggi' => ['id' => ['nullable' => false]],
                    'm_prodi' => ['id' => ['nullable' => false]],
                    'm_prodi_all' => ['id' => ['nullable' => false]],
                    'm_jenis_pembiayaan' => ['id' => ['nullable' => false]],
                    'm_jalur_pendaftaran' => [
                        'id' => ['nullable' => false],
                        'jalur_registrasi' => ['nullable' => true],
                    ],
                    'mahasiswa' => [
                        'id' => ['nullable' => false],
                        'nim' => ['nullable' => false],
                        'nisn' => ['nullable' => false],
                        'id_program_kuliah' => ['nullable' => false],
                        'id_status_mahasiswa' => ['nullable' => false],
                        'id_prodi' => ['nullable' => false],
                        'id_jalur_pendaftaran' => ['nullable' => true],
                        'id_periode_masuk' => ['nullable' => true],
                        'id_periode_keluar' => ['nullable' => true],
                        'is_active' => ['nullable' => true],
                    ],
                    'mahasiswa_aktivitas_personel' => ['id' => ['nullable' => false]],
                    'mahasiswa_nilai_matkul' => ['id' => ['nullable' => false]],
                    'mahasiswa_rekap_studi' => ['id' => ['nullable' => false]],
                    'mahasiswa_konversi' => ['id' => ['nullable' => false]],
                    'krs_mahasiswa' => ['id' => ['nullable' => false]],
                    'pmb_calon' => ['id' => ['nullable' => false]],
                ],
                tahunMappings: [
                    '2021|2022|GANJIL' => 55,
                ],
                existingIdsByTable: [
                    'program_kuliah' => [1 => true],
                    'm_status_mahasiswa' => [2 => true],
                    'm_prodi' => [3 => true],
                    'm_jalur_pendaftaran' => [4 => true],
                    'm_tahun_akademik' => [55 => true],
                ],
                programKuliahByLogicalKey: [
                    '3|55|1' => 1,
                ],
            ),
            new FakeTransactionManager(),
        );

        $result = $service->execute(new CopyMahasiswaOptions(dryRun: true));

        self::assertSame(2, $result->tableStats['mahasiswa']['source_rows']);
        self::assertSame(1, $result->tableStats['mahasiswa']['upserted_rows']);
        self::assertSame(1, $result->tableStats['mahasiswa']['skipped_rows']);
    }

    public function test_it_uses_target_mahasiswa_prodi_for_krs_mahasiswa(): void
    {
        $target = new FakeMahasiswaSyncTargetRepository(
            columnsByTable: [
                'program_kuliah' => [
                    'id' => ['nullable' => false],
                    'id_prodi' => ['nullable' => false],
                    'id_tahun_akademik' => ['nullable' => false],
                    'id_prodi_kelas' => ['nullable' => false],
                ],
                'm_status_mahasiswa' => ['id' => ['nullable' => false]],
                'm_ref_data' => ['id' => ['nullable' => false]],
                'pmb_sekolah' => ['id' => ['nullable' => false]],
                'mahasiswa_kelas' => ['id' => ['nullable' => false]],
                'dosen_staff' => ['id' => ['nullable' => false]],
                'm_perguruan_tinggi' => ['id' => ['nullable' => false]],
                'm_prodi' => ['id' => ['nullable' => false]],
                'm_prodi_all' => ['id' => ['nullable' => false]],
                'm_jenis_pembiayaan' => ['id' => ['nullable' => false]],
                'm_jalur_pendaftaran' => ['id' => ['nullable' => false]],
                'mahasiswa' => [
                    'id' => ['nullable' => false],
                    'nim' => ['nullable' => false],
                    'nisn' => ['nullable' => false],
                    'id_program_kuliah' => ['nullable' => false],
                    'id_status_mahasiswa' => ['nullable' => false],
                    'id_prodi' => ['nullable' => false],
                ],
                'krs_mahasiswa' => [
                    'id' => ['nullable' => false],
                    'id_prodi' => ['nullable' => false],
                    'id_mahasiswa' => ['nullable' => false],
                    'id_tahun_akademik' => ['nullable' => false],
                ],
                'mahasiswa_aktivitas_personel' => ['id' => ['nullable' => false]],
                'mahasiswa_nilai_matkul' => ['id' => ['nullable' => false]],
                'mahasiswa_rekap_studi' => ['id' => ['nullable' => false]],
                'mahasiswa_konversi' => ['id' => ['nullable' => false]],
                'pmb_calon' => ['id' => ['nullable' => false]],
            ],
            tahunMappings: [
                '2021|2022|GANJIL' => 55,
            ],
            existingIdsByTable: [
                'program_kuliah' => [1 => true],
                'm_status_mahasiswa' => [2 => true],
                'm_prodi' => [33 => true],
                'm_tahun_akademik' => [55 => true],
                'mahasiswa' => [10 => true],
            ],
            mahasiswaProdiById: [
                10 => 33,
            ],
            programKuliahByLogicalKey: [
                '33|55|1' => 1,
            ],
        );

        $service = new CopyMahasiswaService(
            new FakeMahasiswaSyncSourceGateway(
                rowsByTable: [
                    'program_kuliah' => [
                        [
                            'id' => 1,
                            'id_prodi' => 33,
                            'id_tahun_akademik' => 99,
                            'id_prodi_kelas' => 1,
                        ],
                    ],
                    'krs_mahasiswa' => [
                        [
                            'id' => 20,
                            'id_mahasiswa' => 10,
                            'id_tahun_akademik' => 99,
                            'is_approve' => true,
                            'deleted_at' => null,
                        ],
                    ],
                    'mahasiswa' => [],
                ],
                columnsByTable: [
                    'program_kuliah' => [
                        'id' => ['nullable' => false],
                        'id_prodi' => ['nullable' => false],
                        'id_tahun_akademik' => ['nullable' => false],
                        'id_prodi_kelas' => ['nullable' => false],
                    ],
                    'm_status_mahasiswa' => ['id' => ['nullable' => false]],
                    'm_ref_data' => ['id' => ['nullable' => false]],
                    'pmb_sekolah' => ['id' => ['nullable' => false]],
                    'mahasiswa_kelas' => ['id' => ['nullable' => false]],
                    'dosen_staff' => ['id' => ['nullable' => false]],
                    'm_perguruan_tinggi' => ['id' => ['nullable' => false]],
                    'm_prodi' => ['id' => ['nullable' => false]],
                    'm_prodi_all' => ['id' => ['nullable' => false]],
                    'm_jenis_pembiayaan' => ['id' => ['nullable' => false]],
                    'pmb_jalur' => ['id' => ['nullable' => false]],
                    'mahasiswa' => ['id' => ['nullable' => false]],
                    'krs_mahasiswa' => [
                        'id' => ['nullable' => false],
                        'id_mahasiswa' => ['nullable' => true],
                        'id_tahun_akademik' => ['nullable' => true],
                        'is_approve' => ['nullable' => true],
                        'deleted_at' => ['nullable' => true],
                    ],
                    'mahasiswa_aktivitas_personel' => ['id' => ['nullable' => false]],
                    'mahasiswa_nilai_matkul' => ['id' => ['nullable' => false]],
                    'mahasiswa_rekap_studi' => ['id' => ['nullable' => false]],
                    'mahasiswa_konversi' => ['id' => ['nullable' => false]],
                    'pmb_calon' => ['id' => ['nullable' => false]],
                ],
                tahunRows: [
                    99 => ['tahun_1' => 2021, 'tahun_2' => 2022, 'is_ganjil' => true, 'is_genap' => false],
                ],
            ),
            $target,
            new FakeTransactionManager(),
        );

        $service->execute(new CopyMahasiswaOptions(dryRun: false));

        self::assertSame(33, $target->upsertedRowsByTable['krs_mahasiswa'][0]['id_prodi']);
        self::assertSame(55, $target->upsertedRowsByTable['krs_mahasiswa'][0]['id_tahun_akademik']);
    }

    public function test_it_uses_placeholder_defaults_for_required_dosen_staff_foreign_keys(): void
    {
        $target = new FakeMahasiswaSyncTargetRepository(
            columnsByTable: [
                'm_status_mahasiswa' => ['id' => ['nullable' => false]],
                'm_ref_data' => ['id' => ['nullable' => false]],
                'pmb_sekolah' => ['id' => ['nullable' => false]],
                'mahasiswa_kelas' => ['id' => ['nullable' => false]],
                'm_perguruan_tinggi' => ['id' => ['nullable' => false]],
                'm_prodi' => ['id' => ['nullable' => false]],
                'm_prodi_all' => ['id' => ['nullable' => false]],
                'm_jenis_pembiayaan' => ['id' => ['nullable' => false]],
                'm_status_dosen_staf' => [
                    'id' => ['nullable' => false],
                    'status' => ['nullable' => false],
                ],
                'm_ikatan_kerja' => [
                    'id' => ['nullable' => false],
                    'ikatan_kerja' => ['nullable' => false],
                ],
                'hr_biodata' => [
                    'id' => ['nullable' => false],
                    'nama_lengkap' => ['nullable' => false],
                    'tempat_lahir' => ['nullable' => false],
                    'gender' => ['nullable' => false],
                    'nomor_identitas' => ['nullable' => false],
                ],
                'dosen_staff' => [
                    'id' => ['nullable' => false],
                    'id_status_dosen_staf' => ['nullable' => false],
                    'id_ikatan_kerja' => ['nullable' => false],
                    'id_hr_biodata' => ['nullable' => false],
                    'nip' => ['nullable' => true],
                ],
            ],
            tahunMappings: ['2021|2022|GANJIL' => 55],
        );

        $service = new CopyMahasiswaService(
            new FakeMahasiswaSyncSourceGateway(
                rowsByTable: [
                    'dosen_staff' => [[
                        'id' => 7,
                        'nip' => 'DS-001',
                        'id_status_dosen_staf' => null,
                        'id_ikatan_kerja' => null,
                        'id_hr_biodata' => null,
                    ]],
                ],
                columnsByTable: [
                    'm_status_mahasiswa' => ['id' => ['nullable' => false]],
                    'm_ref_data' => ['id' => ['nullable' => false]],
                    'pmb_sekolah' => ['id' => ['nullable' => false]],
                    'mahasiswa_kelas' => ['id' => ['nullable' => false]],
                    'm_perguruan_tinggi' => ['id' => ['nullable' => false]],
                    'm_prodi' => ['id' => ['nullable' => false]],
                    'm_prodi_all' => ['id' => ['nullable' => false]],
                    'm_jenis_pembiayaan' => ['id' => ['nullable' => false]],
                    'm_status_dosen_staf' => [
                        'id' => ['nullable' => false],
                        'status' => ['nullable' => false],
                    ],
                    'm_ikatan_kerja' => [
                        'id' => ['nullable' => false],
                        'ikatan_kerja' => ['nullable' => false],
                    ],
                    'hr_biodata' => [
                        'id' => ['nullable' => false],
                        'nama_lengkap' => ['nullable' => true],
                        'tempat_lahir' => ['nullable' => true],
                        'gender' => ['nullable' => true],
                        'nomor_identitas' => ['nullable' => true],
                    ],
                    'dosen_staff' => [
                        'id' => ['nullable' => false],
                        'nip' => ['nullable' => true],
                        'id_status_dosen_staf' => ['nullable' => true],
                        'id_ikatan_kerja' => ['nullable' => true],
                        'id_hr_biodata' => ['nullable' => true],
                    ],
                ],
                tahunRows: [99 => ['tahun_1' => 2021, 'tahun_2' => 2022, 'is_ganjil' => true, 'is_genap' => false]],
            ),
            $target,
            new FakeTransactionManager(),
        );

        $service->execute(new CopyMahasiswaOptions(dryRun: false));

        self::assertSame(-30001, $target->upsertedRowsByTable['dosen_staff'][0]['id_status_dosen_staf']);
        self::assertSame(-30002, $target->upsertedRowsByTable['dosen_staff'][0]['id_ikatan_kerja']);
        self::assertSame(-30003, $target->upsertedRowsByTable['dosen_staff'][0]['id_hr_biodata']);
    }

    public function test_it_maps_jadwal_kelas_matkul_and_notes_for_krs_mahasiswa_matkul(): void
    {
        $target = new FakeMahasiswaSyncTargetRepository(
            columnsByTable: [
                'm_status_mahasiswa' => ['id' => ['nullable' => false]],
                'm_ref_data' => ['id' => ['nullable' => false]],
                'pmb_sekolah' => ['id' => ['nullable' => false]],
                'mahasiswa_kelas' => ['id' => ['nullable' => false]],
                'm_perguruan_tinggi' => ['id' => ['nullable' => false]],
                'm_prodi' => ['id' => ['nullable' => false]],
                'm_prodi_all' => ['id' => ['nullable' => false]],
                'm_jenis_pembiayaan' => ['id' => ['nullable' => false]],
                'm_status_dosen_staf' => ['id' => ['nullable' => false], 'status' => ['nullable' => false]],
                'm_ikatan_kerja' => ['id' => ['nullable' => false], 'ikatan_kerja' => ['nullable' => false]],
                'hr_biodata' => [
                    'id' => ['nullable' => false],
                    'nama_lengkap' => ['nullable' => false],
                    'tempat_lahir' => ['nullable' => false],
                    'gender' => ['nullable' => false],
                    'nomor_identitas' => ['nullable' => false],
                ],
                'm_matkul_sifat' => ['id' => ['nullable' => false]],
                'm_matkul_kelompok' => ['id' => ['nullable' => false]],
                'm_kurikulum_jenis' => ['id' => ['nullable' => false]],
                'm_jenis_aktivitas' => ['id' => ['nullable' => false]],
                'm_matkul' => [
                    'id' => ['nullable' => false],
                    'id_prodi' => ['nullable' => true],
                    'id_matkul_sifat' => ['nullable' => true],
                    'id_matkul_kelompok' => ['nullable' => true],
                    'id_kurikulum_jenis' => ['nullable' => true],
                ],
                'program_kuliah' => [
                    'id' => ['nullable' => false],
                    'id_prodi' => ['nullable' => false],
                    'id_tahun_akademik' => ['nullable' => false],
                    'id_prodi_kelas' => ['nullable' => false],
                ],
                'jadwal_kelas_matkul' => [
                    'id' => ['nullable' => false],
                    'id_program_kuliah' => ['nullable' => true],
                    'id_prodi' => ['nullable' => true],
                    'id_prodi_kelas' => ['nullable' => true],
                    'id_tahun_akademik' => ['nullable' => true],
                    'id_matkul' => ['nullable' => true],
                    'notes' => ['nullable' => true],
                ],
                'krs_mahasiswa' => ['id' => ['nullable' => false]],
                'krs_mahasiswa_matkul' => [
                    'id' => ['nullable' => false],
                    'id_krs_mahasiswa' => ['nullable' => false],
                    'id_matkul' => ['nullable' => false],
                    'sks' => ['nullable' => false],
                    'id_jadwal_kelas_matkul' => ['nullable' => false],
                    'notes' => ['nullable' => true],
                ],
            ],
            tahunMappings: ['2021|2022|GANJIL' => 55],
            existingIdsByTable: [
                'm_prodi' => [3 => true],
                'm_tahun_akademik' => [55 => true],
                'm_prodi_kelas' => [1 => true],
                'm_hari' => [],
                'm_ruangan' => [],
                'krs_mahasiswa' => [88 => true],
            ],
            programKuliahByLogicalKey: ['3|55|1' => 11],
        );

        $service = new CopyMahasiswaService(
            new FakeMahasiswaSyncSourceGateway(
                rowsByTable: [
                    'program_kuliah' => [[
                        'id' => 1,
                        'id_prodi' => 3,
                        'id_tahun_akademik' => 99,
                        'id_prodi_kelas' => 1,
                    ]],
                    'm_matkul' => [[
                        'id' => 17,
                        'id_prodi' => 3,
                        'id_matkul_sifat' => null,
                        'id_matkul_kelompok' => null,
                        'id_kurikulum_jenis' => null,
                    ]],
                    'jadwal_kelas_matkul' => [[
                        'id' => 51,
                        'id_program_kuliah' => 1,
                        'id_prodi' => 3,
                        'id_prodi_kelas' => 1,
                        'id_tahun_akademik' => 99,
                        'id_matkul' => 17,
                    ]],
                    'krs_mahasiswa_matkul' => [[
                        'id' => 61,
                        'id_krs_mahasiswa' => 88,
                        'id_matkul' => 17,
                        'sks' => 3,
                        'id_jadwal_kelas_matkul' => 51,
                        'notes_pa' => 'advisor note',
                    ]],
                ],
                columnsByTable: [
                    'm_status_mahasiswa' => ['id' => ['nullable' => false]],
                    'm_ref_data' => ['id' => ['nullable' => false]],
                    'pmb_sekolah' => ['id' => ['nullable' => false]],
                    'mahasiswa_kelas' => ['id' => ['nullable' => false]],
                    'm_perguruan_tinggi' => ['id' => ['nullable' => false]],
                    'm_prodi' => ['id' => ['nullable' => false]],
                    'm_prodi_all' => ['id' => ['nullable' => false]],
                    'm_jenis_pembiayaan' => ['id' => ['nullable' => false]],
                    'm_status_dosen_staf' => ['id' => ['nullable' => false], 'status' => ['nullable' => false]],
                    'm_ikatan_kerja' => ['id' => ['nullable' => false], 'ikatan_kerja' => ['nullable' => false]],
                    'hr_biodata' => [
                        'id' => ['nullable' => false],
                        'nama_lengkap' => ['nullable' => true],
                        'tempat_lahir' => ['nullable' => true],
                        'gender' => ['nullable' => true],
                        'nomor_identitas' => ['nullable' => true],
                    ],
                    'm_matkul_sifat' => ['id' => ['nullable' => false]],
                    'm_matkul_kelompok' => ['id' => ['nullable' => false]],
                    'm_kurikulum_jenis' => ['id' => ['nullable' => false]],
                    'm_jenis_aktivitas' => ['id' => ['nullable' => false]],
                    'program_kuliah' => [
                        'id' => ['nullable' => false],
                        'id_prodi' => ['nullable' => false],
                        'id_tahun_akademik' => ['nullable' => false],
                        'id_prodi_kelas' => ['nullable' => false],
                    ],
                    'm_matkul' => [
                        'id' => ['nullable' => false],
                        'id_prodi' => ['nullable' => true],
                        'id_matkul_sifat' => ['nullable' => true],
                        'id_matkul_kelompok' => ['nullable' => true],
                        'id_kurikulum_jenis' => ['nullable' => true],
                    ],
                    'jadwal_kelas_matkul' => [
                        'id' => ['nullable' => false],
                        'id_program_kuliah' => ['nullable' => true],
                        'id_prodi' => ['nullable' => true],
                        'id_prodi_kelas' => ['nullable' => true],
                        'id_tahun_akademik' => ['nullable' => true],
                        'id_matkul' => ['nullable' => true],
                    ],
                    'krs_mahasiswa_matkul' => [
                        'id' => ['nullable' => false],
                        'id_krs_mahasiswa' => ['nullable' => true],
                        'id_matkul' => ['nullable' => true],
                        'sks' => ['nullable' => true],
                        'id_jadwal_kelas_matkul' => ['nullable' => true],
                        'notes_pa' => ['nullable' => true],
                    ],
                ],
                tahunRows: [
                    99 => ['tahun_1' => 2021, 'tahun_2' => 2022, 'is_ganjil' => true, 'is_genap' => false],
                ],
            ),
            $target,
            new FakeTransactionManager(),
        );

        $service->execute(new CopyMahasiswaOptions(dryRun: false));

        self::assertSame(11, $target->upsertedRowsByTable['jadwal_kelas_matkul'][0]['id_program_kuliah']);
        self::assertSame(55, $target->upsertedRowsByTable['jadwal_kelas_matkul'][0]['id_tahun_akademik']);
        self::assertSame('advisor note', $target->upsertedRowsByTable['krs_mahasiswa_matkul'][0]['notes']);
    }
}
