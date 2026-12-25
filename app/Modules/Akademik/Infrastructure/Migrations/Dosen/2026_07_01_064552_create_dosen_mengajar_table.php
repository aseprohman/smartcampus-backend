<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dosen_mengajar', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_dosen');
            $table->smallInteger('id_tahun_akademik');
            $table->smallInteger('id_matkul');
            $table->integer('id_jadwal_kelas_matkul');
            $table->string('nama_kelas', 20)->nullable();
            $table->smallInteger('rencana_pertemuan')->nullable();
            $table->smallInteger('realisasi_pertemuan')->nullable();
            $table->timestamp('created_at', 0)->nullable()->useCurrent();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->index('id_dosen', 'dosen_mengajar_id_dosen_idx');
            $table->index('id_tahun_akademik', 'dosen_mengajar_id_tahun_akademik_idx');
            $table->foreign('id_dosen', 'dosen_mengajar_fk')->references('id')->on('dosen_staff')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_tahun_akademik', 'dosen_mengajar_fk_1')->references('id')->on('m_tahun_akademik')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_matkul', 'dosen_mengajar_fk_2')->references('id')->on('m_matkul')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_jadwal_kelas_matkul', 'dosen_mengajar_fk_3')->references('id')->on('jadwal_kelas_matkul')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dosen_mengajar');
    }
};