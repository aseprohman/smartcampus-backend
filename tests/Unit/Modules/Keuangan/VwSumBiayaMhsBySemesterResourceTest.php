<?php

namespace Tests\Unit\Modules\Keuangan;

use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use App\Modules\Keuangan\Infrastructure\Eloquent\Report\VwSumBiayaMhsBySemester;
use App\Modules\Keuangan\Presentation\Http\Resources\Report\VwSumBiayaMhsBySemesterResource;
use Illuminate\Http\Request;
use Tests\TestCase;

final class VwSumBiayaMhsBySemesterResourceTest extends TestCase
{
    public function test_it_exposes_the_academic_period_relation(): void
    {
        $summary = new VwSumBiayaMhsBySemester;
        $summary->forceFill(['id_tahun_akademik' => 55]);

        $period = new MTahunAkademik;
        $period->forceFill(['id' => 55, 'tahun_1' => 2026, 'tahun_2' => 2027, 'jenis' => 'GANJIL']);
        $summary->setRelation('tahunAkademik', $period);

        $resolved = VwSumBiayaMhsBySemesterResource::make($summary)->resolve(Request::create('/'));

        self::assertSame($period, $resolved['tahunAkademik']);
        self::assertSame('id_tahun_akademik', $summary->tahunAkademik()->getForeignKeyName());
        self::assertSame('id', $summary->tahunAkademik()->getOwnerKeyName());
    }
}
