<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mahasiswa_aktivitas_logbook_dokumentasi')) {
            return;
        }

        Schema::create('mahasiswa_aktivitas_logbook_dokumentasi', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_mahasiswa_aktivitas_logbook')->nullable();
            $table->integer('id_file')->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->foreign('id_file', 'mahasiswa_aktivitas_logbook_dokumentasi_file_fk')->references('id')->on('file')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_mahasiswa_aktivitas_logbook', 'mahasiswa_aktivitas_logbook_dokumentasi_mahasiswa_aktivitas_log')->references('id')->on('mahasiswa_aktivitas_logbook')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        // The table predates this repository migration and may contain live data.
    }
};
