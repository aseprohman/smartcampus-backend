<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait CoreXlsImporterDatabase
{
    private string $coreXlsImporterDatabasePath;

    protected function setUpCoreXlsImporterDatabase(): void
    {
        $path = tempnam('/tmp', 'core-xls-importer-');

        if ($path === false) {
            throw new \RuntimeException('Unable to create temporary SQLite database for XLS importer tests.');
        }

        $this->coreXlsImporterDatabasePath = $path;

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', $this->coreXlsImporterDatabasePath);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('ref_fakultas', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('kode', 50)->unique();
            $table->string('nama', 100);
        });

        Schema::create('ref_prodi', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('kode', 50)->unique();
            $table->unsignedInteger('fakultas_id');
            $table->string('nama', 100);
        });

        Schema::create('import_mahasiswa', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nim', 50);
            $table->string('nama', 100);
            $table->unsignedInteger('prodi_id');
            $table->unsignedInteger('fakultas_id');
        });

        Schema::create('import_kontak_mahasiswa', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('mahasiswa_id');
            $table->string('no_hp', 50)->nullable();
        });
    }

    protected function seedCoreXlsImporterReferences(): void
    {
        DB::table('ref_fakultas')->insert([
            ['id' => 1, 'kode' => 'FK', 'nama' => 'Fakultas Komputer'],
            ['id' => 2, 'kode' => 'FE', 'nama' => 'Fakultas Ekonomi'],
        ]);

        DB::table('ref_prodi')->insert([
            ['id' => 10, 'kode' => 'IF', 'fakultas_id' => 1, 'nama' => 'Informatika'],
            ['id' => 20, 'kode' => 'AK', 'fakultas_id' => 2, 'nama' => 'Akuntansi'],
        ]);
    }

    protected function tearDownCoreXlsImporterDatabase(): void
    {
        DB::disconnect('sqlite');

        if (isset($this->coreXlsImporterDatabasePath) && file_exists($this->coreXlsImporterDatabasePath)) {
            unlink($this->coreXlsImporterDatabasePath);
        }
    }
}
