<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_password_reset_tokens', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_iam_users');
            $table->string('token_hash', 255);
            $table->string('status', 32)->default('pending');
            $table->timestampTz('requested_at', 0)->useCurrent();
            $table->timestampTz('expires_at', 0);
            $table->timestampTz('used_at', 0)->nullable();
            $table->timestampTz('revoked_at', 0)->nullable();
            $table->uuid('correlation_id')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();

            $table->unique('token_hash', 'iam_password_reset_tokens_token_hash_unique');
            $table->index('correlation_id', 'iam_password_reset_tokens_correlation_id_index');
            $table->index('expires_at', 'iam_password_reset_tokens_expires_at_index');
            $table->index('revoked_at', 'iam_password_reset_tokens_revoked_at_index');
            $table->index('status', 'iam_password_reset_tokens_status_index');
            $table->index('used_at', 'iam_password_reset_tokens_used_at_index');
            $table->index('id_iam_users', 'iam_password_reset_tokens_user_id_index');
            $table->foreign('id_iam_users', 'iam_password_reset_tokens_id_iam_users_foreign')
                ->references('id')->on('iam_users')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_password_reset_tokens');
    }
};
