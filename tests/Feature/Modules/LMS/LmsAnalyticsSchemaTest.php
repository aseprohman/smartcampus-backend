<?php

namespace Tests\Feature\Modules\LMS;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LmsAnalyticsSchemaTest extends TestCase
{
    public function test_all_dashboard_views_exist_and_are_queryable_with_empty_data(): void
    {
        foreach ([
            'vw_lms_dashboard_kpi', 'vw_lms_enrollment_trend', 'vw_lms_activity_engagement',
            'vw_lms_submission_performance', 'vw_lms_quiz_performance', 'vw_lms_grade_distribution',
            'vw_lms_outcome_achievement', 'vw_lms_learner_risk', 'vw_lms_certificate_summary',
        ] as $view) {
            self::assertNotNull(DB::selectOne('SELECT to_regclass(?) AS relation', [$view])?->relation, $view);
            DB::select('SELECT * FROM '.$view.' LIMIT 1');
        }
    }
}
