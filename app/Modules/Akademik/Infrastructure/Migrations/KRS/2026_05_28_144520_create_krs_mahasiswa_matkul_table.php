<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('krs_mahasiswa_matkul', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_krs_mahasiswa');
            $table->smallInteger('id_matkul');
            $table->smallInteger('sks');
            $table->integer('id_jadwal_kelas_matkul');
            $table->boolean('is_upload')->nullable()->default(false);
            $table->boolean('is_approve')->nullable();
            $table->string('notes', 300)->nullable();
            $table->boolean('is_mbkm')->nullable()->default(false);
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->string('status', 30)->nullable();
            $table->index('id_jadwal_kelas_matkul', 'krs_mahasiswa_matkul_id_jadwal_kelas_matkul_idx');
            $table->index('id_krs_mahasiswa', 'krs_mahasiswa_matkul_id_krs_mahasiswa_idx');
            $table->index('id_matkul', 'krs_mahasiswa_matkul_id_matkul_idx');
            $table->unique(['id_krs_mahasiswa', 'id_matkul', 'id_jadwal_kelas_matkul'], 'uq_feeder_sync_krs_mahasiswa_matkul');
            $table->foreign('id_krs_mahasiswa', 'krs_mahasiswa_matkul_fk')->references('id')->on('krs_mahasiswa')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_matkul', 'krs_mahasiswa_matkul_fk_1')->references('id')->on('m_matkul')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_jadwal_kelas_matkul', 'krs_mahasiswa_matkul_fk_2')->references('id')->on('jadwal_kelas_matkul')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('krs_mahasiswa_matkul');
    }
};