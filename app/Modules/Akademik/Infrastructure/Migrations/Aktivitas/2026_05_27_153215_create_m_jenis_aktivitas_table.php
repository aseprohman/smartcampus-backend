<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_jenis_aktivitas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('jenis_aktivitas', 100);
            $table->boolean('kampus_merdeka')->nullable()->default(false);
            $table->smallInteger('id_feeder')->nullable();
            $table->boolean('is_mbkm')->nullable()->default(false);
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->unique('id_feeder', 'm_jenis_aktivitas_un');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_jenis_aktivitas');
    }
};
