<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswa_konversi_nilai', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_mahasiswa_konversi')->nullable();
            $table->string('kode_mk_asal', 20)->nullable();
            $table->string('mk_asal', 100)->nullable();
            $table->smallInteger('sks_asal')->nullable();
            $table->float('nilai_asal')->nullable();
            $table->integer('id_matkul')->nullable();
            $table->float('nilai')->nullable();
            $table->string('grade', 5)->nullable();
            $table->smallInteger('sks')->nullable();
            $table->string('nilai_huruf_asal', 3)->nullable();
            $table->string('id_feeder', 50)->nullable();
            $table->string('id_transfer', 50)->nullable();
            $table->string('id_konversi_aktivitas', 50)->nullable();
            $table->string('id_anggota', 50)->nullable();
            $table->boolean('is_kampus_merdeka')->nullable()->default(false);
            $table->smallInteger('id_tahun_akademik')->nullable();
            $table->boolean('is_upload')->nullable()->default(false);
            $table->smallInteger('nilai_angka')->nullable();
            $table->boolean('is_copy')->nullable()->default(false);
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->unique(['id_mahasiswa_konversi', 'id_matkul'], 'uq_feeder_sync_mahasiswa_konversi_nilai');
            $table->foreign('id_mahasiswa_konversi', 'mahasiswa_konversi_nilai_fk')->references('id')->on('mahasiswa_konversi')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_matkul', 'mahasiswa_konversi_nilai_fk2')->references('id')->on('m_matkul')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_tahun_akademik', 'mahasiswa_konversi_nilai_fk3')->references('id')->on('m_tahun_akademik')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswa_konversi_nilai');
    }
};