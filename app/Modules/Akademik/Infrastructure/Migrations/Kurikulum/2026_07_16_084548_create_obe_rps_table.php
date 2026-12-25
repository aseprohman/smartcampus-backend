<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obe_rps', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_kurikulum_matkul');
            $table->smallInteger('id_tahun_akademik')->nullable();
            $table->integer('id_dosen_staff_penyusun')->nullable();
            $table->string('kode_dokumen', 50)->nullable();
            $table->string('versi', 20)->nullable();
            $table->string('deskripsi', 500)->nullable();
            $table->json('pustaka')->nullable();
            $table->string('status', 30)->default('draft');
            $table->integer('id_dosen_staff_approved_by')->nullable();
            $table->timestampTz('approved_at', 0)->nullable();
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();
            $table->foreign('id_dosen_staff_approved_by', 'obe_rps_dosen_staff_approved_by_fk')->references('id')->on('dosen_staff')->nullOnDelete()->onUpdate('cascade');
            $table->foreign('id_dosen_staff_penyusun', 'obe_rps_dosen_staff_penyusun_fk')->references('id')->on('dosen_staff')->nullOnDelete()->onUpdate('cascade');
            $table->foreign('id_kurikulum_matkul', 'obe_rps_kurikulum_matkul_fk')->references('id')->on('m_kurikulum_matkul')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_tahun_akademik', 'obe_rps_tahun_akademik_fk')->references('id')->on('m_tahun_akademik')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obe_rps');
    }
};