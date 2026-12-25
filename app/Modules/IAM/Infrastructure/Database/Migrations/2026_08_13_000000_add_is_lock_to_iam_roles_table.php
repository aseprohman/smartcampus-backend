<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('iam_roles', 'is_lock')) {
            return;
        }

        Schema::table('iam_roles', function (Blueprint $table) {
            $table->boolean('is_lock')->default(false)->after('is_assignable');
            $table->index('is_lock', 'iam_roles_is_lock_index');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('iam_roles', 'is_lock')) {
            return;
        }

        Schema::table('iam_roles', function (Blueprint $table) {
            $table->dropIndex('iam_roles_is_lock_index');
            $table->dropColumn('is_lock');
        });
    }
};
