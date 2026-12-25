<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait KeuanganMahasiswaAccountSortDatabase
{
    private string $keuanganMahasiswaAccountSortDatabasePath;

    protected function setUpKeuanganMahasiswaAccountSortDatabase(): void
    {
        $this->keuanganMahasiswaAccountSortDatabasePath = database_path('testing-keuangan-mahasiswa-account-sort.sqlite');

        if (file_exists($this->keuanganMahasiswaAccountSortDatabasePath)) {
            unlink($this->keuanganMahasiswaAccountSortDatabasePath);
        }

        touch($this->keuanganMahasiswaAccountSortDatabasePath);

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', $this->keuanganMahasiswaAccountSortDatabasePath);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('mahasiswa_account', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->string('nim', 30)->nullable();
            $table->string('nama', 100)->nullable();
            $table->unsignedBigInteger('id_prodi')->nullable();
            $table->unsignedBigInteger('id_prodi_kelas')->nullable();
            $table->unsignedBigInteger('id_ref_jenis_pendaftaran')->nullable();
            $table->unsignedBigInteger('id_periode_masuk')->nullable();
            $table->unsignedBigInteger('id_program_kuliah')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('m_fakultas_jurusan', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->string('nama')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('m_prodi', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('id_fakultas_jurusan')->nullable();
            $table->string('prodi')->nullable();
            $table->string('status')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('m_prodi_kelas', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->string('kelas')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('m_ref_data', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('id_ref_kategori')->nullable();
            $table->string('ref_data')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('m_tahun_akademik', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->string('tahun_1')->nullable();
            $table->string('tahun_2')->nullable();
            $table->string('jenis')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('m_metode_pembayaran', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->string('metode_bayar')->nullable();
            $table->string('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_auto_confirm')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('program_kuliah', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('id_prodi')->nullable();
            $table->unsignedBigInteger('id_tahun_akademik')->nullable();
            $table->unsignedBigInteger('id_prodi_kelas')->nullable();
            $table->unsignedBigInteger('id_kurikulum')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('m_beasiswa', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->string('beasiswa')->nullable();
            $table->unsignedBigInteger('id_jenis_beasiswa')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('sponsor')->nullable();
            $table->unsignedBigInteger('nominal')->nullable();
            $table->unsignedInteger('persentase')->nullable();
            $table->boolean('is_persentase')->default(false);
            $table->boolean('is_all_komponen')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('beasiswa_penerima', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('id_beasiswa')->nullable();
            $table->unsignedBigInteger('id_mahasiswa_account')->nullable();
            $table->unsignedBigInteger('id_tahun_akademik')->nullable();
            $table->unsignedBigInteger('jml_beasiswa')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $this->seedKeuanganMahasiswaAccountSortDatabase();
    }

    protected function tearDownKeuanganMahasiswaAccountSortDatabase(): void
    {
        DB::disconnect('sqlite');

        if (isset($this->keuanganMahasiswaAccountSortDatabasePath) && file_exists($this->keuanganMahasiswaAccountSortDatabasePath)) {
            unlink($this->keuanganMahasiswaAccountSortDatabasePath);
        }
    }

    private function seedKeuanganMahasiswaAccountSortDatabase(): void
    {
        $now = now();

        DB::table('m_fakultas_jurusan')->insert([
            ['id' => 1, 'nama' => 'Alpha', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'nama' => 'Gamma', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'nama' => 'Beta', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('m_prodi')->insert([
            ['id' => 1, 'id_fakultas_jurusan' => 2, 'prodi' => 'Akuntansi', 'status' => 'active', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'id_fakultas_jurusan' => 1, 'prodi' => 'Teknik', 'status' => 'active', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'id_fakultas_jurusan' => 3, 'prodi' => 'Biologi', 'status' => 'active', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('m_prodi_kelas')->insert([
            ['id' => 1, 'kelas' => 'Reguler', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'kelas' => 'Eksekutif', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('m_ref_data')->insert([
            ['id' => 1, 'id_ref_kategori' => 10, 'ref_data' => 'Mandiri', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'id_ref_kategori' => 10, 'ref_data' => 'Beasiswa', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('m_tahun_akademik')->insert([
            ['id' => 1, 'tahun_1' => '2023', 'tahun_2' => '2024', 'jenis' => 'Ganjil', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'tahun_1' => '2024', 'tahun_2' => '2025', 'jenis' => 'Genap', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('m_metode_pembayaran')->insert([
            ['id' => 1, 'metode_bayar' => 'Cash', 'keterangan' => null, 'is_active' => true, 'is_auto_confirm' => false, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'metode_bayar' => 'Transfer', 'keterangan' => null, 'is_active' => false, 'is_auto_confirm' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('program_kuliah')->insert([
            ['id' => 1, 'id_prodi' => 2, 'id_tahun_akademik' => 1, 'id_prodi_kelas' => 1, 'id_kurikulum' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'id_prodi' => 1, 'id_tahun_akademik' => 2, 'id_prodi_kelas' => 2, 'id_kurikulum' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'id_prodi' => 3, 'id_tahun_akademik' => 1, 'id_prodi_kelas' => 1, 'id_kurikulum' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('m_beasiswa')->insert([
            ['id' => 1, 'beasiswa' => 'Prestasi', 'id_jenis_beasiswa' => 1, 'is_active' => true, 'sponsor' => 'A', 'nominal' => 500000, 'persentase' => null, 'is_persentase' => false, 'is_all_komponen' => false, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'beasiswa' => 'Bantuan', 'id_jenis_beasiswa' => 1, 'is_active' => true, 'sponsor' => 'B', 'nominal' => 750000, 'persentase' => null, 'is_persentase' => false, 'is_all_komponen' => false, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('mahasiswa_account')->insert([
            ['id' => 10, 'nim' => '003', 'nama' => 'Charlie', 'id_prodi' => 2, 'id_prodi_kelas' => 1, 'id_ref_jenis_pendaftaran' => 1, 'id_periode_masuk' => 1, 'id_program_kuliah' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 20, 'nim' => '001', 'nama' => 'Alpha', 'id_prodi' => 1, 'id_prodi_kelas' => 2, 'id_ref_jenis_pendaftaran' => 2, 'id_periode_masuk' => 2, 'id_program_kuliah' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 30, 'nim' => '002', 'nama' => 'Bravo', 'id_prodi' => 3, 'id_prodi_kelas' => 1, 'id_ref_jenis_pendaftaran' => 1, 'id_periode_masuk' => 1, 'id_program_kuliah' => 3, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('beasiswa_penerima')->insert([
            ['id' => 100, 'id_beasiswa' => 1, 'id_mahasiswa_account' => 10, 'id_tahun_akademik' => 1, 'jml_beasiswa' => 500000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 200, 'id_beasiswa' => 2, 'id_mahasiswa_account' => 20, 'id_tahun_akademik' => 2, 'jml_beasiswa' => 250000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 300, 'id_beasiswa' => 2, 'id_mahasiswa_account' => 30, 'id_tahun_akademik' => 1, 'jml_beasiswa' => 150000, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
}
