<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obe_assesment_component', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('id_obe_rps');
            $table->smallInteger('id_obe_metode_assesment');
            $table->decimal('bobot_nilai_akhir', 15, 2);
            $table->decimal('skor_maksimal', 15, 2)->default(100);
            $table->boolean('is_rubric_based')->default(false);
            $table->boolean('is_group_task')->default(false);
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();
            $table->foreign('id_obe_metode_assesment', 'obe_assessment_component_obe_metode_assesment_fk')->references('id')->on('obe_metode_assesment')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_obe_rps', 'obe_assessment_component_obe_rps_fk')->references('id')->on('obe_rps')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obe_assesment_component');
    }
};