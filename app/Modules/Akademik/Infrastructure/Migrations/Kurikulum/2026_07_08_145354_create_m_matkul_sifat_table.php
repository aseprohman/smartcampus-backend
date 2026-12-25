<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_matkul_sifat', function (Blueprint $table) {
            $table->increments('id');
            $table->string('sifat', 100);
            $table->string('id_feeder', 50)->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
            $table->unique('id_feeder', 'm_matkul_sifat_un');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_matkul_sifat');
    }
};