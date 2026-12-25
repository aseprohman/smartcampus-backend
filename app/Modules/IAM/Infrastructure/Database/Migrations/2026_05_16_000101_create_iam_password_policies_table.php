<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iam_password_policies', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code', 64);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->smallInteger('min_length')->default(12);
            $table->smallInteger('max_length')->nullable();
            $table->boolean('require_uppercase')->default(true);
            $table->boolean('require_lowercase')->default(true);
            $table->boolean('require_numbers')->default(true);
            $table->boolean('require_symbols')->default(false);
            $table->smallInteger('password_history_count')->default(5);
            $table->smallInteger('min_age_days')->default(0);
            $table->smallInteger('max_age_days')->nullable();
            $table->smallInteger('lockout_attempts')->nullable();
            $table->smallInteger('lockout_duration_minutes')->nullable();
            $table->string('status', 32)->default('active');
            $table->boolean('is_default')->default(false);
            $table->jsonb('metadata')->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->uuid('deleted_by')->nullable();
            $table->timestampTz('created_at', 0)->nullable();
            $table->timestampTz('updated_at', 0)->nullable();
            $table->timestampTz('deleted_at', 0)->nullable();

            $table->unique('code', 'iam_password_policies_code_unique');
            $table->index('is_default', 'iam_password_policies_is_default_index');
            $table->index('status', 'iam_password_policies_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_password_policies');
    }
};
