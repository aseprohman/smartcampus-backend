<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dosen_seting_sks', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_dosen');
            $table->smallInteger('sks')->nullable();
            $table->smallInteger('id_tahun_akademik')->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->unique(['id_dosen', 'id_tahun_akademik'], 'dosen_seting_sks_unique_active_idx');
            $table->foreign('id_dosen', 'dosen_bkd_dosen_staff_fk')->references('id')->on('dosen_staff')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_tahun_akademik', 'dosen_bkd_m_tahun_akademik_fk')->references('id')->on('m_tahun_akademik')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dosen_seting_sks');
    }
};