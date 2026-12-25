<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait KeuanganPaymentVendorUploadDatabase
{
    private string $keuanganPaymentVendorUploadDatabasePath;

    protected function setUpKeuanganPaymentVendorUploadDatabase(): void
    {
        $path = tempnam('/tmp', 'keuangan-payment-vendor-upload-');

        if ($path === false) {
            throw new \RuntimeException('Unable to create temporary SQLite database for payment vendor upload tests.');
        }

        $this->keuanganPaymentVendorUploadDatabasePath = $path;

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', $this->keuanganPaymentVendorUploadDatabasePath);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('file_category', function (Blueprint $table): void {
            $table->smallIncrements('id');
            $table->string('category', 100)->nullable();
            $table->string('description', 200)->nullable();
            $table->string('path', 200)->nullable();
            $table->boolean('is_generated')->nullable();
            $table->boolean('need_parse')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('file', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('file_src', 300)->nullable();
            $table->string('file_size', 100)->nullable();
            $table->string('file_type', 150)->nullable();
            $table->string('description', 200)->nullable();
            $table->unsignedSmallInteger('id_file_category')->nullable();
            $table->uuid('doc_id')->nullable();
            $table->boolean('completed_parse')->nullable();
            $table->boolean('need_parse')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('m_payment_vendor', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('vendor', 100);
            $table->string('vendor_code', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('id_image_brand')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('iam_users', function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('uid')->unique();
            $table->string('username', 100)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('password_hash', 255)->nullable();
            $table->string('status', 50)->nullable();
            $table->string('user_type', 50)->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_assignable')->default(true);
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('m_payment_channel', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('channel', 100)->nullable();
            $table->unsignedInteger('id_payment_vendor')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mahasiswa_account', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('account', 100)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    protected function tearDownKeuanganPaymentVendorUploadDatabase(): void
    {
        DB::disconnect('sqlite');

        if (isset($this->keuanganPaymentVendorUploadDatabasePath) && file_exists($this->keuanganPaymentVendorUploadDatabasePath)) {
            unlink($this->keuanganPaymentVendorUploadDatabasePath);
        }
    }
}
