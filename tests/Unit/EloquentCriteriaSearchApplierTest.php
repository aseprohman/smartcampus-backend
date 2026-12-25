<?php

namespace Tests\Unit;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Modules\Keuangan\Infrastructure\Eloquent\Beasiswa\BeasiswaPenerima;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MMetodePembayaran;
use App\Modules\Keuangan\Infrastructure\Eloquent\Tagihan\MahasiswaAccount;
use Tests\Support\KeuanganMahasiswaAccountSortDatabase;
use Tests\TestCase;

final class EloquentCriteriaSearchApplierTest extends TestCase
{
    use KeuanganMahasiswaAccountSortDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpKeuanganMahasiswaAccountSortDatabase();
    }

    protected function tearDown(): void
    {
        $this->tearDownKeuanganMahasiswaAccountSortDatabase();

        parent::tearDown();
    }

    public function test_apply_handles_global_text_search(): void
    {
        $applier = new EloquentCriteriaSearchApplier;
        $query = MahasiswaAccount::query();

        $applier->apply(
            $query,
            search: 'ha',
            filters: [],
            filterableColumns: ['nim', 'nama'],
            textSearchColumns: ['nim', 'nama'],
        );

        self::assertSame([10, 20], $query->orderBy('id')->pluck('id')->all());
    }

    public function test_apply_handles_search_filter_and_range_filter(): void
    {
        $applier = new EloquentCriteriaSearchApplier;
        $query = MahasiswaAccount::query();

        $applier->apply(
            $query,
            search: null,
            filters: [
                'nama' => ['search' => 'a'],
                'id_periode_masuk' => ['from' => 2],
            ],
            filterableColumns: ['nim', 'nama', 'id_periode_masuk'],
            textSearchColumns: ['nim', 'nama'],
        );

        self::assertSame([20], $query->orderBy('id')->pluck('id')->all());
    }

    public function test_apply_handles_exact_filter_and_where_in_filter(): void
    {
        $applier = new EloquentCriteriaSearchApplier;
        $query = MahasiswaAccount::query();

        $applier->apply(
            $query,
            search: null,
            filters: [
                'id_ref_jenis_pendaftaran' => 1,
                'id_prodi' => [2, 3],
            ],
            filterableColumns: ['id_ref_jenis_pendaftaran', 'id_prodi'],
            textSearchColumns: [],
        );

        self::assertSame([10, 30], $query->orderBy('id')->pluck('id')->all());
    }

    public function test_apply_converts_boolean_filter_values_to_integer_flags(): void
    {
        $applier = new EloquentCriteriaSearchApplier;
        $query = MMetodePembayaran::query();

        $applier->apply(
            $query,
            search: null,
            filters: [
                'is_active' => true,
            ],
            filterableColumns: ['is_active'],
            textSearchColumns: [],
        );

        self::assertSame([1], $query->orderBy('id')->pluck('id')->all());

        $query = MMetodePembayaran::query();

        $applier->apply(
            $query,
            search: null,
            filters: [
                'is_active' => false,
            ],
            filterableColumns: ['is_active'],
            textSearchColumns: [],
        );

        self::assertSame([2], $query->orderBy('id')->pluck('id')->all());
    }

    public function test_apply_handles_nested_relation_global_text_search_from_catalog(): void
    {
        $applier = new EloquentCriteriaSearchApplier;
        $query = BeasiswaPenerima::query();

        $applier->apply(
            $query,
            search: 'Tek',
            filters: [],
            filterableColumns: ['id_beasiswa', 'id_mahasiswa_account', 'id_tahun_akademik', 'jml_beasiswa'],
            textSearchColumns: [],
            searchableMap: [
                'mahasiswa_account_prodi' => [
                    'target' => 'mahasiswaAccount.prodi.prodi',
                    'mode' => 'text',
                ],
            ],
        );

        self::assertSame([100], $query->orderBy('id')->pluck('id')->all());
    }

    public function test_apply_handles_nested_relation_text_filter_from_catalog(): void
    {
        $applier = new EloquentCriteriaSearchApplier;
        $query = BeasiswaPenerima::query();

        $applier->apply(
            $query,
            search: null,
            filters: [
                'mahasiswa_account_prodi' => ['search' => 'Bio'],
            ],
            filterableColumns: ['id_beasiswa', 'id_mahasiswa_account', 'id_tahun_akademik', 'jml_beasiswa'],
            textSearchColumns: [],
            searchableMap: [
                'mahasiswa_account_prodi' => [
                    'target' => 'mahasiswaAccount.prodi.prodi',
                    'mode' => 'text',
                ],
            ],
        );

        self::assertSame([300], $query->orderBy('id')->pluck('id')->all());
    }

    public function test_apply_handles_nested_relation_exact_filter_from_catalog(): void
    {
        $applier = new EloquentCriteriaSearchApplier;
        $query = BeasiswaPenerima::query();

        $applier->apply(
            $query,
            search: null,
            filters: [
                'mahasiswa_account_fakultas' => ['search' => 1],
            ],
            filterableColumns: ['id_beasiswa', 'id_mahasiswa_account', 'id_tahun_akademik', 'jml_beasiswa'],
            textSearchColumns: [],
            searchableMap: [
                'mahasiswa_account_fakultas' => [
                    'target' => 'mahasiswaAccount.prodi.id_fakultas_jurusan',
                    'mode' => 'exact',
                ],
            ],
        );

        self::assertSame([100], $query->orderBy('id')->pluck('id')->all());
    }

    public function test_apply_handles_has_many_relation_text_filter_from_catalog(): void
    {
        $applier = new EloquentCriteriaSearchApplier;
        $query = MahasiswaAccount::query();

        $applier->apply(
            $query,
            search: null,
            filters: [
                'beasiswa' => ['search' => 'Prestasi'],
            ],
            filterableColumns: ['nim', 'nama'],
            textSearchColumns: [],
            searchableMap: [
                'beasiswa' => [
                    'target' => 'beasiswaPenerima.beasiswa.beasiswa',
                    'mode' => 'text',
                ],
            ],
        );

        self::assertSame([10], $query->orderBy('id')->pluck('id')->all());
    }

    public function test_apply_ignores_unsupported_nested_relation_paths_safely(): void
    {
        $applier = new EloquentCriteriaSearchApplier;
        $query = BeasiswaPenerima::query();

        $applier->apply(
            $query,
            search: 'Tek',
            filters: [
                'invalid_path' => ['search' => 'Tek'],
            ],
            filterableColumns: ['id_beasiswa', 'id_mahasiswa_account', 'id_tahun_akademik', 'jml_beasiswa'],
            textSearchColumns: [],
            searchableMap: [
                'invalid_path' => [
                    'target' => 'mahasiswaAccount.missingRelation.id',
                    'mode' => 'text',
                ],
            ],
        );

        self::assertSame([100, 200, 300], $query->orderBy('id')->pluck('id')->all());
    }
}
