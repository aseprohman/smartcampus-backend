<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_prodi_all', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_perguruan_tinggi')->nullable();
            $table->string('kode', 50)->nullable();
            $table->string('prodi', 100)->nullable();
            $table->string('status', 10)->nullable();
            $table->smallInteger('id_jenjang_pendidikan')->nullable();
            $table->string('id_feeder', 50)->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->unique('id_feeder', 'm_prodi_all_un');
            $table->foreign('id_perguruan_tinggi', 'm_prodi_all_fk')->references('id')->on('m_perguruan_tinggi')->cascadeOnDelete()->onUpdate('cascade');
            $table->foreign('id_jenjang_pendidikan', 'm_prodi_all_fk_1')->references('id')->on('m_jenjang_pendidikan')->cascadeOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_prodi_all');
    }
};