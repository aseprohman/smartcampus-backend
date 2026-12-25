<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obe_rps_pertemuan_cpmk', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_obe_rps_pertemuan')->nullable();
            $table->smallInteger('id_obe_cpmk_cpl')->nullable();
            $table->smallInteger('id_obe_sub_cpmk')->nullable();
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();
            $table->foreign('id_obe_cpmk_cpl', 'obe_rps_pertemuan_cpmk_obe_cpmk_cpl_fk')->references('id')->on('obe_cpmk_cpl')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_obe_rps_pertemuan', 'obe_rps_pertemuan_cpmk_obe_rps_pertemuan_fk')->references('id')->on('obe_rps_pertemuan')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_obe_sub_cpmk', 'obe_rps_pertemuan_cpmk_obe_sub_cpmk_fk')->references('id')->on('obe_sub_cpmk')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obe_rps_pertemuan_cpmk');
    }
};