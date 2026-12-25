<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mahasiswa_aktivitas_logbook')) {
            return;
        }

        Schema::create('mahasiswa_aktivitas_logbook', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_mahasiswa_aktivitas_personel')->nullable();
            $table->boolean('is_harian')->nullable()->default(true);
            $table->date('tanggal')->nullable();
            $table->date('sampai')->nullable();
            $table->string('uraian_aktivitas', 300)->nullable();
            $table->string('kendala', 300)->nullable();
            $table->string('notes', 300)->nullable();
            $table->boolean('is_hadir')->nullable()->default(true);
            $table->string('alasan_absen', 200)->nullable();
            $table->string('created_by', 200)->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->foreign('id_mahasiswa_aktivitas_personel', 'mahasiswa_aktivitas_logbook_mahasiswa_aktivitas_personel_fk')->references('id')->on('mahasiswa_aktivitas_personel')->cascadeOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        // The table predates this repository migration and may contain live data.
    }
};
