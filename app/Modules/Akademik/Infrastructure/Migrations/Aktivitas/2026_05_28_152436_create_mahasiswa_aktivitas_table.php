<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswa_aktivitas', function (Blueprint $table) {
            $table->increments('id');
            $table->boolean('is_flagship')->nullable();
            $table->boolean('is_kelompok')->nullable();
            $table->smallInteger('id_jenis_aktivitas')->nullable();
            $table->smallInteger('id_prodi');
            $table->smallInteger('id_tahun_akademik');
            $table->string('judul', 700);
            $table->string('keterangan', 300)->nullable();
            $table->string('lokasi', 300)->nullable();
            $table->string('sk_tugas', 50)->nullable();
            $table->date('tanggal_sk_tugas')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('id_feeder', 50)->nullable();
            $table->boolean('is_approved')->nullable();
            $table->json('datas')->nullable();
            $table->boolean('is_mbkm')->nullable();
            $table->string('jenis_anggota', 50)->nullable();
            $table->boolean('is_upload')->nullable()->default(false);
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->index(['id_prodi', 'id_tahun_akademik'], 'mahasiswa_aktivitas_id_prodi_idx');
            $table->unique('id_feeder', 'mahasiswa_aktivitas_un');
            $table->foreign('id_jenis_aktivitas', 'mahasiswa_aktivitas_fk')->references('id')->on('m_jenis_aktivitas')->cascadeOnDelete()->onUpdate('cascade');
            $table->foreign('id_prodi', 'mahasiswa_aktivitas_fk_1')->references('id')->on('m_prodi')->cascadeOnDelete()->onUpdate('cascade');
            $table->foreign('id_tahun_akademik', 'mahasiswa_aktivitas_fk_2')->references('id')->on('m_tahun_akademik')->cascadeOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswa_aktivitas');
    }
};
