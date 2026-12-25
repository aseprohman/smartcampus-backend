<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_templates', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('code', 100)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('subject_type', 120);
            $table->string('status', 20)->default('active');
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestampsTz(0);
            $table->softDeletesTz('deleted_at', 0);

            $table->index(['status', 'subject_type'], 'workflow_templates_status_subject_idx');
            $table->foreign('created_by')->references('id')->on('iam_users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('iam_users')->nullOnDelete();
        });

        Schema::create('workflow_template_versions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('template_id');
            $table->unsignedInteger('version');
            $table->unsignedInteger('graph_revision')->default(1);
            $table->string('status', 20)->default('draft');
            $table->char('definition_hash', 64)->nullable();
            $table->unsignedInteger('published_by')->nullable();
            $table->timestampTz('published_at', 0)->nullable();
            $table->timestampsTz(0);

            $table->unique(['template_id', 'version'], 'workflow_template_versions_template_version_un');
            $table->index(['template_id', 'status'], 'workflow_template_versions_template_status_idx');
            $table->foreign('template_id')->references('id')->on('workflow_templates')->cascadeOnDelete();
            $table->foreign('published_by')->references('id')->on('iam_users')->nullOnDelete();
        });

        Schema::create('workflow_nodes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('template_version_id');
            $table->string('node_key', 100);
            $table->string('name', 150);
            $table->string('node_type', 20);
            $table->string('gateway_type', 30)->nullable();
            $table->string('join_policy', 30)->nullable();
            $table->string('approval_policy', 20)->nullable();
            $table->unsignedInteger('quorum_required')->nullable();
            $table->boolean('allow_self_approval')->default(false);
            $table->decimal('position_x', 12, 3)->default(0);
            $table->decimal('position_y', 12, 3)->default(0);
            $table->jsonb('config')->nullable();
            $table->jsonb('ui_metadata')->nullable();
            $table->timestampsTz(0);

            $table->unique(['template_version_id', 'node_key'], 'workflow_nodes_version_key_un');
            $table->unique(['id', 'template_version_id'], 'workflow_nodes_id_version_un');
            $table->index(['template_version_id', 'node_type'], 'workflow_nodes_version_type_idx');
            $table->foreign('template_version_id')->references('id')->on('workflow_template_versions')->cascadeOnDelete();
        });

        Schema::create('workflow_transitions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('template_version_id');
            $table->uuid('from_node_id');
            $table->uuid('to_node_id');
            $table->string('outcome', 30)->default('completed');
            $table->string('label', 120)->nullable();
            $table->unsignedInteger('priority')->default(100);
            $table->jsonb('condition')->nullable();
            $table->timestampsTz(0);

            $table->unique(['template_version_id', 'from_node_id', 'to_node_id', 'outcome'], 'workflow_transitions_path_un');
            $table->index(['template_version_id', 'from_node_id', 'priority'], 'workflow_transitions_route_idx');
            $table->foreign('template_version_id')->references('id')->on('workflow_template_versions')->cascadeOnDelete();
            $table->foreign(['from_node_id', 'template_version_id'], 'workflow_transitions_from_version_fk')
                ->references(['id', 'template_version_id'])->on('workflow_nodes')->cascadeOnDelete();
            $table->foreign(['to_node_id', 'template_version_id'], 'workflow_transitions_to_version_fk')
                ->references(['id', 'template_version_id'])->on('workflow_nodes')->cascadeOnDelete();
        });

        Schema::create('workflow_approver_rules', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->uuid('node_id');
            $table->unsignedInteger('priority')->default(100);
            $table->jsonb('selector');
            $table->boolean('is_required')->default(true);
            $table->timestampsTz(0);

            $table->index(['node_id', 'priority'], 'workflow_approver_rules_node_priority_idx');
            $table->foreign('node_id')->references('id')->on('workflow_nodes')->cascadeOnDelete();
        });

        Schema::create('workflow_actor_resolver_versions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('code', 100);
            $table->unsignedInteger('version');
            $table->string('name', 150);
            $table->string('data_source_code', 120);
            $table->jsonb('query_spec');
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('revision')->default(1);
            $table->char('definition_hash', 64)->nullable();
            $table->char('previewed_definition_hash', 64)->nullable();
            $table->timestampTz('previewed_at', 0)->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('published_by')->nullable();
            $table->timestampTz('published_at', 0)->nullable();
            $table->timestampsTz(0);

            $table->unique(['code', 'version'], 'workflow_actor_resolvers_code_version_un');
            $table->index(['status', 'data_source_code'], 'workflow_actor_resolvers_status_source_idx');
            $table->foreign('created_by')->references('id')->on('iam_users')->nullOnDelete();
            $table->foreign('published_by')->references('id')->on('iam_users')->nullOnDelete();
        });

        Schema::create('workflow_instances', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('template_version_id');
            $table->string('subject_type', 120);
            $table->string('subject_id', 120);
            $table->unsignedInteger('requester_user_id');
            $table->string('status', 20)->default('draft');
            $table->jsonb('context')->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->unsignedInteger('lock_version')->default(1);
            $table->uuid('idempotency_key')->nullable();
            $table->timestampTz('submitted_at', 0)->nullable();
            $table->timestampTz('completed_at', 0)->nullable();
            $table->timestampsTz(0);

            $table->unique('idempotency_key', 'workflow_instances_idempotency_un');
            $table->index(['status', 'created_at'], 'workflow_instances_status_created_idx');
            $table->index(['subject_type', 'subject_id'], 'workflow_instances_subject_idx');
            $table->index(['requester_user_id', 'status'], 'workflow_instances_requester_status_idx');
            $table->foreign('template_version_id')->references('id')->on('workflow_template_versions')->restrictOnDelete();
            $table->foreign('requester_user_id')->references('id')->on('iam_users')->restrictOnDelete();
        });

        Schema::create('workflow_node_instances', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('instance_id');
            $table->uuid('node_id');
            $table->unsignedInteger('attempt')->default(1);
            $table->string('status', 20)->default('waiting');
            $table->jsonb('result')->nullable();
            $table->timestampTz('activated_at', 0)->nullable();
            $table->timestampTz('resolved_at', 0)->nullable();
            $table->timestampsTz(0);

            $table->unique(['instance_id', 'node_id', 'attempt'], 'workflow_node_instances_attempt_un');
            $table->index(['instance_id', 'status'], 'workflow_node_instances_instance_status_idx');
            $table->foreign('instance_id')->references('id')->on('workflow_instances')->cascadeOnDelete();
            $table->foreign('node_id')->references('id')->on('workflow_nodes')->restrictOnDelete();
        });

        Schema::create('workflow_approver_assignments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('node_instance_id');
            $table->unsignedInteger('approver_user_id');
            $table->unsignedBigInteger('source_rule_id')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('decision', 20)->nullable();
            $table->text('notes')->nullable();
            $table->jsonb('eligibility_snapshot')->nullable();
            $table->timestampTz('decided_at', 0)->nullable();
            $table->timestampsTz(0);

            $table->unique(['node_instance_id', 'approver_user_id'], 'workflow_assignments_node_user_un');
            $table->index(['approver_user_id', 'status'], 'workflow_assignments_inbox_idx');
            $table->foreign('node_instance_id')->references('id')->on('workflow_node_instances')->cascadeOnDelete();
            $table->foreign('approver_user_id')->references('id')->on('iam_users')->restrictOnDelete();
            $table->foreign('source_rule_id')->references('id')->on('workflow_approver_rules')->nullOnDelete();
        });

        Schema::create('workflow_transition_events', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->uuid('instance_id');
            $table->uuid('transition_id');
            $table->uuid('from_node_instance_id');
            $table->uuid('to_node_id');
            $table->boolean('condition_result')->default(true);
            $table->timestampTz('fired_at', 0);

            $table->unique(['instance_id', 'transition_id', 'from_node_instance_id'], 'workflow_transition_events_fire_un');
            $table->index(['instance_id', 'to_node_id'], 'workflow_transition_events_arrival_idx');
            $table->foreign('instance_id')->references('id')->on('workflow_instances')->cascadeOnDelete();
            $table->foreign('transition_id')->references('id')->on('workflow_transitions')->restrictOnDelete();
            $table->foreign('from_node_instance_id')->references('id')->on('workflow_node_instances')->cascadeOnDelete();
            $table->foreign('to_node_id')->references('id')->on('workflow_nodes')->restrictOnDelete();
        });

        Schema::create('workflow_events', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->uuid('instance_id');
            $table->uuid('node_instance_id')->nullable();
            $table->unsignedInteger('actor_user_id')->nullable();
            $table->string('event_type', 80);
            $table->jsonb('payload')->nullable();
            $table->uuid('idempotency_key')->nullable();
            $table->timestampTz('occurred_at', 0);

            $table->index(['instance_id', 'occurred_at'], 'workflow_events_timeline_idx');
            $table->unique(['instance_id', 'idempotency_key'], 'workflow_events_instance_idempotency_un');
            $table->foreign('instance_id')->references('id')->on('workflow_instances')->cascadeOnDelete();
            $table->foreign('node_instance_id')->references('id')->on('workflow_node_instances')->nullOnDelete();
            $table->foreign('actor_user_id')->references('id')->on('iam_users')->nullOnDelete();
        });

        DB::statement("ALTER TABLE workflow_templates ADD CONSTRAINT workflow_templates_status_chk CHECK (status IN ('active','retired'))");
        DB::statement("ALTER TABLE workflow_template_versions ADD CONSTRAINT workflow_template_versions_status_chk CHECK (status IN ('draft','published','retired'))");
        DB::statement("ALTER TABLE workflow_nodes ADD CONSTRAINT workflow_nodes_type_chk CHECK (node_type IN ('start','approval','gateway','end'))");
        DB::statement("ALTER TABLE workflow_nodes ADD CONSTRAINT workflow_nodes_gateway_chk CHECK (gateway_type IS NULL OR gateway_type IN ('exclusive','parallel_split','parallel_join'))");
        DB::statement("ALTER TABLE workflow_nodes ADD CONSTRAINT workflow_nodes_join_chk CHECK (join_policy IS NULL OR join_policy IN ('all_incoming','any_incoming'))");
        DB::statement("ALTER TABLE workflow_nodes ADD CONSTRAINT workflow_nodes_approval_chk CHECK (approval_policy IS NULL OR approval_policy IN ('all','any','quorum'))");
        DB::statement("ALTER TABLE workflow_actor_resolver_versions ADD CONSTRAINT workflow_actor_resolvers_status_chk CHECK (status IN ('draft','published','retired'))");
        DB::statement("ALTER TABLE workflow_instances ADD CONSTRAINT workflow_instances_status_chk CHECK (status IN ('draft','running','blocked','approved','rejected','completed','cancelled'))");
        DB::statement("ALTER TABLE workflow_node_instances ADD CONSTRAINT workflow_node_instances_status_chk CHECK (status IN ('waiting','active','approved','rejected','skipped','cancelled','completed','blocked'))");
        DB::statement("ALTER TABLE workflow_approver_assignments ADD CONSTRAINT workflow_assignments_status_chk CHECK (status IN ('pending','approved','rejected','cancelled'))");
        DB::statement("ALTER TABLE workflow_approver_assignments ADD CONSTRAINT workflow_assignments_decision_chk CHECK (decision IS NULL OR decision IN ('approved','rejected'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_events');
        Schema::dropIfExists('workflow_transition_events');
        Schema::dropIfExists('workflow_approver_assignments');
        Schema::dropIfExists('workflow_node_instances');
        Schema::dropIfExists('workflow_instances');
        Schema::dropIfExists('workflow_actor_resolver_versions');
        Schema::dropIfExists('workflow_approver_rules');
        Schema::dropIfExists('workflow_transitions');
        Schema::dropIfExists('workflow_nodes');
        Schema::dropIfExists('workflow_template_versions');
        Schema::dropIfExists('workflow_templates');
    }
};
