<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_users_mapping', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_iam_users');
            $table->unsignedInteger('id_mahasiswa')->nullable();
            $table->unsignedInteger('id_dosen_staff')->nullable();
            $table->unsignedInteger('id_pmb_calon')->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();

            $table->unique('id_iam_users', 'iam_users_mapping_user_unique');
            $table->unique('id_mahasiswa', 'iam_users_mapping_mahasiswa_unique');
            $table->unique('id_dosen_staff', 'iam_users_mapping_dosen_staff_unique');
            $table->unique('id_pmb_calon', 'iam_users_mapping_pmb_calon_unique');

            $table->foreign('id_iam_users', 'iam_users_mapping_user_fk')
                ->references('id')->on('iam_users')
                ->cascadeOnDelete();
            $table->foreign('id_mahasiswa', 'iam_users_mapping_mahasiswa_fk')
                ->references('id')->on('mahasiswa')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_dosen_staff', 'iam_users_mapping_dosen_staff_fk')
                ->references('id')->on('dosen_staff')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_pmb_calon', 'iam_users_mapping_pmb_calon_fk')
                ->references('id')->on('pmb_calon')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_users_mapping');
    }
};
