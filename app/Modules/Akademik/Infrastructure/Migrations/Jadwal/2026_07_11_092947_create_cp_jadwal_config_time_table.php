<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cp_jadwal_config_time', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_prodi')->nullable();
            $table->smallInteger('id_prodi_kelas')->nullable();
            $table->smallInteger('id_hari')->nullable();
            $table->string('start_time')->nullable();
            $table->string('end_time')->nullable();
            $table->boolean('is_unlisted')->nullable()->default(true);
            $table->smallInteger('id_ruangan')->nullable();
            $table->foreign('id_hari', 'cp_jadwal_config_time_m_hari_fk')->references('id')->on('m_hari')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_prodi', 'cp_jadwal_config_time_m_prodi_fk')->references('id')->on('m_prodi')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_prodi_kelas', 'cp_jadwal_config_time_m_prodi_kelas_fk')->references('id')->on('m_prodi_kelas')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_ruangan', 'cp_jadwal_config_time_m_ruangan_fk')->references('id')->on('m_ruangan')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cp_jadwal_config_time');
    }
};