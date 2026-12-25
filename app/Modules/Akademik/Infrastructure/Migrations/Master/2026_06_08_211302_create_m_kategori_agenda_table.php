<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_kategori_agenda', function (Blueprint $table) {
            $table->increments('id');
            $table->string('kategori_agenda', 50);
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_kategori_agenda');
    }
};