<?php

namespace Tests\Feature\Modules\LMS;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class LMSAssessmentSubmissionSeederContractTest extends TestCase
{
    #[Test]
    public function assessment_submission_seeder_covers_realistic_grading_data_contract(): void
    {
        $source = file_get_contents(base_path(
            'app/Modules/LMS/Infrastructure/Database/Seeders/LMSAssessmentSubmissionSeeder.php',
        ));

        self::assertIsString($source);
        self::assertStringContainsString('final class LMSAssessmentSubmissionSeeder extends Seeder', $source);
        self::assertStringContainsString('insertOrIgnore', $source);
        self::assertStringContainsString('updateOrInsert', $source);
        self::assertStringContainsString('60 +', $source);
        self::assertStringContainsString('% 21', $source);
        self::assertStringContainsString("'lms_submission'", $source);
        self::assertStringContainsString("'lms_submission_attempt_event'", $source);
        self::assertStringContainsString("'lms_submission_similarity_result'", $source);
        self::assertStringContainsString("'lms_submission_rubric_score'", $source);
        self::assertStringContainsString("'lms_quiz_attempt'", $source);
        self::assertStringContainsString("'lms_quiz_answer'", $source);
        self::assertStringContainsString("'lms_grade'", $source);
        self::assertStringContainsString('LMS_ASSESSMENT_SEED_OFFERING_LIMIT', $source);
        self::assertStringContainsString('LMS_ASSESSMENT_SEED_OFFERING_IDS', $source);
    }

    #[Test]
    public function cleanup_seeder_only_targets_rows_owned_by_assessment_seeder(): void
    {
        $source = file_get_contents(base_path(
            'app/Modules/LMS/Infrastructure/Database/Seeders/LMSAssessmentSubmissionCleanupSeeder.php',
        ));

        self::assertIsString($source);
        self::assertStringContainsString('final class LMSAssessmentSubmissionCleanupSeeder extends Seeder', $source);
        self::assertStringContainsString("private const MARKER = '[SEED-LMS-ASSESSMENT]'", $source);
        self::assertStringContainsString("metadata->>'source'", $source);
        self::assertStringContainsString("'submission_text', 'like', self::MARKER.'%'", $source);
        self::assertStringContainsString("'feedback', 'like', self::MARKER.'%'", $source);
        self::assertStringContainsString("'description', 'like', self::MARKER.'%'", $source);
    }
}
