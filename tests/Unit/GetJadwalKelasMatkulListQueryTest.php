<?php

namespace Tests\Unit;

use App\Modules\Akademik\Application\DTO\Jadwal\IndexJadwalKelasMatkulData;
use App\Modules\Akademik\Application\Queries\Jadwal\GetJadwalKelasMatkulListQuery;
use App\Modules\Akademik\Domain\Contracts\Jadwal\JadwalKelasMatkulRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Mockery;
use Tests\TestCase;

final class GetJadwalKelasMatkulListQueryTest extends TestCase
{
    public function test_student_schedule_scope_does_not_leak_into_catalog_filters(): void
    {
        $paginator = Mockery::mock(LengthAwarePaginator::class);
        $repository = Mockery::mock(JadwalKelasMatkulRepositoryInterface::class);
        $repository
            ->shouldReceive('paginate')
            ->once()
            ->with(
                Mockery::on(static function (array $criteria): bool {
                    return $criteria['filters'] === [
                        'id_prodi' => ['search' => 29],
                        'id_tahun_akademik' => ['search' => 55],
                        'id_prodi_kelas' => ['search' => 2],
                    ] && $criteria['allowed_ids'] === [4, 8];
                }),
                10,
                1,
            )
            ->andReturn($paginator);

        $query = new GetJadwalKelasMatkulListQuery($repository);

        self::assertSame(
            $paginator,
            $query->execute(
                new IndexJadwalKelasMatkulData(
                    filters: [
                        'id_prodi' => ['search' => 29],
                        'id_tahun_akademik' => ['search' => 55],
                        'id_prodi_kelas' => ['search' => 2],
                    ],
                    page: 1,
                    perPage: 10,
                    sortBy: 'id',
                    sortDirection: 'desc',
                ),
                ['allowed_ids' => [4, 8]],
            ),
        );
    }
}
