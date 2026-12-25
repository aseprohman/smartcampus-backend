<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW vw_jadwal_pertemuan AS
            SELECT
                jkm.id AS id_jadwal_kelas_matkul,
                COUNT(jkr.id) FILTER (
                    WHERE COALESCE(jkr.is_uts, false) = false
                      AND COALESCE(jkr.is_uas, false) = false
                )::integer AS jml_pertemuan,
                COALESCE(BOOL_OR(COALESCE(jkr.is_uts, false)), false) AS is_uts,
                COALESCE(BOOL_OR(COALESCE(jkr.is_uas, false)), false) AS is_uas
            FROM jadwal_kelas_matkul jkm
            LEFT JOIN jadwal_kelas_matkul_planning jkp
              ON jkp.id_jadwal_kelas_matkul = jkm.id
             AND jkp.deleted_at IS NULL
            LEFT JOIN jadwal_kelas_matkul_realisasi jkr
              ON jkr.id_jadwal_kelas_matkul_planning = jkp.id
             AND jkr.deleted_at IS NULL
            WHERE jkm.deleted_at IS NULL
            GROUP BY jkm.id
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_jadwal_pertemuan');
    }
};
