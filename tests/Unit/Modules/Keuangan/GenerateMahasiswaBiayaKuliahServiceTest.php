<?php

namespace Tests\Unit\Modules\Keuangan;

use App\Modules\Keuangan\Application\DTO\Tagihan\GenerateMahasiswaBiayaKuliahData;
use App\Modules\Keuangan\Application\Services\Tagihan\GenerateMahasiswaBiayaKuliahService;
use Illuminate\Database\Query\Builder;
use ReflectionMethod;
use Tests\TestCase;

final class GenerateMahasiswaBiayaKuliahServiceTest extends TestCase
{
    public function test_candidate_template_is_matched_by_program_semester_and_registration_type(): void
    {
        $method = new ReflectionMethod(GenerateMahasiswaBiayaKuliahService::class, 'candidateQuery');
        $query = $method->invoke(
            new GenerateMahasiswaBiayaKuliahService(),
            new GenerateMahasiswaBiayaKuliahData(
                tahunAkademikId: 55,
                prodiId: 5,
                prodiKelasId: 1,
                periodeMasukId: 52,
            ),
        );

        self::assertInstanceOf(Builder::class, $query);

        $sql = $query->toSql();

        self::assertStringContainsString('"pkb"."id_program_kuliah" = "vf"."id_program_kuliah"', $sql);
        self::assertStringContainsString('"pkb"."semester" = "vf"."semester"', $sql);
        self::assertStringContainsString('"pkb"."id_ref_jenis_pendaftaran" = "vf"."id_ref_jenis_pendaftaran"', $sql);
        self::assertStringNotContainsString('"pkb"."id_tahun_akademik"', $sql);
        self::assertStringContainsString('"ma"."is_active"', $sql);
        self::assertStringNotContainsString('"vf"."is_active_studi"', $sql);
        self::assertStringContainsString('"ma"."id_periode_masuk"', $sql);
        self::assertSame([55, true, 5, 1, 52], array_slice($query->getBindings(), 0, 5));
    }
}
