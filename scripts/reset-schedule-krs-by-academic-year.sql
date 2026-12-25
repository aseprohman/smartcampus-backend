-- Reset transactional schedule and KRS data for one academic year.
--
-- Usage (from the backend container):
--   psql -U superapps_kampus -d superapps_kampus \
--     -v academic_year_id=55 \
--     -v apply_reset=false \
--     -f scripts/reset-schedule-krs-by-academic-year.sql
--
-- The transaction deliberately preserves master data: m_tahun_akademik,
-- m_matkul, mahasiswa, dosen_staff, iam_users, and iam_users_mapping.
-- Review the counts printed below before replacing ROLLBACK with COMMIT.

\if :{?academic_year_id}
\else
  \echo 'Missing required variable: academic_year_id'
  \quit
\endif

SELECT EXISTS (
  SELECT 1
  FROM m_tahun_akademik
  WHERE id = :academic_year_id
) AS academic_year_exists \gset

\if :academic_year_exists
\else
  \echo 'Academic year id does not exist: ' :academic_year_id
  \quit
\endif

BEGIN;

CREATE TEMP TABLE reset_krs_scope ON COMMIT DROP AS
SELECT id
FROM krs_mahasiswa
WHERE id_tahun_akademik = :academic_year_id;

CREATE TEMP TABLE reset_krs_course_scope ON COMMIT DROP AS
SELECT kmm.id
FROM krs_mahasiswa_matkul AS kmm
JOIN reset_krs_scope AS krs ON krs.id = kmm.id_krs_mahasiswa;

CREATE TEMP TABLE reset_schedule_scope ON COMMIT DROP AS
SELECT id
FROM jadwal_kelas_matkul
WHERE id_tahun_akademik = :academic_year_id;

CREATE TEMP TABLE reset_generated_schedule_scope ON COMMIT DROP AS
SELECT id
FROM cp_jadwal_generated
WHERE id_tahun_akademik = :academic_year_id;

\echo '--- Reset scope ---'
SELECT
  (SELECT count(*) FROM reset_krs_scope) AS krs_mahasiswa,
  (SELECT count(*) FROM reset_krs_course_scope) AS krs_mahasiswa_matkul,
  (SELECT count(*) FROM reset_schedule_scope) AS jadwal_kelas_matkul,
  (SELECT count(*) FROM reset_generated_schedule_scope) AS cp_jadwal_generated;

-- KRS children with ON DELETE RESTRICT.
DELETE FROM mahasiswa_nilai_matkul
WHERE id_krs_mahasiswa_matkul IN (SELECT id FROM reset_krs_course_scope);

-- OBE records attached to the scheduled classes. Child rubric scores are
-- removed by FK cascade from obe_student_assessment_score.
DELETE FROM obe_student_assessment_score
WHERE id_obe_class_assessment IN (
  SELECT id
  FROM obe_class_assessment
  WHERE id_jadwal_kelas_matkul IN (SELECT id FROM reset_schedule_scope)
);

DELETE FROM obe_student_cpmk_result
WHERE id_jadwal_kelas_matkul IN (SELECT id FROM reset_schedule_scope);

DELETE FROM obe_class_assessment
WHERE id_jadwal_kelas_matkul IN (SELECT id FROM reset_schedule_scope);

-- Schedule planning and realization have RESTRICT relationships.
DELETE FROM jadwal_kelas_matkul_realisasi
WHERE id_jadwal_kelas_matkul_planning IN (
  SELECT id
  FROM jadwal_kelas_matkul_planning
  WHERE id_jadwal_kelas_matkul IN (SELECT id FROM reset_schedule_scope)
);

DELETE FROM jadwal_kelas_matkul_planning
WHERE id_jadwal_kelas_matkul IN (SELECT id FROM reset_schedule_scope);

-- Payroll realization is removed by FK cascade when its assignment is deleted.
DELETE FROM hr_payroll_teaching_assignments
WHERE class_schedule_id IN (SELECT id FROM reset_schedule_scope);

DELETE FROM dosen_mengajar
WHERE id_jadwal_kelas_matkul IN (SELECT id FROM reset_schedule_scope);

DELETE FROM jadwal_kelas_dosen
WHERE id_jadwal_kelas_matkul IN (SELECT id FROM reset_schedule_scope);

-- Generated schedule detail uses ON DELETE RESTRICT.
DELETE FROM cp_jadwal_generated_dosen
WHERE id_cp_jadwal_generated IN (SELECT id FROM reset_generated_schedule_scope);

DELETE FROM cp_jadwal_generated
WHERE id IN (SELECT id FROM reset_generated_schedule_scope);

-- lms_course_member.id_krs_mahasiswa_matkul and
-- lms_course_offering.id_jadwal_kelas_matkul use ON DELETE SET NULL, so LMS
-- history is retained but detached from the reset academic transaction.
DELETE FROM krs_mahasiswa_matkul
WHERE id IN (SELECT id FROM reset_krs_course_scope);

DELETE FROM krs_mahasiswa
WHERE id IN (SELECT id FROM reset_krs_scope);

DELETE FROM jadwal_kelas_matkul
WHERE id IN (SELECT id FROM reset_schedule_scope);

\echo 'Reset staged successfully. Inspect the result in this transaction.'
\if :apply_reset
  COMMIT;
  \echo 'Reset committed.'
\else
  \echo 'Dry run only. Pass -v apply_reset=true to commit this reset.'
  ROLLBACK;
\endif
