<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_mfa_methods', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_iam_users');
            $table->string('method_type', 32);
            $table->string('label', 150)->nullable();
            $table->string('channel', 32)->nullable();
            $table->string('identifier', 255)->nullable();
            $table->string('status', 32)->default('active');
            $table->boolean('is_primary')->default(false);
            $table->timestampTz('verified_at', 0)->nullable();
            $table->timestampTz('last_used_at', 0)->nullable();
            $table->timestampTz('expires_at', 0)->nullable();
            $table->timestampTz('revoked_at', 0)->nullable();
            $table->uuid('correlation_id')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();

            $table->index('correlation_id', 'iam_mfa_methods_correlation_id_index');
            $table->index('expires_at', 'iam_mfa_methods_expires_at_index');
            $table->index('method_type', 'iam_mfa_methods_method_type_index');
            $table->index('revoked_at', 'iam_mfa_methods_revoked_at_index');
            $table->index('status', 'iam_mfa_methods_status_index');
            $table->index('id_iam_users', 'iam_mfa_methods_user_id_index');
            $table->foreign('id_iam_users', 'iam_mfa_methods_id_iam_users_foreign')
                ->references('id')->on('iam_users')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_mfa_methods');
    }
};
