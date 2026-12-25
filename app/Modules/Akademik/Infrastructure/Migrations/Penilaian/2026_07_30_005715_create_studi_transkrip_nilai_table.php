<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('studi_transkrip_nilai', function (Blueprint $table) {
            $table->integer('id_matkul')->nullable();
            $table->float('bobot')->nullable();
            $table->string('grade', 3)->nullable();
            $table->boolean('is_lulus')->nullable()->default(false);
            $table->smallInteger('semester')->nullable();
            $table->integer('id_studi_transkrip')->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->smallInteger('nilai')->nullable();
            $table->smallInteger('sks')->nullable();
            $table->string('id_konversi_aktivitas', 50)->nullable();
            $table->string('id_nilai_transfer', 50)->nullable();
            $table->integer('id_jadwal_kelas_matkul')->nullable();
            $table->increments('id');
            $table->integer('id_mahasiswa')->nullable();
            $table->unique(['id_studi_transkrip', 'id_matkul'], 'uq_feeder_sync_studi_transkrip_nilai');
            $table->foreign('id_matkul', 'studi_transkrip_nilai_fk_1')->references('id')->on('m_matkul')->cascadeOnDelete()->onUpdate('cascade');
            $table->foreign('id_studi_transkrip', 'studi_transkrip_nilai_fk_2')->references('id')->on('studi_transkrip')->cascadeOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('studi_transkrip_nilai');
    }
};