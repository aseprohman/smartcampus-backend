<?php

namespace Tests\Unit;

use App\Modules\Akademik\Application\Queries\Jadwal\GetJadwalKelasWidgetQuery;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class GetJadwalKelasWidgetQueryTest extends TestCase
{
    public function test_empty_student_scope_returns_no_rows_without_running_unscoped_query(): void
    {
        DB::shouldReceive('select')->never();

        $result = (new GetJadwalKelasWidgetQuery)->execute($this->filters(), []);

        self::assertSame([], $result['rows']);
        self::assertSame([], $result['events']);
        self::assertSame(0, $result['summary']['total_jadwal']);
    }

    public function test_student_scope_is_applied_as_schedule_id_allow_list(): void
    {
        DB::shouldReceive('select')
            ->once()
            ->withArgs(function (string $sql, array $bindings): bool {
                self::assertStringContainsString('AND jkm.id IN (?, ?)', $sql);
                self::assertSame([31, 44], array_slice($bindings, -2));

                return true;
            })
            ->andReturn([]);

        (new GetJadwalKelasWidgetQuery)->execute($this->filters(), [44, 31, 44]);
    }

    public function test_it_filters_widget_by_prodi_class_matkul_class_and_jadwal_kelas_dosen(): void
    {
        DB::shouldReceive('select')
            ->once()
            ->withArgs(function (string $sql, array $bindings): bool {
                self::assertStringContainsString('jkm.id_matkul = CAST(? AS integer)', $sql);
                self::assertStringContainsString('jkm.id_prodi_kelas = CAST(? AS integer)', $sql);
                self::assertStringContainsString('LOWER(TRIM(jkm.kelas)) = LOWER(CAST(? AS text))', $sql);
                self::assertStringContainsString('FROM public.jadwal_kelas_dosen jkd_filter', $sql);
                self::assertStringContainsString('jkd_filter.id_dosen = CAST(? AS integer)', $sql);
                self::assertStringContainsString('jkd_filter.deleted_at IS NULL', $sql);
                self::assertSame(
                    [52, null, null, 8, 8, null, null, 101, 101, 'A', 'A', 77, 77, null, null],
                    $bindings,
                );

                return true;
            })
            ->andReturn([]);

        $result = (new GetJadwalKelasWidgetQuery)->execute([
            'id_tahun_akademik' => 52,
            'id_prodi' => null,
            'id_prodi_kelas' => 8,
            'id_hari' => null,
            'id_matkul' => 101,
            'kelas' => 'A',
            'id_dosen' => 77,
            'is_online' => null,
        ]);

        self::assertSame(101, $result['filters']['id_matkul']);
        self::assertSame(8, $result['filters']['id_prodi_kelas']);
        self::assertSame('A', $result['filters']['kelas']);
        self::assertSame(77, $result['filters']['id_dosen']);
        self::assertSame([], $result['rows']);
    }

    /** @return array{id_tahun_akademik:int,id_prodi:null,id_prodi_kelas:null,id_hari:null,id_matkul:null,kelas:null,id_dosen:null,is_online:null} */
    private function filters(): array
    {
        return [
            'id_tahun_akademik' => 52,
            'id_prodi' => null,
            'id_prodi_kelas' => null,
            'id_hari' => null,
            'id_matkul' => null,
            'kelas' => null,
            'id_dosen' => null,
            'is_online' => null,
        ];
    }
}
