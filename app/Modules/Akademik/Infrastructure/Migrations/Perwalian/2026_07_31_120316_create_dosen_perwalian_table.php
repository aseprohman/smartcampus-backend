<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dosen_perwalian', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_mahasiswa')->nullable();
            $table->integer('id_dosen')->nullable();
            $table->smallInteger('id_tahun_akademik')->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->foreign('id_dosen', 'dosen_perwalian_dosen_staff_fk')->references('id')->on('dosen_staff')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_tahun_akademik', 'dosen_perwalian_m_tahun_akademik_fk')->references('id')->on('m_tahun_akademik')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_mahasiswa', 'dosen_perwalian_mahasiswa_fk')->references('id')->on('mahasiswa')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dosen_perwalian');
    }
};