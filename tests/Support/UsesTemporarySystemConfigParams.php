<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait UsesTemporarySystemConfigParams
{
    protected function setUpTemporarySystemConfigParams(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                CREATE TEMPORARY TABLE system_config_params (
                    id serial PRIMARY KEY,
                    id_config_categories smallint NOT NULL,
                    config_key varchar(100) NOT NULL,
                    config_desc varchar(100),
                    config_value text,
                    is_masking boolean DEFAULT false,
                    is_active boolean DEFAULT true,
                    created_at timestamp,
                    updated_at timestamp
                ) ON COMMIT PRESERVE ROWS
                SQL);

            return;
        }

        Schema::create('system_config_params', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedSmallInteger('id_config_categories');
            $table->string('config_key');
            $table->string('config_desc')->nullable();
            $table->text('config_value')->nullable();
            $table->boolean('is_masking')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    protected function tearDownTemporarySystemConfigParams(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP TABLE IF EXISTS pg_temp.system_config_params');

            return;
        }

        Schema::dropIfExists('system_config_params');
    }
}
