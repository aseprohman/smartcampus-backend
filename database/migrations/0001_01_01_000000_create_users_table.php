<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // No-op.
        // IAM module owns the overlapping auth tables:
        // - iam_users
        // - iam_password_reset_tokens
        // - iam_sessions
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op.
    }
};
