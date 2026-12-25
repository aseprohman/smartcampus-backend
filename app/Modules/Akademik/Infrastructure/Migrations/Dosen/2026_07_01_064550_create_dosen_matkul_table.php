<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dosen_matkul', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_dosen');
            $table->smallInteger('id_matkul');
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->unique(['id_dosen', 'id_matkul'], 'dosen_matkul_un');
            $table->foreign('id_dosen', 'dosen_matkul_fk')->references('id')->on('dosen_staff')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_matkul', 'dosen_matkul_fk_1')->references('id')->on('m_matkul')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dosen_matkul');
    }
};