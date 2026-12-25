<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswa_aktivitas_personel', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_mahasiswa_aktivitas');
            $table->integer('id_mahasiswa');
            $table->smallInteger('jenis_peran')->nullable();
            $table->string('id_feeder', 50)->nullable();
            $table->string('nama_jenis_peran', 30)->nullable();
            $table->string('id_anggota', 50)->nullable();
            $table->boolean('is_upload')->nullable()->default(false);
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->index('id_mahasiswa_aktivitas', 'mahasiswa_aktivitas_personel_id_mahasiswa_aktivitas_idx');
            $table->index('id_mahasiswa', 'mahasiswa_aktivitas_personel_id_mahasiswa_idx');
            $table->unique(['id_mahasiswa_aktivitas', 'id_mahasiswa', 'jenis_peran'], 'uq_feeder_sync_mahasiswa_aktivitas_personel');
            $table->foreign('id_mahasiswa_aktivitas', 'mahasiswa_aktivitas_personel_fk')->references('id')->on('mahasiswa_aktivitas')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_mahasiswa', 'mahasiswa_aktivitas_personel_fk_1')->references('id')->on('mahasiswa')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswa_aktivitas_personel');
    }
};
