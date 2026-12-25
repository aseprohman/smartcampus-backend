<?php

namespace Tests\Unit;

use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\KurikulumAnalyticsOverviewRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class KurikulumAnalyticsOverviewRequestTest extends TestCase
{
    public function test_filter_contract_rejects_course_limit_above_maximum(): void
    {
        $request = new KurikulumAnalyticsOverviewRequest;
        $validator = Validator::make([
            'course_limit' => 101,
        ], $request->rules());

        self::assertTrue($validator->fails());
        self::assertSame(['course_limit'], array_keys($validator->errors()->toArray()));
    }
}
