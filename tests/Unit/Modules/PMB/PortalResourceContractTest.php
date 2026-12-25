<?php

namespace Tests\Unit\Modules\PMB;

use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use App\Modules\Master\Infrastructure\Eloquent\MJenjangPendidikan;
use App\Modules\PMB\Infrastructure\Eloquent\Portal\PmbJalurProdi;
use App\Modules\PMB\Infrastructure\Eloquent\Portal\PmbPages;
use App\Modules\PMB\Infrastructure\Eloquent\Seting\MJalurPendaftaran;
use App\Modules\PMB\Presentation\Http\Resources\Portal\PmbJalurProdiResource;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdi;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdiKelas;
use Illuminate\Http\Request;
use Tests\TestCase;

final class PortalResourceContractTest extends TestCase
{
    public function test_jalur_prodi_resource_flattens_relationships_for_ui(): void
    {
        $model = (new PmbJalurProdi)->forceFill([
            'id' => 10,
            'id_tahun_akademik' => 20,
            'id_prodi' => 30,
            'id_jalur_pendaftaran' => 40,
            'id_prodi_kelas' => 50,
            'id_jenjang_pendidikan' => 60,
            'id_pmb_pages' => 70,
        ]);
        $model->setRelation('tahunAkademik', (new MTahunAkademik)->forceFill([
            'tahun_1' => 2026,
            'tahun_2' => 2027,
            'jenis' => 'Ganjil',
        ]));
        $model->setRelation('prodi', (new MProdi)->forceFill(['kode' => 'IF', 'prodi' => 'Informatika']));
        $model->setRelation('jalurPendaftaran', (new MJalurPendaftaran)->forceFill(['jalur_registrasi' => 'Reguler']));
        $model->setRelation('prodiKelas', (new MProdiKelas)->forceFill(['kelas' => 'Karyawan']));
        $model->setRelation('jenjangPendidikan', (new MJenjangPendidikan)->forceFill(['jenjang_pendidikan' => 'Sarjana']));
        $model->setRelation('pmbPages', (new PmbPages)->forceFill(['judul' => 'Pendaftaran Reguler']));

        $resolved = PmbJalurProdiResource::make($model)->resolve(Request::create('/'));

        self::assertSame('Informatika', $resolved['prodi']);
        self::assertSame('Reguler', $resolved['jalur_pendaftaran']);
        self::assertSame('Karyawan', $resolved['prodi_kelas']);
        self::assertSame('Pendaftaran Reguler', $resolved['halaman']);
        self::assertArrayNotHasKey('jalurPendaftaran', $resolved);
        self::assertArrayNotHasKey('tahunAkademik', $resolved);
    }

    public function test_portal_openapi_schemas_only_expose_scalar_card_fields(): void
    {
        $properties = PmbJalurProdiResource::openApiSchema()['properties'];

        self::assertArrayHasKey('tahun_akademik', $properties);
        self::assertArrayHasKey('prodi', $properties);
        self::assertArrayHasKey('jalur_pendaftaran', $properties);
        self::assertArrayNotHasKey('jalurPendaftaran', $properties);
    }
}
