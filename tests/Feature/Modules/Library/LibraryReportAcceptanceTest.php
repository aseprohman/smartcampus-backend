<?php

namespace Tests\Feature\Modules\Library;

use App\Modules\Library\Infrastructure\Database\Seeders\LibraryDatabaseSeeder;
use Illuminate\Support\Facades\Route;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LibraryReportAcceptanceTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LibraryDatabaseSeeder::class);
        $this->disablePermissionMiddleware();
        $this->actingAs($this->createUser(), 'api');
    }

    public function test_report_summary_exposes_all_initial_categories_and_honest_capabilities(): void
    {
        $route = Route::getRoutes()->getByName('library.reports.summary');
        self::assertNotNull($route);
        self::assertContains('permission:library.reports.view', $route->gatherMiddleware());

        $response = $this->getJson('/api/library/reports/summary?from='.today()->subDays(7)->toDateString().'&to='.today()->toDateString())
            ->assertOk()
            ->assertJsonCount(10, 'data.categories')
            ->assertJsonPath('data.exports.available', false)
            ->assertJsonPath('data.staff_activity.available', false);
        self::assertSame(
            ['collection', 'circulation', 'membership', 'reservation', 'fine', 'acquisition', 'serial', 'stock_take', 'visitor', 'repository'],
            array_column($response->json('data.categories'), 'code'),
        );
    }

    public function test_report_range_is_bounded(): void
    {
        $this->getJson('/api/library/reports/summary?from=2020-01-01&to='.today()->toDateString())
            ->assertUnprocessable()->assertJsonValidationErrors('to');
    }
}
