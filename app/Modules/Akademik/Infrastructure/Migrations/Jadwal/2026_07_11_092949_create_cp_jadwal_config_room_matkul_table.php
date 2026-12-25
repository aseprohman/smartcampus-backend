<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cp_jadwal_config_room_matkul', function (Blueprint $table) {
            $table->increments('id');
            $table->string('start_time')->nullable();
            $table->string('end_time')->nullable();
            $table->smallInteger('id_ruangan')->nullable();
            $table->smallInteger('id_matkul')->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->foreign('id_matkul', 'cp_jadwal_config_room_matkul_m_matkul_fk')->references('id')->on('m_matkul')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_ruangan', 'cp_jadwal_config_room_matkul_m_ruangan_fk')->references('id')->on('m_ruangan')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cp_jadwal_config_room_matkul');
    }
};