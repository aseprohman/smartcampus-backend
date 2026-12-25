<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswa_nilai_matkul', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_mahasiswa');
            $table->smallInteger('id_tahun_akademik');
            $table->integer('id_matkul');
            $table->float('nilai')->nullable();
            $table->float('bobot');
            $table->string('grade', 3);
            $table->boolean('is_lulus')->nullable()->default(false);
            $table->boolean('is_publish')->nullable()->default(false);
            $table->boolean('is_final')->nullable()->default(false);
            $table->smallInteger('semester')->nullable();
            $table->integer('id_krs_mahasiswa_matkul')->nullable();
            $table->boolean('is_upload')->nullable()->default(false);
            $table->boolean('is_konversi')->nullable()->default(false);
            $table->integer('id_mahasiswa_konversi_nilai')->nullable();
            $table->boolean('is_transfer')->nullable()->default(false);
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->unique('id_krs_mahasiswa_matkul', 'uq_feeder_sync_mahasiswa_nilai_matkul');
            $table->foreign('id_mahasiswa', 'mahasiswa_nilai_matkul_fk')->references('id')->on('mahasiswa')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_krs_mahasiswa_matkul', 'mahasiswa_nilai_matkul_fk5')->references('id')->on('krs_mahasiswa_matkul')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_tahun_akademik', 'mahasiswa_nilai_matkul_fk_1')->references('id')->on('m_tahun_akademik')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_matkul', 'mahasiswa_nilai_matkul_fk_2')->references('id')->on('m_matkul')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_mahasiswa_konversi_nilai', 'mahasiswa_nilai_matkul_mahasiswa_konversi_nilai_fk')->references('id')->on('mahasiswa_konversi_nilai')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswa_nilai_matkul');
    }
};