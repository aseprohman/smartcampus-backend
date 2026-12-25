<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Compatibility backfill retired by final iam_routes / iam_routes_permissions schema.
    }

    public function down(): void
    {
        // No-op.
    }
};
