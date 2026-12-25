<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('iam_menus')) {
            $this->createPortalModeEnum();

            Schema::create('iam_menus', function (Blueprint $table): void {
                $table->increments('id');
                $table->string('text');
                $table->integer('url_path')->nullable();
                $table->unsignedInteger('parent')->nullable();
                $table->smallInteger('order')->nullable();
                $table->string('class')->nullable();
                $table->string('icon')->nullable();
                $table->string('external_href')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->timestamp('updated_at')->nullable();
            });

            DB::statement("ALTER TABLE iam_menus ADD COLUMN portal_mode iam_menu_portal_mode NULL");
        } elseif (! Schema::hasColumn('iam_menus', 'portal_mode')) {
            $this->createPortalModeEnum();
            DB::statement("ALTER TABLE iam_menus ADD COLUMN portal_mode iam_menu_portal_mode NULL");
        }

        if (! Schema::hasTable('iam_role_menus')) {
            Schema::create('iam_role_menus', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('id_iam_menus');
                $table->unsignedInteger('id_iam_permissions');
                $table->timestampTz('created_at', 0)->nullable();
                $table->timestampTz('updated_at', 0)->nullable();
            });
        }

        $this->createMenuIndexesAndConstraints();
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_role_menus');
        Schema::dropIfExists('iam_menus');

        DB::statement(<<<'SQL'
            DO $$
            BEGIN
                DROP TYPE IF EXISTS iam_menu_portal_mode;
            EXCEPTION
                WHEN dependent_objects_still_exist THEN
                    NULL;
            END $$;
        SQL);
    }

    private function createPortalModeEnum(): void
    {
        DB::statement(<<<'SQL'
            DO $$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'iam_menu_portal_mode') THEN
                    CREATE TYPE iam_menu_portal_mode AS ENUM (
                        'mahasiswa',
                        'dosen',
                        'operator',
                        'pmb',
                        'alumni',
                        'lms'
                    );
                END IF;
            END $$;
        SQL);
    }

    private function createMenuIndexesAndConstraints(): void
    {
        DB::statement('CREATE INDEX IF NOT EXISTS iam_menus_parent_index ON iam_menus (parent)');
        DB::statement('CREATE INDEX IF NOT EXISTS iam_menus_order_index ON iam_menus ("order")');
        DB::statement('CREATE INDEX IF NOT EXISTS iam_menus_portal_mode_index ON iam_menus (portal_mode)');
        DB::statement('CREATE INDEX IF NOT EXISTS iam_role_menus_menu_id_index ON iam_role_menus (id_iam_menus)');
        DB::statement('CREATE INDEX IF NOT EXISTS iam_role_menus_permission_id_index ON iam_role_menus (id_iam_permissions)');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS iam_role_menus_menu_permission_unique ON iam_role_menus (id_iam_menus, id_iam_permissions)');

        DB::statement(<<<'SQL'
            DO $$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1
                    FROM pg_constraint
                    WHERE conname = 'iam_menus_parent_foreign'
                ) THEN
                    ALTER TABLE iam_menus
                    ADD CONSTRAINT iam_menus_parent_foreign
                    FOREIGN KEY (parent) REFERENCES iam_menus(id) ON DELETE SET NULL;
                END IF;
            END $$;
        SQL);

        DB::statement(<<<'SQL'
            DO $$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1
                    FROM pg_constraint
                    WHERE conname = 'iam_role_menus_id_iam_menus_foreign'
                ) THEN
                    ALTER TABLE iam_role_menus
                    ADD CONSTRAINT iam_role_menus_id_iam_menus_foreign
                    FOREIGN KEY (id_iam_menus) REFERENCES iam_menus(id) ON DELETE CASCADE;
                END IF;
            END $$;
        SQL);

        DB::statement(<<<'SQL'
            DO $$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1
                    FROM pg_constraint
                    WHERE conname = 'iam_role_menus_id_iam_permissions_foreign'
                ) THEN
                    ALTER TABLE iam_role_menus
                    ADD CONSTRAINT iam_role_menus_id_iam_permissions_foreign
                    FOREIGN KEY (id_iam_permissions) REFERENCES iam_permissions(id) ON DELETE CASCADE;
                END IF;
            END $$;
        SQL);
    }
};
