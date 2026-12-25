<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_nilai_bobot', function (Blueprint $table) {
            $table->increments('id');
            $table->float('nilai_min')->nullable();
            $table->float('nilai_max')->nullable();
            $table->float('bobot')->nullable();
            $table->string('grade', 5)->nullable();
            $table->string('predikat_ind', 30)->nullable();
            $table->string('predikat_eng', 30)->nullable();
            $table->boolean('is_lulus')->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_akhir')->nullable();
            $table->smallInteger('id_prodi')->nullable();
            $table->string('id_feeder', 50)->nullable();
            $table->boolean('is_upload')->nullable()->default(false);
            $table->unique('id_feeder', 'uq_feeder_sync_m_nilai_bobot');
            $table->foreign('id_prodi', 'm_nilai_bobot_fk')->references('id')->on('m_prodi')->cascadeOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_nilai_bobot');
    }
};
