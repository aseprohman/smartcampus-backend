<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_kurikulum_dokumen', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_kurikulum');
            $table->integer('id_file');
            $table->string('keterangan', 50)->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->index('id_kurikulum', 'm_kurikulum_dokumen_id_kurikulum_idx');
            $table->foreign('id_kurikulum', 'm_kurikulum_dokumen_fk')->references('id')->on('m_kurikulum')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_file', 'm_kurikulum_dokumen_fk_1')->references('id')->on('file')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_kurikulum_dokumen');
    }
};