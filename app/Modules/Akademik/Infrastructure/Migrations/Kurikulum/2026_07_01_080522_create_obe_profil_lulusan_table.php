<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obe_profil_lulusan', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_kurikulum');
            $table->string('kode', 30);
            $table->string('profil_lulusan', 200);
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at', 0)->nullable()->useCurrent();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();
            $table->foreign('id_kurikulum', 'obe_profil_lulusan_kurikulum_fk')->references('id')->on('m_kurikulum')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obe_profil_lulusan');
    }
};