<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('studi_transkrip', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_mahasiswa')->nullable();
            $table->string('nomor_ijasah', 30)->nullable();
            $table->string('nomor_transkrip', 30)->nullable();
            $table->date('tgl_lulus')->nullable();
            $table->smallInteger('total_sks')->nullable();
            $table->float('ipk')->nullable();
            $table->string('judul_ind', 300)->nullable();
            $table->string('judul_en', 300)->nullable();
            $table->string('kota', 50)->nullable();
            $table->date('tanggal')->nullable();
            $table->string('ketua_baak', 50)->nullable();
            $table->string('nidn_baak', 20)->nullable();
            $table->boolean('is_final')->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->smallInteger('jalur')->nullable();
            $table->date('bimbingan_awal')->nullable();
            $table->date('bimbingan_akhir')->nullable();
            $table->string('keterangan', 300)->nullable();
            $table->string('skhun', 100)->nullable();
            $table->string('no_peserta_ujian', 50)->nullable();
            $table->string('sert_prof', 50)->nullable();
            $table->string('a_pindah_mhs_asing', 300)->nullable();
            $table->integer('id_pt_asal')->nullable();
            $table->integer('id_prodi_asal')->nullable();
            $table->string('bidang_mayor', 100)->nullable();
            $table->string('bidang_minor', 100)->nullable();
            $table->string('no_sertifikat_profesi', 50)->nullable();
            $table->unique('id_mahasiswa', 'uq_feeder_sync_studi_transkrip');
            $table->foreign('id_mahasiswa', 'studi_transkrip_fk')->references('id')->on('mahasiswa')->cascadeOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('studi_transkrip');
    }
};