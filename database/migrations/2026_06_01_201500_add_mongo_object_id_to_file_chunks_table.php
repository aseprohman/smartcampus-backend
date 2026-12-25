<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('file_chunks', 'mongo_object_id')) {
            return;
        }

        Schema::table('file_chunks', function (Blueprint $table): void {
            $table->char('mongo_object_id', 24)->nullable();
            $table->unique('mongo_object_id', 'file_chunks_mongo_object_id_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('file_chunks', 'mongo_object_id')) {
            return;
        }

        Schema::table('file_chunks', function (Blueprint $table): void {
            $table->dropUnique('file_chunks_mongo_object_id_unique');
            $table->dropColumn('mongo_object_id');
        });
    }
};
