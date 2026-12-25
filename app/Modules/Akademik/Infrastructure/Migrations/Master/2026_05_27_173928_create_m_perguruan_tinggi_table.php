<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_perguruan_tinggi', function (Blueprint $table) {
            $table->increments('id');
            $table->string('kode', 50)->nullable();
            $table->string('nama_pt', 100)->nullable();
            $table->string('nama_singkat', 100)->nullable();
            $table->string('id_feeder', 50)->nullable();
            $table->timestamp('created_at', 0)->nullable()->useCurrent();
            $table->timestamp('updated_at', 0)->nullable();
            $table->unique('id_feeder', 'm_perguruan_tinggi_un');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_perguruan_tinggi');
    }
};