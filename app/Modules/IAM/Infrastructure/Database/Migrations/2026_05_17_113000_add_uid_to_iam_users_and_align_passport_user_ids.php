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
        $this->ensureIamUsersUidColumn();
        $this->backfillIamUsersUid();
        $this->alignPassportUserIdColumn('oauth_access_tokens');
        $this->alignPassportUserIdColumn('oauth_auth_codes');
        $this->alignPassportUserIdColumn('oauth_device_codes');
    }

    public function down(): void
    {
        // Irreversible because existing Passport rows are remapped to iam_users.uid.
    }

    private function ensureIamUsersUidColumn(): void
    {
        if (! Schema::hasTable('iam_users')) {
            return;
        }

        if (! Schema::hasColumn('iam_users', 'uid')) {
            Schema::table('iam_users', function (Blueprint $table): void {
                $table->uuid('uid')->nullable()->after('id');
            });
        }
    }

    private function backfillIamUsersUid(): void
    {
        if (! Schema::hasTable('iam_users') || ! Schema::hasColumn('iam_users', 'uid')) {
            return;
        }

        $users = DB::table('iam_users')
            ->select(['id', 'uid'])
            ->orderBy('id')
            ->get();

        foreach ($users as $user) {
            if (! empty($user->uid)) {
                continue;
            }

            DB::table('iam_users')
                ->where('id', $user->id)
                ->update(['uid' => (string) Str::uuid()]);
        }

        $hasUnique = DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->where('tablename', 'iam_users')
            ->where('indexname', 'iam_users_uid_unique')
            ->exists();

        if (! $hasUnique) {
            DB::statement('ALTER TABLE "iam_users" ADD CONSTRAINT "iam_users_uid_unique" UNIQUE ("uid")');
        }

        DB::statement('ALTER TABLE "iam_users" ALTER COLUMN "uid" SET NOT NULL');
    }

    private function alignPassportUserIdColumn(string $table): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'user_id')) {
            return;
        }

        $columnType = DB::table('information_schema.columns')
            ->where('table_schema', 'public')
            ->where('table_name', $table)
            ->where('column_name', 'user_id')
            ->value('data_type');

        if ($columnType === 'uuid') {
            DB::statement(sprintf(
                'UPDATE "%s" AS t SET "user_id" = u."uid" FROM "iam_users" AS u WHERE t."user_id" IS NOT NULL AND t."user_id"::text = u."id"::text',
                $table
            ));

            return;
        }

        DB::statement(sprintf(
            'ALTER TABLE "%s" ADD COLUMN "user_id_uuid" uuid NULL',
            $table
        ));

        DB::statement(sprintf(
            'UPDATE "%1$s" AS t SET "user_id_uuid" = u."uid" FROM "iam_users" AS u WHERE t."user_id" IS NOT NULL AND t."user_id"::text = u."id"::text',
            $table
        ));

        DB::statement(sprintf(
            'ALTER TABLE "%s" DROP COLUMN "user_id"',
            $table
        ));

        DB::statement(sprintf(
            'ALTER TABLE "%s" RENAME COLUMN "user_id_uuid" TO "user_id"',
            $table
        ));

        DB::statement(sprintf(
            'CREATE INDEX IF NOT EXISTS "%1$s_user_id_index" ON "%1$s" ("user_id")',
            $table
        ));
    }
};
