<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_identity_providers', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code', 64);
            $table->string('name', 150);
            $table->string('type', 64);
            $table->string('status', 32)->default('disabled');
            $table->text('issuer_url')->nullable();
            $table->text('authorization_url')->nullable();
            $table->text('token_url')->nullable();
            $table->text('userinfo_url')->nullable();
            $table->text('jwks_url')->nullable();
            $table->text('client_id')->nullable();
            $table->text('client_secret_encrypted')->nullable();
            $table->jsonb('scopes')->nullable();
            $table->jsonb('attribute_mapping')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->uuid('deleted_by')->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();

            $table->unique('code', 'iam_identity_providers_code_unique');
            $table->index('status', 'iam_identity_providers_status_index');
            $table->index('type', 'iam_identity_providers_type_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_identity_providers');
    }
};
