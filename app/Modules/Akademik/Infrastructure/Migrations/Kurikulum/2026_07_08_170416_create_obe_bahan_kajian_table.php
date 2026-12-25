<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obe_bahan_kajian', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_kurikulum');
            $table->string('nama_bahan_kajian', 200);
            $table->text('deskripsi')->nullable();
            $table->string('kelompok', 100)->nullable();
            $table->integer('id_file')->nullable();
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();
            $table->foreign('id_file', 'obe_bahan_kajian_file_fk')->references('id')->on('file')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_kurikulum', 'obe_bahan_kajian_kurikulum_fk')->references('id')->on('m_kurikulum')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obe_bahan_kajian');
    }
};