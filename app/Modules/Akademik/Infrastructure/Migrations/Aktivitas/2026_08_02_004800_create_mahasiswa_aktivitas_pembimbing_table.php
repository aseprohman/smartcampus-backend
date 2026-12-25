<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Adoption migration: this table already exists on the live PostgreSQL database.
        if (Schema::hasTable('mahasiswa_aktivitas_pembimbing')) {
            return;
        }

        Schema::create('mahasiswa_aktivitas_pembimbing', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_mahasiswa_aktivitas')->nullable();
            $table->integer('id_pembimbing')->nullable();
            $table->smallInteger('pembimbing_ke')->nullable();
            $table->smallInteger('id_kategori_kegiatan')->nullable();
            $table->boolean('is_upload')->nullable()->default(false);
            $table->string('id_feeder', 50)->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->foreign('id_pembimbing', 'mahasiswa_aktivitas_pembimbing_fk1')->references('id')->on('dosen_staff')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_mahasiswa_aktivitas', 'mahasiswa_aktivitas_pembimbing_fk2')->references('id')->on('mahasiswa_aktivitas')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_kategori_kegiatan', 'mahasiswa_aktivitas_pembimbing_fk3')->references('id')->on('m_jenis_aktivitas')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        // Intentionally preserved: rollback must not drop a pre-existing live table.
    }
};
