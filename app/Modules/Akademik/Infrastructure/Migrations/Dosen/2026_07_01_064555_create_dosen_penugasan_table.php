<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dosen_penugasan', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_dosen');
            $table->string('nomor', 50)->nullable();
            $table->date('tanggal')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->smallInteger('tahun');
            $table->date('tgl_create')->nullable();
            $table->date('tgl_ptk_keluar')->nullable();
            $table->smallInteger('id_stat_pegawai')->nullable();
            $table->smallInteger('id_jns_keluar')->nullable();
            $table->smallInteger('id_ikatan_kerja')->nullable();
            $table->string('id_registrasi_dosen', 50)->nullable();
            $table->string('id_prodi', 50)->nullable();
            $table->timestamp('created_at', 0)->nullable()->useCurrent();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->index('id_dosen', 'dosen_penugasan_id_dosen_idx');
            $table->foreign('id_dosen', 'dosen_penugasan_fk')->references('id')->on('dosen_staff')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_ikatan_kerja', 'dosen_penugasan_fk_1')->references('id')->on('m_ikatan_kerja')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dosen_penugasan');
    }
};