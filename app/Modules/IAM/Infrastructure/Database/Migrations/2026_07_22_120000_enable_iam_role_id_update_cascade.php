<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, string> */
    private array $constraints = [
        'iam_user_roles' => 'iam_user_roles_id_iam_roles_foreign',
        'iam_role_permissions' => 'iam_role_permissions_id_iam_roles_foreign',
        'iam_role_access_scope_rules' => 'iam_role_access_scope_rules_id_iam_roles_foreign',
    ];

    public function up(): void
    {
        $this->replaceForeignKeys('ON UPDATE CASCADE ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->replaceForeignKeys('ON DELETE CASCADE');
    }

    private function replaceForeignKeys(string $actions): void
    {
        foreach ($this->constraints as $table => $constraint) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            DB::statement(sprintf('ALTER TABLE %s DROP CONSTRAINT IF EXISTS %s', $table, $constraint));
            DB::statement(sprintf(
                'ALTER TABLE %s ADD CONSTRAINT %s FOREIGN KEY (id_iam_roles) REFERENCES iam_roles(id) %s',
                $table,
                $constraint,
                $actions,
            ));
        }
    }
};
