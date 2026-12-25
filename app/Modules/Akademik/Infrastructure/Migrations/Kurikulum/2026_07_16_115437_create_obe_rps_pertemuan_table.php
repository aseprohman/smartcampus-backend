<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obe_rps_pertemuan', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_obe_rps');
            $table->smallInteger('minggu_ke');
            $table->string('materi', 500);
            $table->string('metode', 200)->nullable();
            $table->string('aktivitas', 500)->nullable();
            $table->integer('estimasi_waktu')->nullable();
            $table->boolean('is_assesment')->nullable()->default(false);
            $table->smallInteger('id_obe_metode_assesment')->nullable();
            $table->boolean('is_group_based')->nullable();
            $table->boolean('is_rubric_based')->nullable();
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();
            $table->foreign('id_obe_metode_assesment', 'obe_rps_pertemuan_obe_metode_assesment_fk')->references('id')->on('obe_metode_assesment')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_obe_rps', 'obe_rps_pertemuan_rps_fk')->references('id')->on('obe_rps')->cascadeOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obe_rps_pertemuan');
    }
};