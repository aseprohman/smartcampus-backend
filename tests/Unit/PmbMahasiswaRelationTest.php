<?php

namespace Tests\Unit;

use App\Modules\Mahasiswa\Infrastructure\Eloquent\Profil\Mahasiswa;
use App\Modules\PMB\Application\Services\Register\PmbCalonDokumenMutationService;
use App\Modules\PMB\Application\Services\Register\PmbSekolahMutationService;
use App\Modules\PMB\Infrastructure\Eloquent\Register\PmbCalonDokumen;
use App\Modules\PMB\Infrastructure\Eloquent\Register\PmbSekolah;
use App\Modules\PMB\Presentation\Http\Resources\Register\CalonDokumenResource;
use App\Modules\PMB\Presentation\Http\Resources\Register\SekolahResource;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Tests\TestCase;

final class PmbMahasiswaRelationTest extends TestCase
{
    public function test_models_define_id_mahasiswa_as_fillable_belongs_to_relation(): void
    {
        $dokumen = new PmbCalonDokumen;
        $sekolah = new PmbSekolah;

        self::assertContains('id_mahasiswa', $dokumen->getFillable());
        self::assertContains('id_mahasiswa', $sekolah->getFillable());
        self::assertInstanceOf(BelongsTo::class, $dokumen->mahasiswa());
        self::assertInstanceOf(BelongsTo::class, $sekolah->mahasiswa());
        self::assertSame('id_mahasiswa', $dokumen->mahasiswa()->getForeignKeyName());
        self::assertSame('id_mahasiswa', $sekolah->mahasiswa()->getForeignKeyName());
    }

    public function test_mutation_services_accept_id_mahasiswa(): void
    {
        $dokumen = (new PmbCalonDokumenMutationService)->makeFilled(['id_mahasiswa' => 41]);
        $sekolah = (new PmbSekolahMutationService)->makeFilled(['id_mahasiswa' => 42]);

        self::assertSame(41, $dokumen->id_mahasiswa);
        self::assertSame(42, $sekolah->id_mahasiswa);
    }

    public function test_endpoint_resources_expose_id_mahasiswa(): void
    {
        $dokumen = new PmbCalonDokumen(['id_mahasiswa' => 51]);
        $sekolah = new PmbSekolah(['id_mahasiswa' => 52]);
        $request = Request::create('/');

        self::assertSame(51, CalonDokumenResource::make($dokumen)->toArray($request)['id_mahasiswa']);
        self::assertSame(52, SekolahResource::make($sekolah)->toArray($request)['id_mahasiswa']);
    }

    public function test_mahasiswa_exposes_inverse_relations(): void
    {
        $mahasiswa = new Mahasiswa;

        self::assertSame('id_mahasiswa', $mahasiswa->pmbCalonDokumen()->getForeignKeyName());
        self::assertSame('id_mahasiswa', $mahasiswa->pmbSekolahByMahasiswa()->getForeignKeyName());
    }
}
