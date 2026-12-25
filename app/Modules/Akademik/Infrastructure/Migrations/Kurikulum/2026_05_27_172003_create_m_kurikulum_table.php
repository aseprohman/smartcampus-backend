<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_kurikulum', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_prodi');
            $table->string('kurikulum', 100);
            $table->smallInteger('tahun');
            $table->smallInteger('studi_ideal');
            $table->smallInteger('studi_max')->nullable();
            $table->json('info')->nullable();
            $table->boolean('is_active')->nullable();
            $table->smallInteger('sks_wajib')->nullable();
            $table->smallInteger('sks_pilihan')->nullable();
            $table->smallInteger('sks_lulus')->nullable();
            $table->string('id_feeder', 50)->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->date('mulai_berlaku')->nullable();
            $table->unique('id_feeder', 'm_kurikulum_un');
            $table->foreign('id_prodi', 'm_kurikulum_fk')->references('id')->on('m_prodi')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_kurikulum');
    }
};