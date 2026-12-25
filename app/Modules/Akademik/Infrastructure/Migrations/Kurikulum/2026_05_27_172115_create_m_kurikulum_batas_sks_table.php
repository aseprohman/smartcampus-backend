<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_kurikulum_batas_sks', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_kurikulum');
            $table->float('ipk_start');
            $table->float('ipk_end');
            $table->smallInteger('jml_sks')->nullable();
            $table->string('keterangan', 200)->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->index('id_kurikulum', 'm_kurikulum_batas_sks_id_kurikulum_idx');
            $table->foreign('id_kurikulum', 'm_kurikulum_batas_sks_fk')->references('id')->on('m_kurikulum')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_kurikulum_batas_sks');
    }
};