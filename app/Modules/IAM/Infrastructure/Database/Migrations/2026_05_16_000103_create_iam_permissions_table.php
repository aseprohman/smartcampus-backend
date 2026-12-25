<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code', 96);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('module', 64)->nullable();
            $table->string('category', 64)->nullable();
            $table->string('status', 32)->default('active');
            $table->boolean('is_system')->default(false);
            $table->boolean('is_assignable')->default(true);
            $table->jsonb('metadata')->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->uuid('deleted_by')->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();

            $table->unique('code', 'iam_permissions_code_unique');
            $table->index('module', 'iam_permissions_module_index');
            $table->index('status', 'iam_permissions_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_permissions');
    }
};
