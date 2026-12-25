<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_user_profiles', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_iam_users');
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('full_name', 200)->nullable();
            $table->string('phone', 32)->nullable();
            $table->text('avatar_path')->nullable();
            $table->text('bio')->nullable();
            $table->string('locale', 16)->nullable();
            $table->string('timezone', 64)->nullable();
            $table->jsonb('metadata')->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->uuid('deleted_by')->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();

            $table->unique('id_iam_users', 'iam_user_profiles_user_id_unique');
            $table->index('full_name', 'iam_user_profiles_full_name_index');
            $table->index('id_iam_users', 'iam_user_profiles_user_id_index');
            $table->foreign('id_iam_users', 'iam_user_profiles_id_iam_users_foreign')
                ->references('id')->on('iam_users')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_user_profiles');
    }
};
