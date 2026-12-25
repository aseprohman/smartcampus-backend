<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username', 64);
            $table->string('email', 255);
            $table->string('password_hash', 255);
            $table->string('status', 32)->default('active');
            $table->string('user_type', 32)->default('user');
            $table->boolean('is_system')->default(false);
            $table->boolean('is_assignable')->default(true);
            $table->unsignedInteger('id_iam_password_policies')->nullable();
            $table->timestampTz('email_verified_at', 0)->nullable();
            $table->timestampTz('last_login_at', 0)->nullable();
            $table->timestampTz('locked_at', 0)->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->jsonb('metadata')->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->uuid('deleted_by')->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();

            $table->unique('email', 'iam_users_email_unique');
            $table->unique('username', 'iam_users_username_unique');
            $table->index('id_iam_password_policies', 'iam_users_id_iam_password_policies_index');
            $table->index('status', 'iam_users_status_index');
            $table->index('user_type', 'iam_users_user_type_index');
            $table->foreign('id_iam_password_policies', 'iam_users_id_iam_password_policies_foreign')
                ->references('id')->on('iam_password_policies')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_users');
    }
};
