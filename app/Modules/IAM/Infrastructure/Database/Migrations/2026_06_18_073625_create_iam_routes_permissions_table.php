<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_routes_permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_iam_routes');
            $table->integer('id_iam_permissions');
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->foreign('id_iam_permissions', 'iam_routes_permissions_iam_permissions_fk')->references('id')->on('iam_permissions')->restrictOnDelete()->onUpdate('cascade');
            $table->foreign('id_iam_routes', 'iam_routes_permissions_iam_routes_fk')->references('id')->on('iam_routes')->restrictOnDelete()->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_routes_permissions');
    }
};