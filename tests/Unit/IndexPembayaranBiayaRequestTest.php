<?php

namespace Tests\Unit;

use App\Modules\Keuangan\Application\Queries\Tagihan\GetPembayaranBiayaListQuery;
use Illuminate\Database\Query\Builder;
use App\Modules\Keuangan\Presentation\Http\Requests\Tagihan\IndexPembayaranBiayaRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class IndexPembayaranBiayaRequestTest extends TestCase
{
    public function test_rejects_invalid_payment_filter_values(): void
    {
        $rules = (new IndexPembayaranBiayaRequest)->rules();
        $validator = Validator::make([
            'nim' => str_repeat('1', 31),
            'tanggal_mulai' => '2026-08-20',
            'tanggal_selesai' => '2026-08-19',
            'sort_by' => 'id_payment_vendor',
        ], $rules);

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('nim', $validator->errors()->toArray());
        self::assertArrayHasKey('tanggal_selesai', $validator->errors()->toArray());
        self::assertArrayHasKey('sort_by', $validator->errors()->toArray());
    }

    public function test_accepts_new_server_side_filter_keys(): void
    {
        $rules = (new IndexPembayaranBiayaRequest)->rules();
        $validator = Validator::make([
            'nim' => 'FB250033',
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2026-08-31',
            'search' => 'Rahman',
            'search_nama' => 'Cokro',
        ], $rules);

        self::assertTrue($validator->passes());
        self::assertArrayHasKey('id_prodi_kelas', $rules);
        self::assertArrayHasKey('id_periode_masuk', $rules);
        self::assertArrayHasKey('search_nama', $rules);
    }

    public function test_search_nama_filters_the_student_name_in_the_shared_query_context(): void
    {
        $queryService = new GetPembayaranBiayaListQuery;
        $baseQuery = new \ReflectionMethod($queryService, 'baseQuery');
        /** @var Builder $query */
        $query = $baseQuery->invoke($queryService);
        $applyContext = new \ReflectionMethod($queryService, 'applyContext');
        $applyContext->invoke($queryService, $query, ['search_nama' => 'Cokro'], false);

        self::assertStringContainsString('mahasiswa.nama ILIKE ?', $query->toSql());
        self::assertContains('%Cokro%', $query->getBindings());
    }
}
