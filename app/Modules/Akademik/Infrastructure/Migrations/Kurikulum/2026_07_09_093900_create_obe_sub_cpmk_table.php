<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obe_sub_cpmk', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_obe_cpmk_cpl')->nullable();
            $table->string('kode', 50);
            $table->string('deskripsi', 500);
            $table->string('indikator', 500)->nullable();
            $table->smallInteger('bobot_cpmk')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();
            $table->foreign('id_obe_cpmk_cpl', 'obe_sub_cpmk_obe_cpmk_cpl_fk')->references('id')->on('obe_cpmk_cpl')->restrictOnDelete()->onUpdate('cascade');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE obe_sub_cpmk ADD CONSTRAINT obe_sub_cpmk_bobot_cpmk_chk CHECK (bobot_cpmk > 0 AND bobot_cpmk <= 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('obe_sub_cpmk');
    }
};
