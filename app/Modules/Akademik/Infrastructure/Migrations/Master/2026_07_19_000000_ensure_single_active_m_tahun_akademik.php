<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const INDEX_NAME = 'm_tahun_akademik_single_active_un';

    public function up(): void
    {
        DB::statement(<<<'SQL'
            WITH ranked_active_years AS (
                SELECT
                    id,
                    ROW_NUMBER() OVER (
                        ORDER BY updated_at DESC NULLS LAST, id DESC
                    ) AS active_rank
                FROM m_tahun_akademik
                WHERE is_active = TRUE
                  AND deleted_at IS NULL
            )
            UPDATE m_tahun_akademik AS academic_year
            SET is_active = FALSE,
                updated_at = CURRENT_TIMESTAMP
            FROM ranked_active_years
            WHERE academic_year.id = ranked_active_years.id
              AND ranked_active_years.active_rank > 1
            SQL);

        DB::statement(sprintf(
            'CREATE UNIQUE INDEX %s ON m_tahun_akademik (is_active) WHERE is_active = TRUE AND deleted_at IS NULL',
            self::INDEX_NAME,
        ));
    }

    public function down(): void
    {
        DB::statement(sprintf('DROP INDEX IF EXISTS %s', self::INDEX_NAME));
    }
};
