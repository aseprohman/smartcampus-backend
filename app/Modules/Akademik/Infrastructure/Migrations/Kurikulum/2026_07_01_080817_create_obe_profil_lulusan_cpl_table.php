<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obe_profil_lulusan_cpl', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_obe_profil_lulusan');
            $table->integer('id_obe_cpl');
            $table->decimal('bobot_kontribusi', 15, 2)->nullable();
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->index(['id_obe_profil_lulusan', 'id_obe_cpl'], 'obe_profil_lulusan_cpl_id_obe_profil_lulusan_idx');
            $table->foreign('id_obe_cpl', 'obe_profil_lulusan_cpl_cpl_fk')->references('id')->on('obe_cpl')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_obe_profil_lulusan', 'obe_profil_lulusan_cpl_profil_lulusan_fk')->references('id')->on('obe_profil_lulusan')->cascadeOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obe_profil_lulusan_cpl');
    }
};