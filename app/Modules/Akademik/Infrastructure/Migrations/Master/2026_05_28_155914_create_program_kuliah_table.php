<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_kuliah', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_prodi')->nullable();
            $table->smallInteger('id_tahun_akademik')->nullable();
            $table->boolean('is_active')->nullable();
            $table->smallInteger('quotas')->nullable();
            $table->json('info')->nullable();
            $table->smallInteger('id_prodi_kelas')->nullable();
            $table->smallInteger('id_kurikulum')->nullable();
            $table->smallInteger('target_mahasiswa')->nullable();
            $table->smallInteger('jml_ikut_seleksi')->nullable();
            $table->smallInteger('jml_lulus_seleksi')->nullable();
            $table->smallInteger('jml_daftar_ulang')->nullable();
            $table->smallInteger('jml_mundur')->nullable();
            $table->smallInteger('jml_mgu_pertemuan')->nullable();
            $table->date('tgl_awal')->nullable();
            $table->date('tgl_akhir')->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->unique(['id_prodi', 'id_tahun_akademik', 'id_prodi_kelas'], 'program_kuliah_unique_active_idx');
            $table->foreign('id_prodi', 'm_program_kuliah_fk')->references('id')->on('m_prodi')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_tahun_akademik', 'program_kuliah_fk2')->references('id')->on('m_tahun_akademik')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_prodi_kelas', 'program_kuliah_fk4')->references('id')->on('m_prodi_kelas')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_kurikulum', 'program_kuliah_fk5')->references('id')->on('m_kurikulum')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_kuliah');
    }
};