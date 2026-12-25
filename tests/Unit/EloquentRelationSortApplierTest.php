<?php

namespace Tests\Unit;

use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Keuangan\Domain\Support\Seting\MahasiswaAccountSortCatalog;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MahasiswaAccount;
use Tests\Support\KeuanganMahasiswaAccountSortDatabase;
use Tests\TestCase;

final class EloquentRelationSortApplierTest extends TestCase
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

    public function test_normalize_sort_supports_string_and_dash_syntax(): void
    {
        $applier = new EloquentRelationSortApplier;

        self::assertSame(
            ['prodi.prodi' => 'desc', 'nama' => 'asc'],
            $applier->normalizeSort(['-prodi.prodi', 'nama'])
        );
        self::assertSame(['nama' => 'asc'], $applier->normalizeSort('nama'));
    }

    public function test_resolve_sort_column_handles_valid_and_invalid_relation_paths(): void
    {
        $applier = new EloquentRelationSortApplier;
        $query = MahasiswaAccount::query();

        self::assertSame('sort__prodi.prodi', $applier->resolveSortColumn($query, 'prodi.prodi'));
        self::assertNull($applier->resolveSortColumn(MahasiswaAccount::query(), 'prodi.mahasiswaAccount.nama'));
    }

    public function test_apply_sorts_nested_relation_without_duplicate_join_conflicts(): void
    {
        $applier = new EloquentRelationSortApplier;
        $query = MahasiswaAccount::query();

        $applier->apply(
            $query,
            sort: [
                'nama_fakultas' => 'desc',
                'prodi.prodi' => 'asc',
            ],
            sortableMap: MahasiswaAccountSortCatalog::sortableMap(),
            defaultSort: ['id' => 'desc'],
        );

        self::assertSame([20, 30, 10], $query->pluck('mahasiswa_account.id')->all());
        self::assertCount(2, $query->getQuery()->joins ?? []);
    }
}
