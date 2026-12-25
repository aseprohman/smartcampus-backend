<?php

namespace Tests\Unit;

use App\Core\Application\Pagination\PaginationData;
use Illuminate\Http\Request;
use Tests\TestCase;

final class PaginationDataTest extends TestCase
{
    public function test_it_keeps_per_page_when_below_maximum(): void
    {
        config()->set('core.api.max_per_page', 10000000);

        $data = PaginationData::fromRequest(Request::create('/test', 'GET', [
            'page' => 2,
            'per_page' => 250,
            'sort_by' => 'name',
            'sort_direction' => 'asc',
        ]));

        self::assertSame(2, $data->page);
        self::assertSame(250, $data->perPage);
        self::assertSame('name', $data->sortBy);
        self::assertSame('asc', $data->sortDirection);
    }

    public function test_it_clamps_per_page_above_maximum_to_ten_million(): void
    {
        config()->set('core.api.max_per_page', 10000000);

        $data = PaginationData::fromRequest(Request::create('/test', 'GET', [
            'per_page' => 10000001,
        ]));

        self::assertSame(10000000, $data->perPage);
    }
}
