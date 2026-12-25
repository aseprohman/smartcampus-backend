<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_user_route_permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_iam_users');
            $table->unsignedInteger('id_iam_route_permissions');
            $table->boolean('is_allowed')->default(true);
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();

            $table->unique(['id_iam_users', 'id_iam_route_permissions'], 'iam_user_route_permissions_user_route_unique');
            $table->index('id_iam_users', 'iam_user_route_permissions_user_id_index');
            $table->index('id_iam_route_permissions', 'iam_user_route_permissions_route_id_index');
            $table->index('is_allowed', 'iam_user_route_permissions_is_allowed_index');
            $table->foreign('id_iam_users', 'iam_user_route_permissions_id_iam_users_foreign')
                ->references('id')->on('iam_users')
                ->cascadeOnDelete();
            $table->foreign('id_iam_route_permissions', 'iam_user_route_permissions_id_iam_route_permissions_foreign')
                ->references('id')->on('iam_route_permissions')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_user_route_permissions');
    }
};
