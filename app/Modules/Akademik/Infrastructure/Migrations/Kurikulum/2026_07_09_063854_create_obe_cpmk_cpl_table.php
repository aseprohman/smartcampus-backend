<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obe_cpmk_cpl', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_obe_cpmk');
            $table->integer('id_obe_cpl');
            $table->decimal('bobot_kontribusi', 15, 2);
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->foreign('id_obe_cpl', 'obe_cpmk_cpl_cpl_fk')->references('id')->on('obe_cpl')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_obe_cpmk', 'obe_cpmk_cpl_cpmk_fk')->references('id')->on('obe_cpmk')->cascadeOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obe_cpmk_cpl');
    }
};