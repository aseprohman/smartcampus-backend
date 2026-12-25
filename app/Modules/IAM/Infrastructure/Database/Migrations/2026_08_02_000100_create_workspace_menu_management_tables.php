<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_workspaces', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('code', 32);
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('base_path', 255)->nullable();
            $table->string('icon', 100)->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->string('status', 20)->default('active');
            $table->unsignedBigInteger('menu_revision')->default(1);
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();

            $table->unique('code', 'iam_workspaces_code_unique');
            $table->index(['status', 'sort_order'], 'iam_workspaces_status_order_index');
        });

        Schema::create('iam_workspace_menus', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_iam_workspaces');
            $table->unsignedInteger('parent_id')->nullable();
            $table->string('code', 96);
            $table->string('label', 150);
            $table->string('item_type', 24)->default('internal_link');
            $table->string('route_path', 255)->nullable();
            $table->string('external_url', 1000)->nullable();
            $table->string('target', 16)->default('self');
            $table->string('icon', 100)->nullable();
            $table->integer('sort_order')->default(0);
            $table->unsignedInteger('required_permission_id')->nullable();
            $table->string('status', 20)->default('active');
            $table->jsonb('metadata')->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->uuid('deleted_by')->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();

            $table->unique(['id_iam_workspaces', 'code'], 'iam_workspace_menus_workspace_code_unique');
            $table->unique(['id', 'id_iam_workspaces'], 'iam_workspace_menus_id_workspace_unique');
            $table->index(['id_iam_workspaces', 'parent_id', 'sort_order'], 'iam_workspace_menus_tree_index');
            $table->index(['id_iam_workspaces', 'status'], 'iam_workspace_menus_status_index');
            $table->index('required_permission_id', 'iam_workspace_menus_permission_index');
            $table->foreign('id_iam_workspaces', 'iam_workspace_menus_workspace_foreign')
                ->references('id')->on('iam_workspaces')->restrictOnDelete();
            $table->foreign('parent_id', 'iam_workspace_menus_parent_foreign')
                ->references('id')->on('iam_workspace_menus')->restrictOnDelete();
            $table->foreign('required_permission_id', 'iam_workspace_menus_permission_foreign')
                ->references('id')->on('iam_permissions')->nullOnDelete();
        });

        DB::statement(<<<'SQL'
            ALTER TABLE iam_workspace_menus
            ADD CONSTRAINT iam_workspace_menus_parent_workspace_foreign
            FOREIGN KEY (parent_id, id_iam_workspaces)
            REFERENCES iam_workspace_menus (id, id_iam_workspaces)
            DEFERRABLE INITIALLY IMMEDIATE
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE iam_workspace_menus
            ADD CONSTRAINT iam_workspace_menus_not_self_parent
            CHECK (parent_id IS NULL OR parent_id <> id)
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE iam_workspace_menus
            ADD CONSTRAINT iam_workspace_menus_item_type_check
            CHECK (item_type IN ('group', 'internal_link', 'external_link', 'divider'))
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE iam_workspace_menus
            ADD CONSTRAINT iam_workspace_menus_target_check
            CHECK (target IN ('self', 'blank'))
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE iam_workspace_menus
            ADD CONSTRAINT iam_workspace_menus_destination_check
            CHECK (
                (item_type = 'internal_link' AND route_path IS NOT NULL AND external_url IS NULL)
                OR (item_type = 'external_link' AND external_url IS NOT NULL AND route_path IS NULL)
                OR (item_type IN ('group', 'divider') AND route_path IS NULL AND external_url IS NULL)
            )
        SQL);

        Schema::create('iam_role_workspaces', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_iam_roles');
            $table->unsignedInteger('id_iam_workspaces');
            $table->unsignedInteger('default_menu_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();

            $table->unique(['id_iam_roles', 'id_iam_workspaces'], 'iam_role_workspaces_role_workspace_unique');
            $table->index(['id_iam_workspaces', 'is_active'], 'iam_role_workspaces_workspace_active_index');
            $table->foreign('id_iam_roles', 'iam_role_workspaces_role_foreign')
                ->references('id')->on('iam_roles')->cascadeOnDelete();
            $table->foreign('id_iam_workspaces', 'iam_role_workspaces_workspace_foreign')
                ->references('id')->on('iam_workspaces')->cascadeOnDelete();
        });

        DB::statement(<<<'SQL'
            ALTER TABLE iam_role_workspaces
            ADD CONSTRAINT iam_role_workspaces_default_menu_foreign
            FOREIGN KEY (default_menu_id, id_iam_workspaces)
            REFERENCES iam_workspace_menus (id, id_iam_workspaces)
            ON DELETE SET NULL (default_menu_id)
        SQL);

        Schema::create('iam_role_workspace_menus', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_iam_roles');
            $table->unsignedInteger('id_iam_workspaces');
            $table->unsignedInteger('id_iam_workspace_menus');
            $table->uuid('created_by')->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();

            $table->unique(
                ['id_iam_roles', 'id_iam_workspaces', 'id_iam_workspace_menus'],
                'iam_role_workspace_menus_assignment_unique'
            );
            $table->index(['id_iam_workspaces', 'id_iam_workspace_menus'], 'iam_role_workspace_menus_workspace_menu_index');
            $table->foreign(['id_iam_roles', 'id_iam_workspaces'], 'iam_role_workspace_menus_role_workspace_foreign')
                ->references(['id_iam_roles', 'id_iam_workspaces'])->on('iam_role_workspaces')->cascadeOnDelete();
            $table->foreign(['id_iam_workspace_menus', 'id_iam_workspaces'], 'iam_role_workspace_menus_menu_workspace_foreign')
                ->references(['id', 'id_iam_workspaces'])->on('iam_workspace_menus')->cascadeOnDelete();
        });

        $this->seedWorkspaces();
        $this->backfillLegacyMenus();
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_role_workspace_menus');
        Schema::dropIfExists('iam_role_workspaces');
        Schema::dropIfExists('iam_workspace_menus');
        Schema::dropIfExists('iam_workspaces');
    }

    private function seedWorkspaces(): void
    {
        $now = now();
        $workspaces = [
            ['code' => 'operator', 'name' => 'Operator', 'sort_order' => 10, 'status' => 'active'],
            ['code' => 'lms', 'name' => 'LMS', 'sort_order' => 20, 'status' => 'active'],
            ['code' => 'pmb', 'name' => 'PMB', 'sort_order' => 30, 'status' => 'active'],
            ['code' => 'lecturer', 'name' => 'Lecturer', 'sort_order' => 40, 'status' => 'active'],
            ['code' => 'student', 'name' => 'Student', 'sort_order' => 50, 'status' => 'active'],
            ['code' => 'alumni', 'name' => 'Alumni', 'sort_order' => 60, 'status' => 'inactive'],
        ];

        foreach ($workspaces as $workspace) {
            DB::table('iam_workspaces')->insert([
                ...$workspace,
                'menu_revision' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function backfillLegacyMenus(): void
    {
        if (! Schema::hasTable('iam_menus')) {
            return;
        }

        $workspaceIds = DB::table('iam_workspaces')->pluck('id', 'code');
        $portalMap = [
            'mahasiswa' => 'student',
            'dosen' => 'lecturer',
            'operator' => 'operator',
            'pmb' => 'pmb',
            'alumni' => 'alumni',
            'lms' => 'lms',
        ];
        $legacyMenus = DB::table('iam_menus')->orderBy('id')->get();
        $newIds = [];

        foreach ($legacyMenus as $legacyMenu) {
            $workspaceCode = $portalMap[(string) ($legacyMenu->portal_mode ?? '')] ?? null;
            $workspaceId = $workspaceCode === null ? null : $workspaceIds->get($workspaceCode);

            if ($workspaceId === null) {
                continue;
            }

            $href = trim((string) ($legacyMenu->external_href ?? ''));
            $itemType = $href === '' ? 'group' : (Str::startsWith($href, '/') ? 'internal_link' : 'external_link');
            $permissionId = Schema::hasTable('iam_role_menus')
                ? DB::table('iam_role_menus')->where('id_iam_menus', $legacyMenu->id)->min('id_iam_permissions')
                : null;

            $newIds[(int) $legacyMenu->id] = DB::table('iam_workspace_menus')->insertGetId([
                'id_iam_workspaces' => $workspaceId,
                'parent_id' => null,
                'code' => Str::slug((string) $legacyMenu->text).'-'.$legacyMenu->id,
                'label' => (string) $legacyMenu->text,
                'item_type' => $itemType,
                'route_path' => $itemType === 'internal_link' ? $href : null,
                'external_url' => $itemType === 'external_link' ? $href : null,
                'target' => $itemType === 'external_link' ? 'blank' : 'self',
                'icon' => $legacyMenu->icon,
                'sort_order' => (int) ($legacyMenu->order ?? 0),
                'required_permission_id' => $permissionId,
                'status' => 'active',
                'metadata' => json_encode([
                    'legacy_menu_id' => (int) $legacyMenu->id,
                    'legacy_url_path' => $legacyMenu->url_path,
                    'legacy_class' => $legacyMenu->class,
                ]),
                'created_at' => $legacyMenu->created_at,
                'updated_at' => $legacyMenu->updated_at,
            ]);
        }

        foreach ($legacyMenus as $legacyMenu) {
            $newId = $newIds[(int) $legacyMenu->id] ?? null;
            $newParentId = $newIds[(int) ($legacyMenu->parent ?? 0)] ?? null;

            if ($newId !== null && $newParentId !== null) {
                DB::table('iam_workspace_menus')->where('id', $newId)->update(['parent_id' => $newParentId]);
            }
        }

        if (! Schema::hasTable('iam_role_menus') || ! Schema::hasTable('iam_role_permissions')) {
            return;
        }

        $legacyAssignments = DB::table('iam_role_menus as menu_permission')
            ->join('iam_role_permissions as role_permission', 'role_permission.id_iam_permissions', '=', 'menu_permission.id_iam_permissions')
            ->select(['menu_permission.id_iam_menus', 'role_permission.id_iam_roles'])
            ->distinct()
            ->get();

        foreach ($legacyAssignments as $assignment) {
            $menuId = $newIds[(int) $assignment->id_iam_menus] ?? null;
            $menu = $menuId === null ? null : DB::table('iam_workspace_menus')->where('id', $menuId)->first();

            if ($menu === null) {
                continue;
            }

            DB::table('iam_role_workspaces')->insertOrIgnore([
                'id_iam_roles' => $assignment->id_iam_roles,
                'id_iam_workspaces' => $menu->id_iam_workspaces,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('iam_role_workspace_menus')->insertOrIgnore([
                'id_iam_roles' => $assignment->id_iam_roles,
                'id_iam_workspaces' => $menu->id_iam_workspaces,
                'id_iam_workspace_menus' => $menuId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
