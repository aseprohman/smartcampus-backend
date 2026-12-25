<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_route_permissions', function (Blueprint $table) {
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
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_route_permissions');
    }
};
