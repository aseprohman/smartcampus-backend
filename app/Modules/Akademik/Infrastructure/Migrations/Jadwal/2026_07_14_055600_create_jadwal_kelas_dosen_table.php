<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_kelas_dosen', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_jadwal_kelas_matkul')->nullable();
            $table->smallInteger('id_dosen')->nullable();
            $table->boolean('is_primary')->nullable()->default(true);
            $table->boolean('is_upload')->nullable()->default(false);
            $table->string('id_aktivitas_mengajar', 100)->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->foreign('id_jadwal_kelas_matkul', 'jadwal_kelas_dosen_fk')->references('id')->on('jadwal_kelas_matkul')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_dosen', 'jadwal_kelas_dosen_fk_2')->references('id')->on('dosen_staff')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_kelas_dosen');
    }
};