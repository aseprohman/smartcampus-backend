<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            ! Schema::hasTable('iam_permissions')
            || ! Schema::hasTable('iam_roles')
            || ! Schema::hasTable('iam_users')
        ) {
            return;
        }

        DB::transaction(function (): void {
            DB::table('iam_user_permissions')->delete();
            DB::table('iam_role_permissions')->delete();
            DB::table('iam_permissions')->delete();

            if (Schema::hasColumn('iam_permissions', 'code')) {
                Schema::table('iam_permissions', function (Blueprint $table): void {
                    $table->dropUnique('iam_permissions_code_unique');
                    $table->dropColumn('code');
                });
            }

            Schema::table('iam_permissions', function (Blueprint $table): void {
                $table->string('module', 64)->nullable(false)->default('iam')->change();
                $table->string('category', 64)->nullable(false)->default('general')->change();
            });

            $this->dropIndexIfExists('iam_permissions', 'iam_permissions_module_index');
            $this->dropIndexIfExists('iam_permissions', 'iam_permissions_status_index');
            $this->dropIndexIfExists('iam_permissions', 'iam_permissions_category_index');
            $this->dropIndexIfExists('iam_permissions', 'iam_permissions_is_assignable_index');
            $this->dropIndexIfExists('iam_permissions', 'iam_permissions_module_category_unique');

            Schema::dropIfExists('iam_user_route_permissions');
            Schema::dropIfExists('iam_role_route_permissions');
            Schema::dropIfExists('iam_routes_permissions');
            Schema::dropIfExists('iam_route_permissions');
            Schema::dropIfExists('iam_routes');

            Schema::create('iam_routes', function (Blueprint $table): void {
                $table->increments('id');
                $table->string('module', 64);
                $table->string('route_name', 150)->nullable();
                $table->string('method', 16);
                $table->string('uri_pattern', 255);
                $table->boolean('is_protected')->default(true);
                $table->jsonb('metadata')->nullable();
                $table->timestampTz('created_at', 0)->nullable();
                $table->timestampTz('updated_at', 0)->nullable();

                $table->unique(['method', 'uri_pattern'], 'iam_routes_method_uri_unique');
                $table->unique('route_name', 'iam_routes_route_name_unique');
                $table->index('module', 'iam_routes_module_index');
                $table->index('is_protected', 'iam_routes_is_protected_index');
                $table->index('method', 'iam_routes_method_index');
                $table->index('uri_pattern', 'iam_routes_uri_pattern_index');
            });

            Schema::create('iam_routes_permissions', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('id_iam_routes');
                $table->unsignedInteger('id_iam_permissions');
                $table->string('permission_code', 96);
                $table->timestampTz('created_at', 0)->nullable();
                $table->timestampTz('updated_at', 0)->nullable();

                $table->unique(['id_iam_routes', 'permission_code'], 'iam_routes_permissions_route_code_unique');
                $table->unique('permission_code', 'iam_routes_permissions_permission_code_unique');
                $table->index('id_iam_routes', 'iam_routes_permissions_route_id_index');
                $table->index('id_iam_permissions', 'iam_routes_permissions_permission_id_index');
                $table->index('permission_code', 'iam_routes_permissions_permission_code_index');
                $table->foreign('id_iam_routes', 'iam_routes_permissions_id_iam_routes_foreign')
                    ->references('id')->on('iam_routes')
                    ->cascadeOnDelete();
                $table->foreign('id_iam_permissions', 'iam_routes_permissions_id_iam_permissions_foreign')
                    ->references('id')->on('iam_permissions')
                    ->cascadeOnDelete();
            });

            Schema::create('iam_role_route_permissions', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('id_iam_roles');
                $table->unsignedInteger('id_iam_routes_permissions');
                $table->timestampTz('created_at', 0)->nullable();
                $table->timestampTz('updated_at', 0)->nullable();

                $table->unique(['id_iam_roles', 'id_iam_routes_permissions'], 'iam_role_route_permissions_role_route_unique');
                $table->index('id_iam_roles', 'iam_role_route_permissions_role_id_index');
                $table->index('id_iam_routes_permissions', 'iam_role_route_permissions_route_permission_id_index');
                $table->foreign('id_iam_roles', 'iam_role_route_permissions_id_iam_roles_foreign')
                    ->references('id')->on('iam_roles')
                    ->cascadeOnDelete();
                $table->foreign('id_iam_routes_permissions', 'iam_role_route_permissions_id_iam_routes_permissions_foreign')
                    ->references('id')->on('iam_routes_permissions')
                    ->cascadeOnDelete();
            });

            Schema::create('iam_user_route_permissions', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('id_iam_users');
                $table->unsignedInteger('id_iam_routes_permissions');
                $table->boolean('is_allowed')->default(true);
                $table->timestampTz('created_at', 0)->nullable();
                $table->timestampTz('updated_at', 0)->nullable();

                $table->unique(['id_iam_users', 'id_iam_routes_permissions'], 'iam_user_route_permissions_user_route_unique');
                $table->index('id_iam_users', 'iam_user_route_permissions_user_id_index');
                $table->index('id_iam_routes_permissions', 'iam_user_route_permissions_route_permission_id_index');
                $table->index('is_allowed', 'iam_user_route_permissions_is_allowed_index');
                $table->foreign('id_iam_users', 'iam_user_route_permissions_id_iam_users_foreign')
                    ->references('id')->on('iam_users')
                    ->cascadeOnDelete();
                $table->foreign('id_iam_routes_permissions', 'iam_user_route_permissions_id_iam_routes_permissions_foreign')
                    ->references('id')->on('iam_routes_permissions')
                    ->cascadeOnDelete();
            });

            Schema::table('iam_permissions', function (Blueprint $table): void {
                $table->unique(['module', 'category'], 'iam_permissions_module_category_unique');
                $table->index('module', 'iam_permissions_module_index');
                $table->index('category', 'iam_permissions_category_index');
                $table->index('status', 'iam_permissions_status_index');
                $table->index('is_assignable', 'iam_permissions_is_assignable_index');
            });
        });
    }

    public function down(): void
    {
        if (
            ! Schema::hasTable('iam_permissions')
            || ! Schema::hasTable('iam_roles')
            || ! Schema::hasTable('iam_users')
        ) {
            return;
        }

        DB::transaction(function (): void {
            Schema::dropIfExists('iam_user_route_permissions');
            Schema::dropIfExists('iam_role_route_permissions');
            Schema::dropIfExists('iam_routes_permissions');
            Schema::dropIfExists('iam_routes');

            Schema::create('iam_route_permissions', function (Blueprint $table): void {
                $table->increments('id');
                $table->string('method', 16);
                $table->string('uri_pattern', 255);
                $table->string('permission_code', 96);
                $table->unsignedInteger('id_iam_permissions')->nullable();
                $table->timestampTz('created_at', 0)->nullable();
                $table->timestampTz('updated_at', 0)->nullable();

                $table->unique(['method', 'uri_pattern'], 'iam_route_permissions_method_uri_unique');
                $table->index('permission_code', 'iam_route_permissions_permission_code_index');
                $table->index('id_iam_permissions', 'iam_route_permissions_permission_id_index');
                $table->foreign('id_iam_permissions', 'iam_route_permissions_id_iam_permissions_foreign')
                    ->references('id')->on('iam_permissions')
                    ->nullOnDelete();
            });

            Schema::create('iam_role_route_permissions', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('id_iam_roles');
                $table->unsignedInteger('id_iam_route_permissions');
                $table->timestampTz('created_at', 0)->nullable();
                $table->timestampTz('updated_at', 0)->nullable();

                $table->unique(['id_iam_roles', 'id_iam_route_permissions'], 'iam_role_route_permissions_role_route_unique');
                $table->index('id_iam_roles', 'iam_role_route_permissions_role_id_index');
                $table->index('id_iam_route_permissions', 'iam_role_route_permissions_route_id_index');
                $table->foreign('id_iam_roles', 'iam_role_route_permissions_id_iam_roles_foreign')
                    ->references('id')->on('iam_roles')
                    ->cascadeOnDelete();
                $table->foreign('id_iam_route_permissions', 'iam_role_route_permissions_id_iam_route_permissions_foreign')
                    ->references('id')->on('iam_route_permissions')
                    ->cascadeOnDelete();
            });

            Schema::create('iam_user_route_permissions', function (Blueprint $table): void {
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
        });
    }

    private function dropIndexIfExists(string $table, string $index): void
    {
        try {
            Schema::table($table, function (Blueprint $tableBlueprint) use ($index): void {
                $tableBlueprint->dropIndex($index);
            });
        } catch (\Throwable) {
        }
    }
};
