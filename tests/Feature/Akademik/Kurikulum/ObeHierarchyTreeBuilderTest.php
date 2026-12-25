<?php

namespace Tests\Feature\Akademik\Kurikulum;

use App\Modules\Akademik\Application\Services\Kurikulum\ObeHierarchyTreeBuilder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class ObeHierarchyTreeBuilderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createTables();
        $this->seedHierarchy();
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');

        parent::tearDown();
    }

    public function test_sub_cpmk_is_grouped_by_cpmk_cpl_mapping(): void
    {
        $tree = (new ObeHierarchyTreeBuilder)->build(10);

        self::assertIsArray($tree);
        self::assertCount(1, $tree);

        $cplNodes = $tree[0]['children'][0]['children'];

        self::assertSame(['CPL-01', 'CPL-02'], array_column($cplNodes, 'kode'));
        self::assertSame(
            ['SUB-UNTUK-CPL-01'],
            array_column($cplNodes[0]['children'][0]['children'], 'kode'),
        );
        self::assertSame(
            ['SUB-UNTUK-CPL-02'],
            array_column($cplNodes[1]['children'][0]['children'], 'kode'),
        );
        self::assertSame(1001, $cplNodes[0]['children'][0]['children'][0]['id_obe_cpmk_cpl']);
        self::assertSame(1002, $cplNodes[1]['children'][0]['children'][0]['id_obe_cpmk_cpl']);
    }

    private function createTables(): void
    {
        Schema::create('obe_profil_lulusan', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('id_kurikulum');
            $table->string('kode');
            $table->string('profil_lulusan');
            $table->string('deskripsi')->nullable();
            $table->boolean('is_active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('obe_kategori', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->string('kode');
            $table->string('kategori');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('obe_cpl', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('id_kurikulum');
            $table->unsignedInteger('id_obe_kategori');
            $table->string('kode');
            $table->string('deskripsi');
            $table->unsignedSmallInteger('urutan');
            $table->boolean('is_active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('obe_profil_lulusan_cpl', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('id_obe_profil_lulusan');
            $table->unsignedInteger('id_obe_cpl');
            $table->decimal('bobot_kontribusi', 15, 2);
            $table->timestamps();
        });

        Schema::create('m_matkul', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->string('kode');
            $table->string('nama_matkul_ind');
            $table->boolean('is_active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('m_kurikulum_matkul', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('id_kurikulum');
            $table->unsignedInteger('id_matkul');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('obe_cpmk', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('id_kurikulum_matkul');
            $table->string('kode');
            $table->string('deskripsi');
            $table->string('indikator')->nullable();
            $table->unsignedSmallInteger('urutan');
            $table->boolean('is_active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('obe_cpmk_cpl', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('id_obe_cpmk');
            $table->unsignedInteger('id_obe_cpl');
            $table->decimal('bobot_kontribusi', 15, 2);
            $table->timestamps();
        });

        Schema::create('obe_sub_cpmk', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('id_obe_cpmk_cpl');
            $table->string('kode');
            $table->string('deskripsi');
            $table->string('indikator')->nullable();
            $table->unsignedSmallInteger('bobot_cpmk');
            $table->boolean('is_active');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    private function seedHierarchy(): void
    {
        $now = now();
        $timestamps = ['created_at' => $now, 'updated_at' => $now];

        DB::table('obe_profil_lulusan')->insert(array_merge($timestamps, [
            'id' => 1,
            'id_kurikulum' => 10,
            'kode' => 'PL-01',
            'profil_lulusan' => 'Profil lulusan',
            'deskripsi' => null,
            'is_active' => true,
            'deleted_at' => null,
        ]));
        DB::table('obe_kategori')->insert(array_merge($timestamps, [
            'id' => 11,
            'kode' => 'K-01',
            'kategori' => 'Pengetahuan',
            'deleted_at' => null,
        ]));
        DB::table('obe_cpl')->insert([
            array_merge($timestamps, ['id' => 21, 'id_kurikulum' => 10, 'id_obe_kategori' => 11, 'kode' => 'CPL-01', 'deskripsi' => 'CPL pertama', 'urutan' => 1, 'is_active' => true, 'deleted_at' => null]),
            array_merge($timestamps, ['id' => 22, 'id_kurikulum' => 10, 'id_obe_kategori' => 11, 'kode' => 'CPL-02', 'deskripsi' => 'CPL kedua', 'urutan' => 2, 'is_active' => true, 'deleted_at' => null]),
        ]);
        DB::table('obe_profil_lulusan_cpl')->insert([
            array_merge($timestamps, ['id' => 31, 'id_obe_profil_lulusan' => 1, 'id_obe_cpl' => 21, 'bobot_kontribusi' => 50]),
            array_merge($timestamps, ['id' => 32, 'id_obe_profil_lulusan' => 1, 'id_obe_cpl' => 22, 'bobot_kontribusi' => 50]),
        ]);
        DB::table('m_matkul')->insert(array_merge($timestamps, [
            'id' => 41,
            'kode' => 'MK-01',
            'nama_matkul_ind' => 'Mata Kuliah Uji',
            'is_active' => true,
            'deleted_at' => null,
        ]));
        DB::table('m_kurikulum_matkul')->insert(array_merge($timestamps, [
            'id' => 51,
            'id_kurikulum' => 10,
            'id_matkul' => 41,
            'deleted_at' => null,
        ]));
        DB::table('obe_cpmk')->insert(array_merge($timestamps, [
            'id' => 61,
            'id_kurikulum_matkul' => 51,
            'kode' => 'CPMK-01',
            'deskripsi' => 'CPMK yang berkontribusi ke dua CPL',
            'indikator' => 'Indikator CPMK',
            'urutan' => 1,
            'is_active' => true,
            'deleted_at' => null,
        ]));
        DB::table('obe_cpmk_cpl')->insert([
            array_merge($timestamps, ['id' => 1001, 'id_obe_cpmk' => 61, 'id_obe_cpl' => 21, 'bobot_kontribusi' => 50]),
            array_merge($timestamps, ['id' => 1002, 'id_obe_cpmk' => 61, 'id_obe_cpl' => 22, 'bobot_kontribusi' => 50]),
        ]);
        DB::table('obe_sub_cpmk')->insert([
            array_merge($timestamps, ['id' => 2001, 'id_obe_cpmk_cpl' => 1001, 'kode' => 'SUB-UNTUK-CPL-01', 'deskripsi' => 'Sub CPMK pertama', 'indikator' => null, 'bobot_cpmk' => 50, 'is_active' => true, 'deleted_at' => null]),
            array_merge($timestamps, ['id' => 2002, 'id_obe_cpmk_cpl' => 1002, 'kode' => 'SUB-UNTUK-CPL-02', 'deskripsi' => 'Sub CPMK kedua', 'indikator' => null, 'bobot_cpmk' => 50, 'is_active' => true, 'deleted_at' => null]),
        ]);
    }
}
