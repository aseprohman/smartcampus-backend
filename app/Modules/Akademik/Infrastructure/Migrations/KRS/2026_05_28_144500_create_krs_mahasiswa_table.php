<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('krs_mahasiswa', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_prodi');
            $table->integer('id_mahasiswa');
            $table->smallInteger('id_tahun_akademik');
            $table->boolean('is_approve')->nullable();
            $table->boolean('is_mbkm')->nullable()->default(false);
            $table->string('keterangan', 200)->nullable();
            $table->timestamp('tgl_approve', 0)->nullable();
            $table->timestamp('created_at', 0)->nullable()->useCurrent();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->string('status')->nullable()->default('draft');
            $table->foreign('id_mahasiswa', 'krs_mahasiswa_fk')->references('id')->on('mahasiswa')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_prodi', 'krs_mahasiswa_fk2')->references('id')->on('m_prodi')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_tahun_akademik', 'krs_mahasiswa_fk_1')->references('id')->on('m_tahun_akademik')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('krs_mahasiswa');
    }
};