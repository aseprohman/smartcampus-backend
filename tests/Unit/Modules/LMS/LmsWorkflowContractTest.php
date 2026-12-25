<?php

namespace Tests\Unit\Modules\LMS;

use App\Modules\LMS\Application\Actions\Workflow\TransitionLmsWorkflowAction;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class LmsWorkflowContractTest extends TestCase
{
    public function test_workflow_map_contains_all_system_managed_status_resources(): void
    {
        $reflection = new ReflectionClass(TransitionLmsWorkflowAction::class);
        $config = $reflection->getConstant('CONFIG');

        self::assertSame(
            ['course-member', 'submission', 'quiz-attempt', 'grade', 'completion', 'certificate'],
            array_keys($config),
        );
        self::assertContains('resubmission_required', $config['submission']['transitions']['submitted']);
        self::assertContains('auto_graded', $config['quiz-attempt']['transitions']['submitted']);
        self::assertNotContains('published', $config['grade']['transitions']['ungraded']);
    }

    public function test_no_generated_create_table_migrations_are_retained(): void
    {
        $files = glob(dirname(__DIR__, 4).'/app/Modules/LMS/Infrastructure/Migrations/**/create_lms_*_table.php');
        self::assertSame([], $files ?: []);
    }
}
