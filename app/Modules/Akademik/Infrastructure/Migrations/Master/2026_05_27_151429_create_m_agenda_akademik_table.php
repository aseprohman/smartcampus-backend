<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_agenda_akademik', function (Blueprint $table) {
            $table->increments('id');
            $table->string('agenda_akademik', 100);
            $table->string('keterangan', 300)->nullable();
            $table->smallInteger('ordering')->nullable();
            $table->integer('id_kategori_agenda')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('keycode', 50)->nullable();
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();
            $table->foreign('id_kategori_agenda', 'm_agenda_akademik_m_kategori_agenda_fk')->references('id')->on('m_kategori_agenda')->nullOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_agenda_akademik');
    }
};