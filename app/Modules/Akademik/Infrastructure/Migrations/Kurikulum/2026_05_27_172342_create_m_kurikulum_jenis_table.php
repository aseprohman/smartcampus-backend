<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_kurikulum_jenis', function (Blueprint $table) {
            $table->increments('id');
            $table->string('jenis', 100);
            $table->string('keterangan', 200)->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
            $table->timestamp('deleted_at', 0)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_kurikulum_jenis');
    }
};