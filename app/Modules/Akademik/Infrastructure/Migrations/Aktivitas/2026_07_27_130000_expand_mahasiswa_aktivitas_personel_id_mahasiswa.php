<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            ! Schema::hasTable('mahasiswa_aktivitas_personel')
            || ! Schema::hasColumn('mahasiswa_aktivitas_personel', 'id_mahasiswa')
        ) {
            return;
        }

        DB::unprepared(<<<'SQL'
            ALTER TABLE mahasiswa_aktivitas_personel
                DROP CONSTRAINT IF EXISTS mahasiswa_aktivitas_personel_fk_1;

            ALTER TABLE mahasiswa_aktivitas_personel
                ALTER COLUMN id_mahasiswa TYPE INTEGER
                USING id_mahasiswa::INTEGER;

            ALTER TABLE mahasiswa_aktivitas_personel
                ADD CONSTRAINT mahasiswa_aktivitas_personel_fk_1
                FOREIGN KEY (id_mahasiswa)
                REFERENCES mahasiswa(id)
                ON UPDATE CASCADE
                ON DELETE RESTRICT;
            SQL);
    }

    public function down(): void
    {
        if (
            ! Schema::hasTable('mahasiswa_aktivitas_personel')
            || ! Schema::hasColumn('mahasiswa_aktivitas_personel', 'id_mahasiswa')
        ) {
            return;
        }

        DB::unprepared(<<<'SQL'
            DO $$
            BEGIN
                IF EXISTS (
                    SELECT 1
                    FROM mahasiswa_aktivitas_personel
                    WHERE id_mahasiswa NOT BETWEEN -32768 AND 32767
                ) THEN
                    RAISE EXCEPTION
                        'Cannot restore id_mahasiswa to SMALLINT: values exceed its range.';
                END IF;
            END
            $$;

            ALTER TABLE mahasiswa_aktivitas_personel
                DROP CONSTRAINT IF EXISTS mahasiswa_aktivitas_personel_fk_1;

            ALTER TABLE mahasiswa_aktivitas_personel
                ALTER COLUMN id_mahasiswa TYPE SMALLINT
                USING id_mahasiswa::SMALLINT;

            ALTER TABLE mahasiswa_aktivitas_personel
                ADD CONSTRAINT mahasiswa_aktivitas_personel_fk_1
                FOREIGN KEY (id_mahasiswa)
                REFERENCES mahasiswa(id)
                ON UPDATE CASCADE
                ON DELETE RESTRICT;
            SQL);
    }
};
