<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_linked_identities', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_iam_users');
            $table->unsignedInteger('id_iam_identity_providers');
            $table->string('provider_subject', 255);
            $table->string('provider_email', 255)->nullable();
            $table->string('provider_username', 255)->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();

            $table->unique(['id_iam_identity_providers', 'provider_subject'], 'iam_linked_identities_provider_subject_unique');
            $table->unique(['id_iam_users', 'id_iam_identity_providers'], 'iam_linked_identities_user_provider_unique');
            $table->index('id_iam_identity_providers', 'iam_linked_identities_identity_provider_id_index');
            $table->index('provider_email', 'iam_linked_identities_provider_email_index');
            $table->index('id_iam_users', 'iam_linked_identities_user_id_index');
            $table->foreign('id_iam_users', 'iam_linked_identities_id_iam_users_foreign')
                ->references('id')->on('iam_users')
                ->cascadeOnDelete();
            $table->foreign('id_iam_identity_providers', 'iam_linked_identities_id_iam_identity_providers_foreign')
                ->references('id')->on('iam_identity_providers')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_linked_identities');
    }
};
