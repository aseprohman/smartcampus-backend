<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obe_cpl', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_kurikulum');
            $table->string('kode', 30);
            $table->smallInteger('id_obe_kategori');
            $table->string('deskripsi', 500);
            $table->smallInteger('level_kkni')->nullable();
            $table->string('taksonomi', 100)->nullable();
            $table->smallInteger('urutan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();
            $table->index(['id_kurikulum', 'id_obe_kategori'], 'obe_cpl_id_kurikulum_idx');
            $table->foreign('id_kurikulum', 'obe_cpl_kurikulum_fk')->references('id')->on('m_kurikulum')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_obe_kategori', 'obe_cpl_obe_kategori_fk')->references('id')->on('obe_kategori')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obe_cpl');
    }
};