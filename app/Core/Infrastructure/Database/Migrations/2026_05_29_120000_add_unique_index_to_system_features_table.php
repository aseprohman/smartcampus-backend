<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('system_features')) {
            return;
        }

        $indexExists = DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->where('tablename', 'system_features')
            ->where('indexname', 'system_features_module_feature_unique')
            ->exists();

        if ($indexExists) {
            return;
        }

        Schema::table('system_features', function (Blueprint $table): void {
            $table->unique(['id_system_modules', 'features_folder'], 'system_features_module_feature_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('system_features')) {
            return;
        }

        $indexExists = DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->where('tablename', 'system_features')
            ->where('indexname', 'system_features_module_feature_unique')
            ->exists();

        if (! $indexExists) {
            return;
        }

        Schema::table('system_features', function (Blueprint $table): void {
            $table->dropUnique('system_features_module_feature_unique');
        });
    }
};
