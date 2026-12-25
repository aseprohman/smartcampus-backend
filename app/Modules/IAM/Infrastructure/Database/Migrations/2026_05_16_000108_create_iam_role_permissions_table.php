<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_role_permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_iam_roles');
            $table->unsignedInteger('id_iam_permissions');
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();

            $table->unique(['id_iam_roles', 'id_iam_permissions'], 'iam_role_permissions_role_permission_unique');
            $table->index('id_iam_roles', 'iam_role_permissions_role_id_index');
            $table->index('id_iam_permissions', 'iam_role_permissions_permission_id_index');
            $table->foreign('id_iam_roles', 'iam_role_permissions_id_iam_roles_foreign')
                ->references('id')->on('iam_roles')
                ->cascadeOnDelete();
            $table->foreign('id_iam_permissions', 'iam_role_permissions_id_iam_permissions_foreign')
                ->references('id')->on('iam_permissions')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_role_permissions');
    }
};
