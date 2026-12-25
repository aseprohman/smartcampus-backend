<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_kelas_matkul', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_program_kuliah')->nullable();
            $table->integer('id_prodi')->nullable();
            $table->smallInteger('id_prodi_kelas')->nullable();
            $table->smallInteger('id_tahun_akademik')->nullable();
            $table->smallInteger('id_matkul')->nullable();
            $table->string('kelas', 20)->nullable();
            $table->smallInteger('id_hari')->nullable();
            $table->smallInteger('id_ruangan')->nullable();
            $table->smallInteger('sks')->nullable();
            $table->string('jam_start')->nullable();
            $table->string('jam_end')->nullable();
            $table->date('tgl_mulai')->nullable();
            $table->smallInteger('jml_pertemuan')->nullable();
            $table->smallInteger('jml_pengajar')->nullable();
            $table->string('codegen', 50)->nullable();
            $table->boolean('is_final')->nullable()->default(false);
            $table->boolean('is_dateplan')->nullable()->default(false);
            $table->string('css_class', 50)->nullable();
            $table->string('id_dosen', 255)->nullable();
            $table->string('id_feeder', 50)->nullable();
            $table->boolean('is_validasi')->nullable()->default(true);
            $table->boolean('is_online')->nullable()->default(false);
            $table->date('tgl_akhir')->nullable();
            $table->date('tgl_tutup')->nullable();
            $table->smallInteger('kapasitas')->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->index(['id_prodi', 'id_tahun_akademik', 'id_prodi_kelas'], 'jadwal_kelas_generated_id_prodi_idx');
            $table->index(['id_prodi', 'id_tahun_akademik', 'id_prodi_kelas'], 'jadwal_kelas_matkul_id_prodi_idx');
            $table->index('id_program_kuliah', 'jadwal_kelas_matkul_id_program_kuliah_idx');
            $table->unique('id_feeder', 'jadwal_kelas_matkul_un');
            $table->foreign('id_program_kuliah', 'jadwal_kelas_matkul_fk')->references('id')->on('program_kuliah')->cascadeOnDelete()->onUpdate('cascade');
            $table->foreign('id_tahun_akademik', 'jadwal_kelas_matkul_fk_1')->references('id')->on('m_tahun_akademik')->cascadeOnDelete()->onUpdate('cascade');
            $table->foreign('id_matkul', 'jadwal_kelas_matkul_fk_2')->references('id')->on('m_matkul')->cascadeOnDelete()->onUpdate('cascade');
            $table->foreign('id_hari', 'jadwal_kelas_matkul_fk_3')->references('id')->on('m_hari')->cascadeOnDelete()->onUpdate('cascade');
            $table->foreign('id_ruangan', 'jadwal_kelas_matkul_fk_4')->references('id')->on('m_ruangan')->cascadeOnDelete()->onUpdate('cascade');
            $table->foreign('id_prodi', 'jadwal_kelas_matkul_m_prodi_fk')->references('id')->on('m_prodi')->cascadeOnDelete()->onUpdate('cascade');
            $table->foreign('id_prodi_kelas', 'jadwal_kelas_matkul_m_prodi_kelas_fk')->references('id')->on('m_prodi_kelas')->cascadeOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_kelas_matkul');
    }
};