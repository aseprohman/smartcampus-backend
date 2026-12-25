<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obe_cpmk', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_kurikulum_matkul');
            $table->string('kode', 30);
            $table->string('deskripsi', 500);
            $table->string('indikator', 500)->nullable();
            $table->decimal('bobot_cpl', 15, 2)->nullable();
            $table->smallInteger('urutan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();
            $table->foreign('id_kurikulum_matkul', 'obe_cpmk_kurikulum_matkul_fk')->references('id')->on('m_kurikulum_matkul')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obe_cpmk');
    }
};
