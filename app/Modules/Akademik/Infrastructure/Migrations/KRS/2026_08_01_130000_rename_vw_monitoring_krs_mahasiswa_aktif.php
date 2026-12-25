<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            DO $$
            BEGIN
                IF to_regclass('public.vw_monitoring_krs_mahasiswa_aktif') IS NULL THEN
                    RAISE EXCEPTION 'Required source view vw_monitoring_krs_mahasiswa_aktif is not available';
                END IF;
            END
            $$
            SQL);
    }

    public function down(): void
    {
        // Contract validation only; the source view is owned outside this feature.
    }
};
