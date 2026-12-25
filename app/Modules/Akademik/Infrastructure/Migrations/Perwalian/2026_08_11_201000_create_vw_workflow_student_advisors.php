<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW vw_workflow_student_advisors AS
            SELECT
                student_map.id_iam_users AS student_user_id,
                students.id AS student_id,
                advisor_map.id_iam_users AS advisor_user_id,
                advisors.id AS advisor_staff_id,
                (advisor_users.status = 'active') AS advisor_active,
                students.id_prodi AS study_program_id
            FROM mahasiswa students
            JOIN iam_users_mapping student_map ON student_map.id_mahasiswa = students.id
            JOIN dosen_staff advisors ON advisors.id = students.id_dosen_wali
            JOIN iam_users_mapping advisor_map ON advisor_map.id_dosen_staff = advisors.id
            JOIN iam_users advisor_users ON advisor_users.id = advisor_map.id_iam_users
            WHERE students.deleted_at IS NULL
              AND advisors.deleted_at IS NULL
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_workflow_student_advisors');
    }
};
