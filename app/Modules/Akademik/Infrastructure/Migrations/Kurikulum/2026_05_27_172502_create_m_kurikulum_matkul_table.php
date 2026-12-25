<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_kurikulum_matkul', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_kurikulum');
            $table->smallInteger('id_matkul');
            $table->smallInteger('semester');
            $table->json('info')->nullable();
            $table->boolean('is_upload')->nullable()->default(false);
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->index('id_kurikulum', 'm_kurikulum_matkul_id_kurikulum_idx');
            $table->foreign('id_kurikulum', 'm_kurikulum_matkul_fk')->references('id')->on('m_kurikulum')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_matkul', 'm_kurikulum_matkul_fk2')->references('id')->on('m_matkul')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_kurikulum_matkul');
    }
};