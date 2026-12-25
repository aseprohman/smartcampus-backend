<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workflow_template_versions', function (Blueprint $table): void {
            $table->char('previewed_definition_hash', 64)->nullable()->after('definition_hash');
            $table->timestampTz('previewed_at', 0)->nullable()->after('previewed_definition_hash');
        });

        Schema::table('workflow_approver_rules', function (Blueprint $table): void {
            $table->unsignedBigInteger('actor_resolver_version_id')->nullable()->after('node_id');
            $table->index('actor_resolver_version_id', 'workflow_approver_rules_resolver_idx');
        });
        DB::statement(<<<'SQL'
            UPDATE workflow_approver_rules
            SET actor_resolver_version_id = (selector->>'resolver_version_id')::bigint
            WHERE jsonb_exists(selector, 'resolver_version_id')
              AND selector->>'resolver_version_id' ~ '^[0-9]+$'
              AND EXISTS (
                  SELECT 1 FROM workflow_actor_resolver_versions versions
                  WHERE versions.id = (selector->>'resolver_version_id')::bigint
              )
            SQL);
        Schema::table('workflow_approver_rules', function (Blueprint $table): void {
            $table->foreign('actor_resolver_version_id', 'workflow_approver_rules_resolver_fk')
                ->references('id')->on('workflow_actor_resolver_versions')->restrictOnDelete();
        });

        Schema::table('workflow_events', function (Blueprint $table): void {
            $table->uuid('correlation_id')->nullable()->after('actor_user_id');
            $table->index('correlation_id', 'workflow_events_correlation_idx');
        });

        DB::statement("ALTER TABLE workflow_nodes ADD CONSTRAINT workflow_nodes_type_action_chk CHECK (node_type IN ('start','approval','gateway','action','end')) NOT VALID");
        DB::statement('ALTER TABLE workflow_nodes VALIDATE CONSTRAINT workflow_nodes_type_action_chk');
        DB::statement('ALTER TABLE workflow_nodes DROP CONSTRAINT workflow_nodes_type_chk');
        DB::statement('ALTER TABLE workflow_nodes RENAME CONSTRAINT workflow_nodes_type_action_chk TO workflow_nodes_type_chk');

        DB::statement("ALTER TABLE workflow_node_instances ADD CONSTRAINT workflow_node_instances_status_failed_chk CHECK (status IN ('waiting','active','approved','rejected','skipped','cancelled','completed','blocked','failed')) NOT VALID");
        DB::statement('ALTER TABLE workflow_node_instances VALIDATE CONSTRAINT workflow_node_instances_status_failed_chk');
        DB::statement('ALTER TABLE workflow_node_instances DROP CONSTRAINT workflow_node_instances_status_chk');
        DB::statement('ALTER TABLE workflow_node_instances RENAME CONSTRAINT workflow_node_instances_status_failed_chk TO workflow_node_instances_status_chk');
    }

    public function down(): void
    {
        if (DB::table('workflow_nodes')->where('node_type', 'action')->exists()
            || DB::table('workflow_node_instances')->where('status', 'failed')->exists()) {
            throw new RuntimeException('Cannot rollback generic workflow action support while action/failed runtime rows exist.');
        }

        DB::statement("ALTER TABLE workflow_nodes ADD CONSTRAINT workflow_nodes_type_legacy_chk CHECK (node_type IN ('start','approval','gateway','end')) NOT VALID");
        DB::statement('ALTER TABLE workflow_nodes VALIDATE CONSTRAINT workflow_nodes_type_legacy_chk');
        DB::statement('ALTER TABLE workflow_nodes DROP CONSTRAINT workflow_nodes_type_chk');
        DB::statement('ALTER TABLE workflow_nodes RENAME CONSTRAINT workflow_nodes_type_legacy_chk TO workflow_nodes_type_chk');

        DB::statement("ALTER TABLE workflow_node_instances ADD CONSTRAINT workflow_node_instances_status_legacy_chk CHECK (status IN ('waiting','active','approved','rejected','skipped','cancelled','completed','blocked')) NOT VALID");
        DB::statement('ALTER TABLE workflow_node_instances VALIDATE CONSTRAINT workflow_node_instances_status_legacy_chk');
        DB::statement('ALTER TABLE workflow_node_instances DROP CONSTRAINT workflow_node_instances_status_chk');
        DB::statement('ALTER TABLE workflow_node_instances RENAME CONSTRAINT workflow_node_instances_status_legacy_chk TO workflow_node_instances_status_chk');

        Schema::table('workflow_events', function (Blueprint $table): void {
            $table->dropIndex('workflow_events_correlation_idx');
            $table->dropColumn('correlation_id');
        });
        Schema::table('workflow_approver_rules', function (Blueprint $table): void {
            $table->dropForeign('workflow_approver_rules_resolver_fk');
            $table->dropIndex('workflow_approver_rules_resolver_idx');
            $table->dropColumn('actor_resolver_version_id');
        });
        Schema::table('workflow_template_versions', function (Blueprint $table): void {
            $table->dropColumn(['previewed_definition_hash', 'previewed_at']);
        });
    }
};
