<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait PmbCalonDokumenUploadDatabase
{
    private string $pmbCalonDokumenUploadDatabasePath;

    protected function setUpPmbCalonDokumenUploadDatabase(): void
    {
        $path = tempnam('/tmp', 'pmb-dokumen-upload-');

        if ($path === false) {
            throw new \RuntimeException('Unable to create temporary SQLite database for PMB dokumen upload tests.');
        }

        $this->pmbCalonDokumenUploadDatabasePath = $path;

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', $this->pmbCalonDokumenUploadDatabasePath);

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

        Schema::create('pmb_calon', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nomor', 30)->nullable();
            $table->string('nama_lengkap', 50)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mahasiswa', function (Blueprint $table): void {
            $table->increments('id');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pmb_calon_dokumen', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('id_pmb_calon');
            $table->integer('id_file');
            $table->boolean('is_valid')->nullable();
            $table->string('notes', 100)->nullable();
            $table->unsignedInteger('id_mahasiswa')->nullable();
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
    }

    protected function tearDownPmbCalonDokumenUploadDatabase(): void
    {
        DB::disconnect('sqlite');

        if (isset($this->pmbCalonDokumenUploadDatabasePath) && file_exists($this->pmbCalonDokumenUploadDatabasePath)) {
            unlink($this->pmbCalonDokumenUploadDatabasePath);
        }
    }
}
