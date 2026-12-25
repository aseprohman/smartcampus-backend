<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cp_jadwal_config_main', function (Blueprint $table) {
            $table->increments('id');
            $table->string('key_config', 50)->nullable();
            $table->string('value_char', 50)->nullable();
            $table->smallInteger('value_int')->nullable();
            $table->boolean('value_bool')->nullable();
            $table->string('value_jam')->nullable();
            $table->date('value_date')->nullable();
            $table->string('label', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cp_jadwal_config_main');
    }
};