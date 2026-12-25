<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW vw_resume_krs_semester AS
            WITH detail_krs AS (
                SELECT
                    kmm.id_krs_mahasiswa,
                    count(kmm.id)::integer AS jumlah_mk_diajukan,
                    count(kmm.id) FILTER (
                        WHERE lower(COALESCE(kmm.status, 'draft')::text) = 'approve'
                    )::integer AS jumlah_mk_approve,
                    count(kmm.id) FILTER (
                        WHERE lower(COALESCE(kmm.status, 'draft')::text) = 'draft'
                    )::integer AS jumlah_mk_draft,
                    count(kmm.id) FILTER (
                        WHERE lower(COALESCE(kmm.status, 'draft')::text) = 'reject'
                    )::integer AS jumlah_mk_reject,
                    COALESCE(sum(kmm.sks), 0)::integer AS jumlah_sks_diajukan,
                    COALESCE(sum(kmm.sks) FILTER (
                        WHERE lower(COALESCE(kmm.status, 'draft')::text) = 'approve'
                    ), 0)::integer AS jumlah_sks_approve,
                    COALESCE(sum(kmm.sks) FILTER (
                        WHERE lower(COALESCE(kmm.status, 'draft')::text) = 'draft'
                    ), 0)::integer AS jumlah_sks_draft,
                    COALESCE(sum(kmm.sks) FILTER (
                        WHERE lower(COALESCE(kmm.status, 'draft')::text) = 'reject'
                    ), 0)::integer AS jumlah_sks_reject
                FROM krs_mahasiswa_matkul kmm
                JOIN m_matkul mm
                  ON mm.id = kmm.id_matkul
                 AND mm.deleted_at IS NULL
                JOIN jadwal_kelas_matkul jkm
                  ON jkm.id = kmm.id_jadwal_kelas_matkul
                 AND jkm.deleted_at IS NULL
                WHERE kmm.deleted_at IS NULL
                GROUP BY kmm.id_krs_mahasiswa
            )
            SELECT
                km.id AS id_krs_mahasiswa,
                km.id_mahasiswa,
                m.nim,
                COALESCE(hb.nama_lengkap, '-') AS nama,
                km.id_prodi,
                mp.kode AS kode_prodi,
                mp.prodi,
                m.id_prodi_kelas,
                mpk.kelas AS prodi_kelas,
                km.id_tahun_akademik,
                concat(mta.tahun_1, '/', mta.tahun_2, ' ', mta.jenis::text) AS tahun_akademik,
                km.status AS status_krs,
                km.is_approve AS is_approve_krs,
                km.tgl_approve,
                COALESCE(dk.jumlah_mk_diajukan, 0) AS jumlah_mk_diajukan,
                COALESCE(dk.jumlah_mk_approve, 0) AS jumlah_mk_approve,
                COALESCE(dk.jumlah_mk_draft, 0) AS jumlah_mk_draft,
                COALESCE(dk.jumlah_mk_reject, 0) AS jumlah_mk_reject,
                COALESCE(dk.jumlah_sks_diajukan, 0) AS jumlah_sks_diajukan,
                COALESCE(dk.jumlah_sks_approve, 0) AS jumlah_sks_approve,
                COALESCE(dk.jumlah_sks_draft, 0) AS jumlah_sks_draft,
                COALESCE(dk.jumlah_sks_reject, 0) AS jumlah_sks_reject,
                CASE
                    WHEN COALESCE(dk.jumlah_mk_diajukan, 0) = 0 THEN 0::numeric
                    ELSE round(
                        COALESCE(dk.jumlah_mk_approve, 0)::numeric
                        / dk.jumlah_mk_diajukan::numeric * 100,
                        2
                    )
                END AS persentase_mk_approve,
                CASE
                    WHEN COALESCE(dk.jumlah_sks_diajukan, 0) = 0 THEN 0::numeric
                    ELSE round(
                        COALESCE(dk.jumlah_sks_approve, 0)::numeric
                        / dk.jumlah_sks_diajukan::numeric * 100,
                        2
                    )
                END AS persentase_sks_approve,
                km.created_at AS krs_created_at,
                km.updated_at AS krs_updated_at
            FROM krs_mahasiswa km
            JOIN mahasiswa m
              ON m.id = km.id_mahasiswa
             AND m.deleted_at IS NULL
            JOIN m_prodi mp
              ON mp.id = km.id_prodi
             AND mp.deleted_at IS NULL
             AND COALESCE(mp.is_active, true) = true
            LEFT JOIN m_prodi_kelas mpk
              ON mpk.id = m.id_prodi_kelas
             AND mpk.deleted_at IS NULL
             AND COALESCE(mpk.is_active, true) = true
            LEFT JOIN hr_biodata hb
              ON hb.id = m.id_hr_biodata
             AND hb.deleted_at IS NULL
            JOIN m_tahun_akademik mta
              ON mta.id = km.id_tahun_akademik
             AND mta.deleted_at IS NULL
            LEFT JOIN detail_krs dk ON dk.id_krs_mahasiswa = km.id
            WHERE km.deleted_at IS NULL
            SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW vw_resume_studi_angkatan AS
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
                    CASE
                        WHEN count(DISTINCT m.id) > 0 THEN
                            count(DISTINCT m.id) FILTER (
                                WHERE m.id_status_mahasiswa BETWEEN 7 AND 11
                            )::numeric / count(DISTINCT m.id)::numeric * 100
                        ELSE 0::numeric
                    END,
                    2
                ) AS persentase_aktif,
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
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_resume_studi_angkatan');
        DB::statement('DROP VIEW IF EXISTS vw_resume_krs_semester');
    }
};
