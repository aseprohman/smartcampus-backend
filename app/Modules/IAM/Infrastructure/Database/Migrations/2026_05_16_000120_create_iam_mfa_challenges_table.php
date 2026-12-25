<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_mfa_challenges', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_iam_users');
            $table->unsignedInteger('id_iam_mfa_methods')->nullable();
            $table->uuid('id_oauth_clients')->nullable();
            $table->string('token_hash', 255);
            $table->string('challenge_type', 32);
            $table->string('status', 32)->default('pending');
            $table->smallInteger('attempt_count')->default(0);
            $table->smallInteger('max_attempts')->nullable();
            $table->timestampTz('issued_at', 0)->useCurrent();
            $table->timestampTz('expires_at', 0);
            $table->timestampTz('used_at', 0)->nullable();
            $table->timestampTz('consumed_at', 0)->nullable();
            $table->timestampTz('revoked_at', 0)->nullable();
            $table->uuid('correlation_id')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();

            $table->unique('token_hash', 'iam_mfa_challenges_token_hash_unique');
            $table->index('challenge_type', 'iam_mfa_challenges_challenge_type_index');
            $table->index('consumed_at', 'iam_mfa_challenges_consumed_at_index');
            $table->index('correlation_id', 'iam_mfa_challenges_correlation_id_index');
            $table->index('expires_at', 'iam_mfa_challenges_expires_at_index');
            $table->index('id_iam_mfa_methods', 'iam_mfa_challenges_id_iam_mfa_methods_index');
            $table->index('id_iam_users', 'iam_mfa_challenges_id_iam_users_index');
            $table->index('id_oauth_clients', 'iam_mfa_challenges_id_oauth_clients_index');
            $table->index('revoked_at', 'iam_mfa_challenges_revoked_at_index');
            $table->index('status', 'iam_mfa_challenges_status_index');
            $table->index('used_at', 'iam_mfa_challenges_used_at_index');
            $table->foreign('id_iam_mfa_methods', 'iam_mfa_challenges_id_iam_mfa_methods_foreign')
                ->references('id')->on('iam_mfa_methods')
                ->nullOnDelete();
            $table->foreign('id_iam_users', 'iam_mfa_challenges_id_iam_users_foreign')
                ->references('id')->on('iam_users')
                ->cascadeOnDelete();
            $table->foreign('id_oauth_clients', 'iam_mfa_challenges_id_oauth_clients_foreign')
                ->references('id')->on('oauth_clients')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_mfa_challenges');
    }
};
