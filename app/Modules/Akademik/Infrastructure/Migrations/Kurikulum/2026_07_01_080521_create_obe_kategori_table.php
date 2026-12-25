<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obe_kategori', function (Blueprint $table) {
            $table->increments('id');
            $table->string('kode', 30)->nullable();
            $table->string('kategori', 100);
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obe_kategori');
    }
};