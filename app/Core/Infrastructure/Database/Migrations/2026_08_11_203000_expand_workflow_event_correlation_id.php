<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE workflow_events
            ALTER COLUMN correlation_id TYPE varchar(64)
            USING correlation_id::text
            SQL);
    }

    public function down(): void
    {
        $hasNonUuid = DB::table('workflow_events')
            ->whereNotNull('correlation_id')
            ->whereRaw("correlation_id !~* '^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$'")
            ->exists();
        if ($hasNonUuid) {
            throw new RuntimeException('Cannot narrow workflow correlation_id to UUID while non-UUID trace IDs exist.');
        }

        DB::statement(<<<'SQL'
            ALTER TABLE workflow_events
            ALTER COLUMN correlation_id TYPE uuid
            USING correlation_id::uuid
            SQL);
    }
};
