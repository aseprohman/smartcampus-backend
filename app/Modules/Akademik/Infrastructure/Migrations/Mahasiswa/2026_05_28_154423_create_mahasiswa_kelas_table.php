<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswa_kelas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('kelas', 100)->nullable();
            $table->smallInteger('jumlah')->nullable();
            $table->smallInteger('id_program_kuliah')->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->foreign('id_program_kuliah', 'mahasiswa_kelas_fk')->references('id')->on('program_kuliah')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswa_kelas');
    }
};