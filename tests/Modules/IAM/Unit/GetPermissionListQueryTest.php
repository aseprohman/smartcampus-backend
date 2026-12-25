<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\DTO\IndexPermissionData;
use App\Modules\IAM\Application\Queries\GetPermissionListQuery;
use App\Modules\IAM\Domain\Contracts\PermissionRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;

final class GetPermissionListQueryTest extends IamUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->bootBaseContainer([
            'core' => [
                'api' => [
                    'max_per_page' => 100,
                ],
            ],
        ]);
    }

    public function test_execute_accepts_index_permission_dto_and_passes_normalized_criteria_to_repository(): void
    {
        $paginator = new LengthAwarePaginator([], 0, 25, 2);
        $repository = Mockery::mock(PermissionRepositoryInterface::class);
        $repository->shouldReceive('paginate')
            ->once()
            ->with([
                'search' => 'permission',
                'filters' => [
                    'module' => 'iam',
                    'status' => 'active',
                    'is_system' => true,
                ],
                'sort' => [
                    'name' => 'asc',
                ],
            ], 25, 2)
            ->andReturn($paginator);

        $query = new GetPermissionListQuery($repository);

        $result = $query->execute(new IndexPermissionData(
            search: 'permission',
            filters: [
                'module' => 'iam',
                'status' => 'active',
                'is_system' => true,
            ],
            sortBy: 'name',
            sortDirection: 'asc',
            page: 2,
            perPage: 25,
        ));

        self::assertSame($paginator, $result);
    }

    public function test_execute_accepts_nested_permission_sort_alias(): void
    {
        $paginator = new LengthAwarePaginator([], 0, 15, 1);
        $repository = Mockery::mock(PermissionRepositoryInterface::class);
        $repository->shouldReceive('paginate')
            ->once()
            ->with([
                'search' => null,
                'filters' => [],
                'sort' => [
                    'system_module.module' => 'desc',
                ],
            ], 15, 1)
            ->andReturn($paginator);

        $query = new GetPermissionListQuery($repository);

        $result = $query->execute(new IndexPermissionData(
            sortBy: 'system_module.module',
            sortDirection: 'desc',
        ));

        self::assertSame($paginator, $result);
    }
}
