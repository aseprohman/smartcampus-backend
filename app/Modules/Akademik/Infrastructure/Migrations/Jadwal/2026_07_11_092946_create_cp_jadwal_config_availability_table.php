<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cp_jadwal_config_availability', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_dosen')->nullable();
            $table->smallInteger('id_hari')->nullable();
            $table->string('start_time')->nullable();
            $table->string('end_time')->nullable();
            $table->boolean('is_available')->nullable();
            $table->foreign('id_dosen', 'cp_jadwal_availability_dosen_staff_fk')->references('id')->on('dosen_staff')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_hari', 'cp_jadwal_availability_m_hari_fk')->references('id')->on('m_hari')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cp_jadwal_config_availability');
    }
};