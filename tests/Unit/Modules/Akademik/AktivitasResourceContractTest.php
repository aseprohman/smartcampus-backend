<?php

namespace Tests\Unit\Modules\Akademik;

use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitas;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLaporan;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbook;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbookDokumentasi;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MJenisAktivitas;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use App\Modules\Akademik\Presentation\Http\Resources\Aktivitas\MahasiswaAktivitasLaporanResource;
use App\Modules\Akademik\Presentation\Http\Resources\Aktivitas\MahasiswaAktivitasLogbookDokumentasiResource;
use App\Modules\Akademik\Presentation\Http\Resources\Aktivitas\MahasiswaAktivitasLogbookResource;
use App\Modules\Akademik\Presentation\Http\Resources\Aktivitas\MahasiswaAktivitasPembimbingResource;
use App\Modules\Akademik\Presentation\Http\Resources\Aktivitas\MahasiswaAktivitasPersonelResource;
use App\Modules\Akademik\Presentation\Http\Resources\Aktivitas\MahasiswaAktivitasResource;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdi;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AktivitasResourceContractTest extends TestCase
{
    /** @return iterable<string, array{class-string, array<string, string>}> */
    public static function schemas(): iterable
    {
        yield 'aktivitas mahasiswa' => [
            MahasiswaAktivitasResource::class,
            [
                'jenis_aktivitas' => 'string',
                'prodi' => 'string',
                'tahun_akademik' => 'string',
                'jumlah_personel' => 'integer',
                'jumlah_pembimbing' => 'integer',
            ],
        ];

        yield 'personel' => [
            MahasiswaAktivitasPersonelResource::class,
            [
                'nim' => 'string',
                'nama_mahasiswa' => 'string',
            ],
        ];

        yield 'pembimbing' => [
            MahasiswaAktivitasPembimbingResource::class,
            [
                'nidn' => 'string',
                'nama_pembimbing' => 'string',
                'kategori_kegiatan' => 'string',
            ],
        ];

        yield 'logbook' => [
            MahasiswaAktivitasLogbookResource::class,
            [
                'nama_mahasiswa' => 'string',
                'jumlah_dokumentasi' => 'integer',
            ],
        ];

        yield 'dokumentasi logbook' => [
            MahasiswaAktivitasLogbookDokumentasiResource::class,
            [
                'nama_file' => 'string',
                'file_preview' => 'string',
            ],
        ];

        yield 'laporan' => [
            MahasiswaAktivitasLaporanResource::class,
            [
                'nama_file_laporan' => 'string',
                'file_laporan_preview' => 'string',
            ],
        ];
    }

    public function test_new_activity_resources_do_not_expose_relation_objects(): void
    {
        $request = Request::create('/');

        $logbook = (new MahasiswaAktivitasLogbook)->forceFill(['id' => 1]);
        $logbook->setRelation('mahasiswaAktivitasPersonel', null);
        $logbook->setAttribute('dokumentasi_count', 0);
        $logbookData = MahasiswaAktivitasLogbookResource::make($logbook)->resolve($request);

        $document = (new MahasiswaAktivitasLogbookDokumentasi)->forceFill(['id' => 2]);
        $document->setRelation('file', null);
        $documentData = MahasiswaAktivitasLogbookDokumentasiResource::make($document)->resolve($request);

        $report = (new MahasiswaAktivitasLaporan)->forceFill(['id' => 3]);
        $report->setRelation('fileLaporan', null);
        $reportData = MahasiswaAktivitasLaporanResource::make($report)->resolve($request);

        self::assertArrayNotHasKey('mahasiswaAktivitasPersonel', $logbookData);
        self::assertArrayNotHasKey('file', $documentData);
        self::assertArrayNotHasKey('mahasiswaAktivitasLogbook', $documentData);
        self::assertArrayNotHasKey('fileLaporan', $reportData);
        self::assertArrayNotHasKey('mahasiswaAktivitas', $reportData);
    }

    /** @param class-string $resourceClass
     * @param  array<string, string>  $expectedTypes
     */
    #[DataProvider('schemas')]
    public function test_openapi_schema_exposes_contextual_fields(
        string $resourceClass,
        array $expectedTypes,
    ): void {
        $properties = $resourceClass::openApiSchema()['properties'];

        foreach ($expectedTypes as $field => $expectedType) {
            self::assertArrayHasKey($field, $properties);
            self::assertContains($expectedType, (array) $properties[$field]['type']);
        }
    }

    public function test_list_resource_flattens_relations_to_display_values(): void
    {
        $activity = new MahasiswaAktivitas;
        $activity->forceFill([
            'id' => 10,
            'judul' => 'Program Kreativitas Mahasiswa',
            'mahasiswa_aktivitas_personel_count' => 4,
            'mahasiswa_aktivitas_pembimbing_count' => 2,
        ]);
        $activity->setRelation('jenisAktivitas', (new MJenisAktivitas)->forceFill([
            'jenis_aktivitas' => 'Kompetisi',
        ]));
        $activity->setRelation('prodi', (new MProdi)->forceFill([
            'prodi' => 'Sistem Informasi',
        ]));
        $activity->setRelation('tahunAkademik', (new MTahunAkademik)->forceFill([
            'tahun_1' => '2026',
            'tahun_2' => '2027',
            'jenis' => 'Ganjil',
        ]));

        $resolved = MahasiswaAktivitasResource::make($activity)->resolve(Request::create('/'));

        self::assertSame('Kompetisi', $resolved['jenis_aktivitas']);
        self::assertSame('Sistem Informasi', $resolved['prodi']);
        self::assertSame('2026/2027 Ganjil', $resolved['tahun_akademik']);
        self::assertSame(4, $resolved['jumlah_personel']);
        self::assertSame(2, $resolved['jumlah_pembimbing']);
        self::assertArrayNotHasKey('jenisAktivitas', $resolved);
        self::assertIsString($resolved['prodi']);
    }
}
