<?php

namespace Tests\Feature\Keuangan;

use App\Modules\Keuangan\Application\DTO\Tagihan\IndexMahasiswaAccountData;
use App\Modules\Keuangan\Application\Queries\Tagihan\GetMahasiswaAccountListQuery;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MahasiswaAccount;
use App\Modules\Keuangan\Application\Repositories\Tagihan\EloquentMahasiswaAccountRepository;
use Tests\Support\KeuanganMahasiswaAccountSortDatabase;
use Tests\TestCase;

final class MahasiswaAccountSortableRelationFeatureTest extends TestCase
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

    public function test_repository_keeps_local_sort_working(): void
    {
        $repository = new EloquentMahasiswaAccountRepository;

        $paginator = $repository->paginate([
            'sort' => ['nama' => 'asc'],
        ], perPage: 10);

        self::assertSame([20, 30, 10], $this->idsFromPaginator($paginator));
    }

    public function test_repository_sorts_by_related_column(): void
    {
        $repository = new EloquentMahasiswaAccountRepository;

        $paginator = $repository->paginate([
            'sort' => ['prodi.prodi' => 'asc'],
        ], perPage: 10);

        self::assertSame([20, 30, 10], $this->idsFromPaginator($paginator));
    }

    public function test_repository_sorts_by_nested_related_column_without_duplicate_join_conflicts(): void
    {
        $repository = new EloquentMahasiswaAccountRepository;

        $paginator = $repository->paginate([
            'sort' => [
                'nama_fakultas' => 'desc',
                'nama_prodi' => 'asc',
            ],
        ], perPage: 10);

        self::assertSame([20, 30, 10], $this->idsFromPaginator($paginator));
    }

    public function test_query_accepts_dot_notation_sort_key(): void
    {
        $query = new GetMahasiswaAccountListQuery(new EloquentMahasiswaAccountRepository);

        $paginator = $query->execute(new IndexMahasiswaAccountData(
            sortBy: 'prodi.prodi',
            sortDirection: 'desc',
            perPage: 10,
        ));

        self::assertSame([10, 30, 20], $this->idsFromPaginator($paginator));
    }

    public function test_query_ignores_invalid_sort_and_falls_back_to_default_sort(): void
    {
        $query = new GetMahasiswaAccountListQuery(new EloquentMahasiswaAccountRepository);

        $paginator = $query->execute(new IndexMahasiswaAccountData(
            sortBy: 'sort_tidak_ada',
            sortDirection: 'asc',
            perPage: 10,
        ));

        self::assertSame([30, 20, 10], $this->idsFromPaginator($paginator));
    }

    /**
     * @return list<int>
     */
    private function idsFromPaginator($paginator): array
    {
        return array_map(
            static fn (MahasiswaAccount $model): int => (int) $model->getKey(),
            $paginator->items(),
        );
    }
}
