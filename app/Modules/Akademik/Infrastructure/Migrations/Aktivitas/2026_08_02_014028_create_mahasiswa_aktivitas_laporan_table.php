<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mahasiswa_aktivitas_laporan')) {
            return;
        }

        Schema::create('mahasiswa_aktivitas_laporan', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_mahasiswa_aktivitas')->nullable();
            $table->date('tanggal')->nullable();
            $table->boolean('is_akhir')->nullable();
            $table->json('datas')->nullable();
            $table->integer('id_file_laporan')->nullable();
            $table->boolean('is_approve_mentor')->nullable();
            $table->boolean('is_approve_pembimbing')->nullable();
            $table->string('notes', 300)->nullable();
            $table->string('created_by', 200)->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->foreign('id_file_laporan', 'mahasiswa_aktivitas_laporan_file_fk')->references('id')->on('file')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_mahasiswa_aktivitas', 'mahasiswa_aktivitas_laporan_mahasiswa_aktivitas_fk')->references('id')->on('mahasiswa_aktivitas')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        // The table predates this repository migration and may contain live data.
    }
};
