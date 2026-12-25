<?php

namespace Tests\Modules\Feeder\Unit;

use App\Modules\Feeder\Presentation\Http\Requests\CreateFeederSyncRunRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class CreateFeederSyncRunRequestTest extends TestCase
{
    public function test_reference_run_does_not_require_year_range(): void
    {
        $request = CreateFeederSyncRunRequest::create('/api/feeder/sync-runs', 'POST', [
            'type' => 'ref',
            'source' => 'snapshot',
        ]);

        self::assertTrue(Validator::make($request->all(), $request->rules())->passes());
    }

    public function test_transaction_run_requires_ordered_year_range(): void
    {
        $request = CreateFeederSyncRunRequest::create('/api/feeder/sync-runs', 'POST', [
            'type' => 'trx',
            'source' => 'fresh',
            'tahun_start' => 2025,
            'tahun_end' => 2024,
        ]);
        $validator = Validator::make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('tahun_end', $validator->errors()->toArray());
    }

    public function test_service_names_must_use_exact_get_service_format(): void
    {
        $request = CreateFeederSyncRunRequest::create('/api/feeder/sync-runs', 'POST', [
            'type' => 'ref',
            'source' => 'snapshot',
            'service_names' => ['drop table feeder'],
        ]);

        self::assertTrue(Validator::make($request->all(), $request->rules())->fails());
    }
}
