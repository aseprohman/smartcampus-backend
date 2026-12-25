<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_tahun_akademik', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('tahun_1');
            $table->smallInteger('tahun_2');
            $table->string('jenis');
            $table->boolean('is_active')->nullable()->default(false);
            $table->string('id_feeder', 50)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->index('tahun_1', 'm_tahun_akademik_tahun_1_idx');
            $table->unique('id_feeder', 'm_tahun_akademik_un');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_tahun_akademik');
    }
};