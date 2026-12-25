<?php

namespace Tests\Unit\Modules\LMS;

use App\Modules\LMS\Application\DTO\Learning\IndexCourseMemberData;
use App\Modules\LMS\Application\Queries\Learning\GetLmsCourseMemberListQuery;
use App\Modules\LMS\Domain\Contracts\Learning\LmsCourseMemberRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator as LengthAwarePaginatorContract;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

final class GetLmsCourseMemberListQueryTest extends TestCase
{
    public function test_list_excludes_owner_from_course_participants(): void
    {
        $repository = new class implements LmsCourseMemberRepositoryInterface
        {
            /** @var array<string, mixed> */
            public array $criteria = [];

            public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginatorContract
            {
                $this->criteria = $criteria;

                return new LengthAwarePaginator([], 0, $perPage, $page);
            }
        };

        $query = new GetLmsCourseMemberListQuery($repository);
        $query->execute(new IndexCourseMemberData(
            filters: ['id_lms_course_offering' => 161],
            page: 1,
            perPage: 50,
            sortBy: 'id',
            sortDirection: 'desc',
        ));

        self::assertSame(['owner'], $repository->criteria['exclude_member_roles']);
        self::assertSame(161, $repository->criteria['filters']['id_lms_course_offering']);
    }
}
