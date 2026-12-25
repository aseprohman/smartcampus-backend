<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_matkul', function (Blueprint $table) {
            $table->increments('id');
            $table->string('kode', 20)->nullable();
            $table->string('nama_matkul_ind', 100)->nullable();
            $table->string('singkatan_matkul_ind', 10)->nullable();
            $table->string('nama_matkul_eng', 100)->nullable();
            $table->string('singkatan_matkul_eng', 10)->nullable();
            $table->smallInteger('sks_teori')->nullable()->default(0);
            $table->smallInteger('sks_praktikum')->nullable()->default(0);
            $table->smallInteger('sks_praktikum_lapangan')->nullable()->default(0);
            $table->boolean('is_active')->nullable();
            $table->float('min_bobot')->nullable();
            $table->smallInteger('id_matkul_sifat')->nullable();
            $table->smallInteger('id_matkul_kelompok')->nullable();
            $table->smallInteger('id_kurikulum_jenis')->nullable();
            $table->json('info')->nullable();
            $table->smallInteger('sks_simulasi')->nullable()->default(0);
            $table->float('min_ipk')->nullable();
            $table->smallInteger('jml_pertemuan')->nullable();
            $table->smallInteger('semester')->nullable();
            $table->boolean('ada_sap')->nullable();
            $table->boolean('ada_silabus')->nullable();
            $table->boolean('ada_bahan_ajar')->nullable();
            $table->boolean('ada_acara_praktek')->nullable();
            $table->boolean('ada_diktat')->nullable();
            $table->string('id_feeder', 50)->nullable();
            $table->boolean('is_change')->nullable()->default(false);
            $table->smallInteger('id_prodi')->nullable();
            $table->smallInteger('is_wajib')->nullable()->default(1);
            $table->boolean('is_matkul_praktikum')->nullable()->default(false);
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->foreign('id_matkul_sifat', 'm_matkul_fk')->references('id')->on('m_matkul_sifat')->cascadeOnDelete()->onUpdate('cascade');
            $table->foreign('id_matkul_kelompok', 'm_matkul_fk_1')->references('id')->on('m_matkul_kelompok')->cascadeOnDelete()->onUpdate('cascade');
            $table->foreign('id_kurikulum_jenis', 'm_matkul_fk_2')->references('id')->on('m_kurikulum_jenis')->cascadeOnDelete()->onUpdate('cascade');
            $table->foreign('id_prodi', 'm_matkul_m_prodi_fk')->references('id')->on('m_prodi')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_matkul');
    }
};