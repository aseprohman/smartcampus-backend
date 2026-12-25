<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_user_access_scopes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_iam_users');
            $table->unsignedInteger('id_iam_access_scope_types');
            $table->string('scope_value', 255);
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();

            $table->unique(['id_iam_users', 'id_iam_access_scope_types', 'scope_value'], 'iam_user_access_scopes_user_scope_unique');
            $table->index('id_iam_access_scope_types', 'iam_user_access_scopes_scope_type_id_index');
            $table->index('scope_value', 'iam_user_access_scopes_scope_value_index');
            $table->index('id_iam_users', 'iam_user_access_scopes_user_id_index');
            $table->foreign('id_iam_users', 'iam_user_access_scopes_id_iam_users_foreign')
                ->references('id')->on('iam_users')
                ->cascadeOnDelete();
            $table->foreign('id_iam_access_scope_types', 'iam_user_access_scopes_id_iam_access_scope_types_foreign')
                ->references('id')->on('iam_access_scope_types')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_user_access_scopes');
    }
};
