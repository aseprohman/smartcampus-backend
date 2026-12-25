<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_sessions', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_iam_users');
            $table->uuid('id_oauth_clients')->nullable();
            $table->string('token_hash', 255);
            $table->string('guard', 32)->default('web');
            $table->string('status', 32)->default('active');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('device_name', 150)->nullable();
            $table->timestampTz('last_activity_at', 0)->nullable();
            $table->timestampTz('expires_at', 0);
            $table->timestampTz('revoked_at', 0)->nullable();
            $table->uuid('correlation_id')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();

            $table->unique('token_hash', 'iam_sessions_token_hash_unique');
            $table->index('correlation_id', 'iam_sessions_correlation_id_index');
            $table->index('expires_at', 'iam_sessions_expires_at_index');
            $table->index('id_iam_users', 'iam_sessions_id_iam_users_index');
            $table->index('id_oauth_clients', 'iam_sessions_id_oauth_clients_index');
            $table->index('revoked_at', 'iam_sessions_revoked_at_index');
            $table->index('status', 'iam_sessions_status_index');
            $table->foreign('id_iam_users', 'iam_sessions_id_iam_users_foreign')
                ->references('id')->on('iam_users')
                ->cascadeOnDelete();
            $table->foreign('id_oauth_clients', 'iam_sessions_id_oauth_clients_foreign')
                ->references('id')->on('oauth_clients')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_sessions');
    }
};
