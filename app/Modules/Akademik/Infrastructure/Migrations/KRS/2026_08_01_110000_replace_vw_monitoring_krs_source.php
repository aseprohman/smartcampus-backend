<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW vw_monitoring_krs AS
            WITH semester_aktif AS (
                SELECT id, tahun_1, tahun_2, jenis
                FROM vw_smt_aktif
                LIMIT 1
            ),
            semester_ganjil_genap AS (
                SELECT DISTINCT tahun_1, tahun_2, jenis
                FROM m_tahun_akademik
                WHERE deleted_at IS NULL
                  AND jenis IN ('GANJIL', 'GENAP')
            )
            SELECT
                m.id AS id_mahasiswa,
                m.id_prodi,
                p.prodi,
                m.id_prodi_kelas,
                pk.kelas AS prodi_kelas,
                m.id_periode_masuk,
                concat(pm.tahun_1, '/', pm.tahun_2) AS angkatan,
                m.nim,
                hb.nama_lengkap AS nama,
                sa.id AS id_tahun_akademik,
                concat(sa.tahun_1, '/', sa.tahun_2, ' ', sa.jenis) AS tahun_akademik,
                km.id AS id_krs_mahasiswa,
                COALESCE(km.status::text, 'tidak_krs') AS status_krs,
                COALESCE((
                    SELECT count(*)::integer
                    FROM semester_ganjil_genap sg
                    WHERE pm.id IS NOT NULL
                      AND (sg.tahun_1, CASE sg.jenis WHEN 'GANJIL' THEN 1 WHEN 'GENAP' THEN 2 ELSE 3 END)
                          >= (pm.tahun_1, CASE pm.jenis WHEN 'GANJIL' THEN 1 WHEN 'GENAP' THEN 2 ELSE 3 END)
                      AND (sg.tahun_1, CASE sg.jenis WHEN 'GANJIL' THEN 1 WHEN 'GENAP' THEN 2 ELSE 3 END)
                          <= (sa.tahun_1, CASE sa.jenis WHEN 'GANJIL' THEN 1 WHEN 'GENAP' THEN 2 ELSE 3 END)
                      AND NOT EXISTS (
                          SELECT 1
                          FROM krs_mahasiswa kh
                          JOIN m_tahun_akademik kth
                            ON kth.id = kh.id_tahun_akademik
                           AND kth.deleted_at IS NULL
                          WHERE kh.id_mahasiswa = m.id
                            AND kh.deleted_at IS NULL
                            AND kth.tahun_1 = sg.tahun_1
                            AND kth.tahun_2 = sg.tahun_2
                            AND kth.jenis = sg.jenis
                      )
                ), 0)::integer AS jml_tidak_ikut_krs
            FROM mahasiswa m
            CROSS JOIN semester_aktif sa
            JOIN m_prodi p ON p.id = m.id_prodi AND p.deleted_at IS NULL
            LEFT JOIN m_prodi_kelas pk ON pk.id = m.id_prodi_kelas AND pk.deleted_at IS NULL
            LEFT JOIN m_tahun_akademik pm ON pm.id = m.id_periode_masuk AND pm.deleted_at IS NULL
            LEFT JOIN hr_biodata hb ON hb.id = m.id_hr_biodata AND hb.deleted_at IS NULL
            LEFT JOIN LATERAL (
                SELECT current_krs.id, current_krs.status
                FROM krs_mahasiswa current_krs
                WHERE current_krs.id_mahasiswa = m.id
                  AND current_krs.id_tahun_akademik = sa.id
                  AND current_krs.deleted_at IS NULL
                ORDER BY current_krs.id DESC
                LIMIT 1
            ) km ON true
            WHERE m.deleted_at IS NULL
              AND m.id_status_mahasiswa BETWEEN 7 AND 11
            SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW vw_monitoring_krs AS
            WITH semester_aktif AS (SELECT * FROM vw_smt_aktif)
            SELECT
                v.id_mahasiswa,
                v.id_prodi,
                v.prodi,
                v.id_prodi_kelas,
                v.prodi_kelas,
                v.id_periode_masuk,
                v.angkatan,
                v.nim,
                v.nama,
                sa.id AS id_tahun_akademik,
                concat(sa.tahun_1, '/', sa.tahun_2, ' ', sa.jenis) AS tahun_akademik,
                km.id AS id_krs_mahasiswa,
                COALESCE(km.status::text, 'tidak_krs') AS status_krs,
                (
                    SELECT count(*)::integer
                    FROM m_tahun_akademik ta
                    WHERE ta.deleted_at IS NULL
                      AND ta.id >= v.id_periode_masuk
                      AND ta.id < sa.id
                      AND NOT EXISTS (
                          SELECT 1
                          FROM krs_mahasiswa kh
                          WHERE kh.id_mahasiswa = v.id_mahasiswa
                            AND kh.id_tahun_akademik = ta.id
                            AND kh.deleted_at IS NULL
                      )
                ) AS jml_tidak_ikut_krs
            FROM (
                SELECT DISTINCT ON (id_mahasiswa)
                    id_mahasiswa, id_prodi, prodi, id_prodi_kelas, prodi_kelas,
                    id_periode_masuk, angkatan, nim, nama
                FROM vw_kontrak_studi
                ORDER BY id_mahasiswa
            ) v
            CROSS JOIN semester_aktif sa
            LEFT JOIN krs_mahasiswa km
              ON km.id_mahasiswa = v.id_mahasiswa
             AND km.id_tahun_akademik = sa.id
             AND km.deleted_at IS NULL
            SQL);
    }
};
