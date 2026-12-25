<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::statement('DROP VIEW IF EXISTS vw_resume_studi_angkatan');
            DB::statement(<<<'SQL'
                CREATE VIEW vw_resume_studi_angkatan AS
                SELECT
                    m.id_prodi,
                    mp.kode AS kode_prodi,
                    mp.prodi,
                    m.id_periode_masuk,
                    mta.tahun_1 AS tahun_angkatan,
                    concat(mta.tahun_1, '/', mta.tahun_2) AS angkatan,
                    m.id_prodi_kelas,
                    mpk.kelas AS prodi_kelas,
                    count(DISTINCT m.id)::integer AS jumlah_mahasiswa,
                    count(DISTINCT m.id) FILTER (
                        WHERE m.id_status_mahasiswa BETWEEN 8 AND 11
                    )::integer AS jumlah_aktif,
                    count(DISTINCT m.id) FILTER (
                        WHERE m.id_status_mahasiswa = 7
                    )::integer AS jumlah_nonaktif,
                    count(DISTINCT m.id) FILTER (
                        WHERE m.id_status_mahasiswa = 14
                    )::integer AS jumlah_lulus,
                    count(DISTINCT m.id) FILTER (
                        WHERE m.id_status_mahasiswa IS NULL
                           OR (m.id_status_mahasiswa NOT BETWEEN 7 AND 11
                               AND m.id_status_mahasiswa <> 14)
                    )::integer AS jumlah_keluar,
                    round(
                        CASE
                            WHEN count(DISTINCT m.id) > 0 THEN
                                count(DISTINCT m.id) FILTER (
                                    WHERE m.id_status_mahasiswa BETWEEN 8 AND 11
                                )::numeric / count(DISTINCT m.id)::numeric * 100
                            ELSE 0::numeric
                        END,
                        2
                    ) AS persentase_aktif,
                    round(
                        CASE
                            WHEN count(DISTINCT m.id) > 0 THEN
                                count(DISTINCT m.id) FILTER (
                                    WHERE m.id_status_mahasiswa = 7
                                )::numeric / count(DISTINCT m.id)::numeric * 100
                            ELSE 0::numeric
                        END,
                        2
                    ) AS persentase_nonaktif,
                    round(
                        CASE
                            WHEN count(DISTINCT m.id) > 0 THEN
                                count(DISTINCT m.id) FILTER (
                                    WHERE m.id_status_mahasiswa = 14
                                )::numeric / count(DISTINCT m.id)::numeric * 100
                            ELSE 0::numeric
                        END,
                        2
                    ) AS persentase_lulus,
                    round(
                        CASE
                            WHEN count(DISTINCT m.id) > 0 THEN
                                count(DISTINCT m.id) FILTER (
                                    WHERE m.id_status_mahasiswa IS NULL
                                       OR (m.id_status_mahasiswa NOT BETWEEN 7 AND 11
                                           AND m.id_status_mahasiswa <> 14)
                                )::numeric / count(DISTINCT m.id)::numeric * 100
                            ELSE 0::numeric
                        END,
                        2
                    ) AS persentase_keluar
                FROM mahasiswa m
                JOIN m_prodi mp
                  ON mp.id = m.id_prodi
                 AND mp.deleted_at IS NULL
                 AND COALESCE(mp.is_active, true) = true
                JOIN m_tahun_akademik mta
                  ON mta.id = m.id_periode_masuk
                 AND mta.deleted_at IS NULL
                LEFT JOIN m_prodi_kelas mpk
                  ON mpk.id = m.id_prodi_kelas
                 AND mpk.deleted_at IS NULL
                 AND COALESCE(mpk.is_active, true) = true
                WHERE m.deleted_at IS NULL
                GROUP BY
                    m.id_prodi, mp.kode, mp.prodi, m.id_periode_masuk,
                    mta.tahun_1, mta.tahun_2, m.id_prodi_kelas, mpk.kelas
                SQL);
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            DB::statement('DROP VIEW IF EXISTS vw_resume_studi_angkatan');
            DB::statement(<<<'SQL'
                CREATE VIEW vw_resume_studi_angkatan AS
                SELECT
                    m.id_prodi,
                    mp.kode AS kode_prodi,
                    mp.prodi,
                    m.id_periode_masuk,
                    mta.tahun_1 AS tahun_angkatan,
                    concat(mta.tahun_1, '/', mta.tahun_2) AS angkatan,
                    m.id_prodi_kelas,
                    mpk.kelas AS prodi_kelas,
                    count(DISTINCT m.id)::integer AS jumlah_mahasiswa,
                    count(DISTINCT m.id) FILTER (
                        WHERE m.id_status_mahasiswa BETWEEN 7 AND 11
                    )::integer AS jumlah_aktif,
                    count(DISTINCT m.id) FILTER (
                        WHERE m.id_status_mahasiswa = 14
                    )::integer AS jumlah_lulus,
                    count(DISTINCT m.id) FILTER (
                        WHERE m.id_status_mahasiswa IS NULL
                           OR (m.id_status_mahasiswa NOT BETWEEN 7 AND 11
                               AND m.id_status_mahasiswa <> 14)
                    )::integer AS jumlah_keluar,
                    round(
                        CASE WHEN count(DISTINCT m.id) > 0 THEN
                            count(DISTINCT m.id) FILTER (
                                WHERE m.id_status_mahasiswa BETWEEN 7 AND 11
                            )::numeric / count(DISTINCT m.id)::numeric * 100
                        ELSE 0::numeric END,
                        2
                    ) AS persentase_aktif,
                    round(
                        CASE WHEN count(DISTINCT m.id) > 0 THEN
                            count(DISTINCT m.id) FILTER (
                                WHERE m.id_status_mahasiswa = 14
                            )::numeric / count(DISTINCT m.id)::numeric * 100
                        ELSE 0::numeric END,
                        2
                    ) AS persentase_lulus,
                    round(
                        CASE WHEN count(DISTINCT m.id) > 0 THEN
                            count(DISTINCT m.id) FILTER (
                                WHERE m.id_status_mahasiswa IS NULL
                                   OR (m.id_status_mahasiswa NOT BETWEEN 7 AND 11
                                       AND m.id_status_mahasiswa <> 14)
                            )::numeric / count(DISTINCT m.id)::numeric * 100
                        ELSE 0::numeric END,
                        2
                    ) AS persentase_keluar
                FROM mahasiswa m
                JOIN m_prodi mp ON mp.id = m.id_prodi
                    AND mp.deleted_at IS NULL AND COALESCE(mp.is_active, true) = true
                JOIN m_tahun_akademik mta ON mta.id = m.id_periode_masuk
                    AND mta.deleted_at IS NULL
                LEFT JOIN m_prodi_kelas mpk ON mpk.id = m.id_prodi_kelas
                    AND mpk.deleted_at IS NULL AND COALESCE(mpk.is_active, true) = true
                WHERE m.deleted_at IS NULL
                GROUP BY
                    m.id_prodi, mp.kode, mp.prodi, m.id_periode_masuk,
                    mta.tahun_1, mta.tahun_2, m.id_prodi_kelas, mpk.kelas
                SQL);
        });
    }
};
