<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswa_konversi', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_mahasiswa');
            $table->boolean('is_valid')->nullable();
            $table->integer('id_pt_asal')->nullable();
            $table->integer('id_prodi_all')->nullable();
            $table->json('datas')->nullable();
            $table->string('notes', 400)->nullable();
            $table->integer('id_mahasiswa_aktivitas')->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->smallInteger('id_tahun_akademik')->nullable();
            $table->index('id_tahun_akademik', 'ix_mahasiswa_konversi_tahun_akademik');
            $table->unique(['id_mahasiswa', 'id_tahun_akademik'], 'uq_feeder_sync_mahasiswa_konversi');
            $table->foreign('id_mahasiswa', 'mahasiswa_konversi_fk')->references('id')->on('mahasiswa')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_pt_asal', 'mahasiswa_konversi_m_perguruan_tinggi_fk')->references('id')->on('m_perguruan_tinggi')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_prodi_all', 'mahasiswa_konversi_m_prodi_all_fk')->references('id')->on('m_prodi_all')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_mahasiswa_aktivitas', 'mahasiswa_konversi_mahasiswa_aktivitas_fk')->references('id')->on('mahasiswa_aktivitas')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_tahun_akademik', 'mahasiswa_konversi_tahun_akademik_fk')->references('id')->on('m_tahun_akademik')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswa_konversi');
    }
};