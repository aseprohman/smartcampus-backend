<?php

namespace Tests\Feature\System;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class WorkflowGenericMigrationContractTest extends TestCase
{
    public function test_generic_action_schema_is_additive_and_available(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            self::markTestSkipped('Workflow constraint contract is PostgreSQL-specific.');
        }

        self::assertTrue(Schema::hasColumn('workflow_template_versions', 'previewed_definition_hash'));
        self::assertTrue(Schema::hasColumn('workflow_template_versions', 'previewed_at'));
        self::assertTrue(Schema::hasColumn('workflow_approver_rules', 'actor_resolver_version_id'));
        self::assertTrue(Schema::hasColumn('workflow_events', 'correlation_id'));
        $correlationType = DB::table('information_schema.columns')
            ->where('table_schema', 'public')->where('table_name', 'workflow_events')
            ->where('column_name', 'correlation_id')->value('data_type');
        self::assertSame('character varying', $correlationType);

        $constraints = DB::table('pg_constraint as constraints')
            ->join('pg_class as tables', 'tables.oid', '=', 'constraints.conrelid')
            ->whereIn('tables.relname', ['workflow_nodes', 'workflow_node_instances', 'workflow_approver_rules'])
            ->selectRaw('constraints.conname, pg_get_constraintdef(constraints.oid) as definition')
            ->pluck('definition', 'conname');

        self::assertStringContainsString("'action'", (string) $constraints->get('workflow_nodes_type_chk'));
        self::assertStringContainsString("'failed'", (string) $constraints->get('workflow_node_instances_status_chk'));
        self::assertStringContainsString('workflow_actor_resolver_versions', (string) $constraints->get('workflow_approver_rules_resolver_fk'));
    }
}
