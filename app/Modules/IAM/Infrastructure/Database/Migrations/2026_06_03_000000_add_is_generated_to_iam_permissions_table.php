<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('iam_permissions') || Schema::hasColumn('iam_permissions', 'is_generated')) {
            return;
        }

        Schema::table('iam_permissions', function (Blueprint $table): void {
            $table->boolean('is_generated')->nullable()->after('is_assignable');
            $table->index('is_generated', 'iam_permissions_is_generated_index');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('iam_permissions') || ! Schema::hasColumn('iam_permissions', 'is_generated')) {
            return;
        }

        Schema::table('iam_permissions', function (Blueprint $table): void {
            $table->dropIndex('iam_permissions_is_generated_index');
            $table->dropColumn('is_generated');
        });
    }
};
