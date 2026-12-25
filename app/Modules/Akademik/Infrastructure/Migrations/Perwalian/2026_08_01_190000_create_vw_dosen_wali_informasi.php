<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW vw_dosen_wali_informasi AS
            WITH latest_assignment AS (
                SELECT DISTINCT ON (dp.id_mahasiswa)
                    dp.id_mahasiswa,
                    dp.id_dosen,
                    dp.id_tahun_akademik
                FROM dosen_perwalian dp
                WHERE dp.deleted_at IS NULL
                ORDER BY dp.id_mahasiswa, dp.id DESC
            ),
            mahasiswa_wali AS (
                SELECT
                    m.id_dosen_wali AS id_dosen,
                    m.id AS id_mahasiswa,
                    m.nim,
                    mhb.nama_lengkap AS nama_mahasiswa,
                    m.id_prodi,
                    COALESCE(p.kode, '-') AS kode_prodi,
                    COALESCE(p.prodi, 'Tanpa Program Studi') AS nama_prodi,
                    m.id_prodi_kelas,
                    pk.kelas AS prodi_kelas,
                    m.id_periode_masuk,
                    CASE
                        WHEN ta.tahun_1 IS NULL THEN NULL
                        ELSE CONCAT(ta.tahun_1, '/', ta.tahun_2)
                    END AS angkatan,
                    m.id_status_mahasiswa,
                    sm.status AS status_mahasiswa,
                    m.is_active,
                    la.id_tahun_akademik AS id_tahun_akademik_perwalian,
                    CASE
                        WHEN ta_wali.tahun_1 IS NULL THEN NULL
                        ELSE CONCAT(ta_wali.tahun_1, '/', ta_wali.tahun_2, ' ', INITCAP(ta_wali.jenis::text))
                    END AS tahun_akademik_perwalian
                FROM mahasiswa m
                JOIN hr_biodata mhb
                  ON mhb.id = m.id_hr_biodata
                 AND mhb.deleted_at IS NULL
                LEFT JOIN m_prodi p
                  ON p.id = m.id_prodi
                 AND p.deleted_at IS NULL
                LEFT JOIN m_prodi_kelas pk
                  ON pk.id = m.id_prodi_kelas
                 AND pk.deleted_at IS NULL
                LEFT JOIN m_tahun_akademik ta
                  ON ta.id = m.id_periode_masuk
                 AND ta.deleted_at IS NULL
                LEFT JOIN m_status_mahasiswa sm
                  ON sm.id = m.id_status_mahasiswa
                 AND sm.deleted_at IS NULL
                LEFT JOIN latest_assignment la
                  ON la.id_mahasiswa = m.id
                 AND la.id_dosen = m.id_dosen_wali
                LEFT JOIN m_tahun_akademik ta_wali
                  ON ta_wali.id = la.id_tahun_akademik
                 AND ta_wali.deleted_at IS NULL
                WHERE m.deleted_at IS NULL
                  AND m.id_dosen_wali IS NOT NULL
            ),
            prodi_wali AS (
                SELECT
                    mw.id_dosen,
                    mw.id_prodi,
                    mw.kode_prodi,
                    mw.nama_prodi,
                    COUNT(*)::integer AS jumlah_mahasiswa,
                    JSONB_AGG(
                        JSONB_BUILD_OBJECT(
                            'id_mahasiswa', mw.id_mahasiswa,
                            'nim', mw.nim,
                            'nama_mahasiswa', mw.nama_mahasiswa,
                            'id_prodi_kelas', mw.id_prodi_kelas,
                            'prodi_kelas', mw.prodi_kelas,
                            'id_periode_masuk', mw.id_periode_masuk,
                            'angkatan', mw.angkatan,
                            'id_status_mahasiswa', mw.id_status_mahasiswa,
                            'status_mahasiswa', mw.status_mahasiswa,
                            'is_active', mw.is_active,
                            'id_tahun_akademik_perwalian', mw.id_tahun_akademik_perwalian,
                            'tahun_akademik_perwalian', mw.tahun_akademik_perwalian
                        )
                        ORDER BY mw.nama_mahasiswa, mw.nim
                    ) AS mahasiswa
                FROM mahasiswa_wali mw
                GROUP BY mw.id_dosen, mw.id_prodi, mw.kode_prodi, mw.nama_prodi
            ),
            ringkasan_wali AS (
                SELECT
                    pw.id_dosen,
                    SUM(pw.jumlah_mahasiswa)::integer AS jumlah_perwalian,
                    COUNT(*)::integer AS jumlah_program_studi,
                    JSONB_AGG(
                        JSONB_BUILD_OBJECT(
                            'id_prodi', pw.id_prodi,
                            'kode_prodi', pw.kode_prodi,
                            'nama_prodi', pw.nama_prodi,
                            'jumlah_mahasiswa', pw.jumlah_mahasiswa,
                            'mahasiswa', pw.mahasiswa
                        )
                        ORDER BY pw.nama_prodi
                    ) AS program_studi
                FROM prodi_wali pw
                GROUP BY pw.id_dosen
            )
            SELECT
                ds.id,
                ds.id AS id_dosen,
                ds.nip,
                ds.nidn,
                ds.gelar_depan,
                ds.gelar_belakang,
                hb.nama_lengkap AS nama_dosen,
                hb.nama_panggilan,
                hb.tempat_lahir,
                hb.tgl_lahir,
                hb.gender,
                hb.social_gmail AS email,
                hb.social_whatsapp AS whatsapp,
                hb.alamat_rumah AS alamat,
                hb.id_photo,
                sds.status AS status_dosen,
                uk.unit_kerja,
                jf.jabatan AS jabatan_fungsional,
                rw.jumlah_perwalian,
                rw.jumlah_program_studi,
                rw.program_studi
            FROM ringkasan_wali rw
            JOIN dosen_staff ds
              ON ds.id = rw.id_dosen
             AND ds.deleted_at IS NULL
            JOIN hr_biodata hb
              ON hb.id = ds.id_hr_biodata
             AND hb.deleted_at IS NULL
            LEFT JOIN m_status_dosen_staf sds
              ON sds.id = ds.id_status_dosen_staf
             AND sds.deleted_at IS NULL
            LEFT JOIN m_unit_kerja uk
              ON uk.id = ds.id_unit_kerja
             AND uk.deleted_at IS NULL
            LEFT JOIN m_jabatan jf
              ON jf.id = ds.id_jabatan_fungsional
             AND jf.deleted_at IS NULL
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_dosen_wali_informasi');
    }
};
