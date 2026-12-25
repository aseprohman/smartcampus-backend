<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('mahasiswa_aktivitas', 'status')) {
            return;
        }

        Schema::table('mahasiswa_aktivitas', function (Blueprint $table): void {
            $table->string('status', 30)->default('draft')->after('is_approved');
            $table->index('status', 'mahasiswa_aktivitas_status_idx');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('mahasiswa_aktivitas', 'status')) {
            return;
        }

        Schema::table('mahasiswa_aktivitas', function (Blueprint $table): void {
            $table->dropIndex('mahasiswa_aktivitas_status_idx');
            $table->dropColumn('status');
        });
    }
};
