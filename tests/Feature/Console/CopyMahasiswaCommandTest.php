<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\DataCopy\MahasiswaSyncSourceGatewayInterface;
use App\Core\Application\Support\DataCopy\MahasiswaSyncTargetRepositoryInterface;
use Tests\Support\FakeMahasiswaSyncSourceGateway;
use Tests\Support\FakeMahasiswaSyncTargetRepository;
use Tests\TestCase;

final class CopyMahasiswaCommandTest extends TestCase
{
    public function test_command_runs_and_prints_summary(): void
    {
        $this->app->bind(MahasiswaSyncSourceGatewayInterface::class, static fn () => new FakeMahasiswaSyncSourceGateway(
            rowsByTable: [
                'program_kuliah' => [[
                    'id' => 1,
                    'id_prodi' => 3,
                    'id_tahun_akademik' => 99,
                    'id_prodi_kelas' => 1,
                ]],
                'mahasiswa' => [[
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
                ]],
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
        ));

        $this->app->bind(MahasiswaSyncTargetRepositoryInterface::class, static fn () => new FakeMahasiswaSyncTargetRepository(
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
                'm_jalur_pendaftaran' => ['id' => ['nullable' => false], 'jalur_registrasi' => ['nullable' => true]],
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
        ));

        $this->artisan('core:data:copy-mahasiswa', ['--dry-run' => true])
            ->expectsOutputToContain('Copy mahasiswa completed.')
            ->expectsOutputToContain('mahasiswa: source=1 upserted=1 skipped=0')
            ->assertExitCode(0);
    }
}
