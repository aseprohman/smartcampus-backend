<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obe_metode_assesment', function (Blueprint $table) {
            $table->increments('id');
            $table->string('metode', 50);
            $table->string('deskripsi', 300)->nullable();
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();
            $table->boolean('is_lock')->nullable()->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obe_metode_assesment');
    }
};