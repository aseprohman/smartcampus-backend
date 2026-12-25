<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait CorePaymentDatabase
{
    private string $corePaymentDatabasePath;

    protected function setUpCorePaymentDatabase(): void
    {
        $path = tempnam('/tmp', 'core-payment-');

        if ($path === false) {
            throw new \RuntimeException('Unable to create temporary SQLite database for core payment tests.');
        }

        $this->corePaymentDatabasePath = $path;

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', $this->corePaymentDatabasePath);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('m_payment_vendor', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('vendor', 100);
            $table->string('vendor_code', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('id_image_brand')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('m_metode_pembayaran', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('metode_bayar', 100);
            $table->string('keterangan', 200)->nullable();
            $table->boolean('is_active')->nullable()->default(false);
            $table->boolean('is_auto_confirm')->nullable()->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('m_payment_channel', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_metode_pembayaran');
            $table->unsignedInteger('id_payment_vendor');
            $table->text('cara_bayar')->nullable();
            $table->json('info')->nullable();
            $table->boolean('is_active')->nullable()->default(false);
            $table->string('display_name', 100)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    protected function tearDownCorePaymentDatabase(): void
    {
        DB::disconnect('sqlite');

        if (isset($this->corePaymentDatabasePath) && file_exists($this->corePaymentDatabasePath)) {
            unlink($this->corePaymentDatabasePath);
        }
    }
}
