<?php

namespace Tests\Feature\Modules\LMS;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\LMS\Application\Actions\Learning\CreateLmsDiscussionAction;
use App\Modules\LMS\Application\Actions\Learning\DeleteLmsDiscussionAction;
use App\Modules\LMS\Application\Actions\Learning\UpdateLmsDiscussionAction;
use App\Modules\LMS\Application\DTO\Learning\UpdateDiscussionData;
use App\Modules\LMS\Application\Queries\Outcome\GetLmsOutcomeWorkspaceQuery;
use App\Modules\LMS\Presentation\Http\Controllers\Learning\DiscussionController;
use App\Modules\LMS\Presentation\Http\Requests\Learning\StoreDiscussionRequest;
use App\Modules\LMS\Presentation\Http\Requests\Learning\UpdateDiscussionRequest;
use App\Modules\LMS\Presentation\Http\Requests\Outcome\StoreLearningOutcomeRequest;
use App\Modules\LMS\Presentation\Http\Requests\Outcome\UpdateLearningOutcomeRequest;
use App\Modules\LMS\Presentation\Http\Resources\Outcome\OutcomeActivityMatrixResource;
use App\Modules\LMS\Presentation\Http\Resources\Outcome\OutcomeFrameworkTreeResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

final class LmsOutcomeDiscussionHardeningBatch07Test extends TestCase
{
    use DatabaseTransactions;

    public function test_outcome_routes_use_existing_permission_and_resource_contracts(): void
    {
        foreach ([
            ['api/lms/outcome/framework/{outcomeFrameworkId}/tree', 'OutcomeFrameworkTreeResource'],
            ['api/lms/outcome/course-offering/{offeringId}/activity-matrix', 'OutcomeActivityMatrixResource'],
        ] as [$uri, $resource]) {
            $route = collect(Route::getRoutes()->getRoutes())->first(static fn ($route): bool => $route->uri() === $uri);
            self::assertNotNull($route);
            self::assertContains('auth:api', $route->gatherMiddleware());
            self::assertContains('permission:lms.monitoring.outcome_results', $route->gatherMiddleware());
            self::assertSame($resource, class_basename((string) $route->defaults['openapi_resource']));
        }
        $document = json_decode((string) file_get_contents(storage_path('api-docs/LMS.openapi.json')), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('lms.monitoring.outcome_results', $document['paths']['/api/lms/outcome/framework/{outcomeFrameworkId}/tree']['get']['x-permission']);
        self::assertSame('lms.monitoring.outcome_results', $document['paths']['/api/lms/outcome/course-offering/{offeringId}/activity-matrix']['get']['x-permission']);
        self::assertArrayHasKey('OutcomeFrameworkTreeResource', $document['components']['schemas']);
        self::assertArrayHasKey('OutcomeActivityMatrixResource', $document['components']['schemas']);
    }

    public function test_tree_and_activity_matrix_are_bounded_existing_table_queries(): void
    {
        $frameworkId = DB::table('lms_outcome_framework')->insertGetId(['code' => 'B07-'.uniqid(), 'name' => 'Batch 07', 'framework_type' => 'obe', 'status' => 'published']);
        $rootId = DB::table('lms_learning_outcome')->insertGetId(['id_lms_outcome_framework' => $frameworkId, 'code' => 'CPL-1', 'name' => 'CPL', 'outcome_level' => 'program', 'source_type' => 'obe_cpl', 'source_id' => 900001, 'sequence' => 1]);
        DB::table('lms_learning_outcome')->insert(['id_lms_outcome_framework' => $frameworkId, 'parent_id' => $rootId, 'code' => 'CPMK-1', 'name' => 'CPMK', 'outcome_level' => 'course', 'source_type' => 'obe_cpmk', 'source_id' => 900002, 'sequence' => 1]);
        $courseId = DB::table('lms_course')->insertGetId(['code' => 'B07-'.uniqid(), 'name' => 'Batch 07', 'status' => 'published']);
        $offeringId = DB::table('lms_course_offering')->insertGetId(['id_lms_course' => $courseId, 'code' => 'B07-O-'.uniqid(), 'name' => 'Batch 07', 'status' => 'ongoing', 'delivery_mode' => 'offline']);
        $sectionId = DB::table('lms_section')->insertGetId(['id_lms_course_offering' => $offeringId, 'title' => 'Section', 'sequence' => 1]);
        $activityId = DB::table('lms_activity')->insertGetId(['id_lms_section' => $sectionId, 'activity_type' => 'content', 'title' => 'Activity', 'sequence' => 1]);
        DB::table('lms_activity_outcome')->insert(['id_lms_activity' => $activityId, 'id_lms_learning_outcome' => $rootId, 'contribution_percent' => 100, 'measurement_type' => 'direct']);

        $query = $this->app->make(GetLmsOutcomeWorkspaceQuery::class);
        $tree = $query->frameworkTree($frameworkId);
        self::assertSame(2, $tree['outcome_count']);
        self::assertSame('CPMK-1', $tree['tree'][0]['children'][0]['code']);
        self::assertTrue($tree['tree'][0]['is_academic_projection']);
        self::assertArrayNotHasKey('created_at', $tree['framework']);
        self::assertArrayNotHasKey('updated_at', $tree['tree'][0]);
        $matrix = $query->activityMatrix($offeringId);
        self::assertSame(100.0, $matrix['coverage']['percentage']);
        self::assertSame('direct', $matrix['activities'][0]['mapped_outcomes'][0]['measurement_type']);

        foreach ([
            OutcomeFrameworkTreeResource::openApiSchema(),
            OutcomeActivityMatrixResource::openApiSchema(),
        ] as $schema) {
            self::assertSame('object', $schema['type']);
            self::assertFalse($schema['additionalProperties']);
            self::assertNotEmpty($schema['required']);
        }
        self::assertSame(
            '#/components/schemas/OutcomeFrameworkTreeResource/$defs/outcomeNode',
            OutcomeFrameworkTreeResource::openApiSchema()['properties']['tree']['items']['$ref'],
        );
    }

    public function test_academic_projection_and_discussion_boundary_are_hardened(): void
    {
        self::assertContains('prohibited', (new StoreLearningOutcomeRequest)->rules()['source_type']);
        self::assertContains('prohibited', (new UpdateLearningOutcomeRequest)->rules()['source_id']);
        self::assertContains('required', (new StoreDiscussionRequest)->rules()['conversation_id']);
        self::assertContains('prohibited', (new UpdateDiscussionRequest)->rules()['conversation_id']);
        $action = file_get_contents((new \ReflectionClass(CreateLmsDiscussionAction::class))->getFileName());
        self::assertStringContainsString('ChatAuthorizationService', $action);
        self::assertStringContainsString('->owner(', $action);
        self::assertStringContainsString('lms.discussion.created', $action);
        $update = file_get_contents((new \ReflectionClass(UpdateLmsDiscussionAction::class))->getFileName());
        $delete = file_get_contents((new \ReflectionClass(DeleteLmsDiscussionAction::class))->getFileName());
        $controller = file_get_contents((new \ReflectionClass(DiscussionController::class))->getFileName());
        self::assertStringContainsString('authorizeActivity', $update);
        self::assertStringContainsString('lms.discussion.updated', $update);
        self::assertStringContainsString('lms.discussion.deleted', $delete);
        self::assertStringNotContainsString('::query()', $controller);
        self::assertFileDoesNotExist(base_path('app/Modules/LMS/Infrastructure/Migrations/Learning/create_lms_messages.php'));
    }

    public function test_discussion_update_cannot_move_to_another_lecturers_offering(): void
    {
        $lecturer = IamUsers::query()
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->where('is_system', false)
            ->whereDoesntHave('roles', static fn ($roles) => $roles->whereIn('code', [
                'super_admin', 'academic_admin', 'operator', 'faculty_operator', 'study_program_operator',
            ]))
            ->first();
        if (! $lecturer instanceof IamUsers) {
            self::markTestSkipped('IAM actor non-privileged diperlukan untuk fixture discussion Batch 07.');
        }

        $courseId = DB::table('lms_course')->insertGetId([
            'code' => 'B07-D-'.Str::lower(Str::random(8)),
            'name' => 'Discussion scope',
            'status' => 'published',
        ]);
        $ownedOfferingId = DB::table('lms_course_offering')->insertGetId([
            'id_lms_course' => $courseId,
            'code' => 'B07-DO-'.Str::lower(Str::random(8)),
            'name' => 'Owned discussion offering',
            'status' => 'ongoing',
            'delivery_mode' => 'offline',
        ]);
        $foreignOfferingId = DB::table('lms_course_offering')->insertGetId([
            'id_lms_course' => $courseId,
            'code' => 'B07-DF-'.Str::lower(Str::random(8)),
            'name' => 'Foreign discussion offering',
            'status' => 'ongoing',
            'delivery_mode' => 'offline',
        ]);
        DB::table('lms_course_member')->insert([
            'id_lms_course_offering' => $ownedOfferingId,
            'id_iam_user' => $lecturer->id,
            'member_role' => 'instructor',
            'status' => 'active',
        ]);
        $ownedSectionId = DB::table('lms_section')->insertGetId([
            'id_lms_course_offering' => $ownedOfferingId,
            'title' => 'Owned',
            'sequence' => 1,
        ]);
        $foreignSectionId = DB::table('lms_section')->insertGetId([
            'id_lms_course_offering' => $foreignOfferingId,
            'title' => 'Foreign',
            'sequence' => 1,
        ]);
        $ownedActivityId = DB::table('lms_activity')->insertGetId([
            'id_lms_section' => $ownedSectionId,
            'activity_type' => 'discussion',
            'title' => 'Owned discussion',
            'sequence' => 1,
        ]);
        $foreignActivityId = DB::table('lms_activity')->insertGetId([
            'id_lms_section' => $foreignSectionId,
            'activity_type' => 'discussion',
            'title' => 'Foreign discussion',
            'sequence' => 1,
        ]);
        $discussionId = DB::table('lms_discussion')->insertGetId([
            'id_lms_activity' => $ownedActivityId,
            'conversation_id' => (string) Str::uuid(),
        ]);

        $this->expectException(AuthorizationException::class);
        $this->app->make(UpdateLmsDiscussionAction::class)->execute(
            (string) $discussionId,
            new UpdateDiscussionData(['id_lms_activity' => $foreignActivityId]),
            (string) $lecturer->getAuthIdentifier(),
        );
    }

    public function test_projection_uniqueness_migration_is_partial_and_rollback_safe(): void
    {
        $source = file_get_contents(base_path('app/Modules/LMS/Infrastructure/Migrations/2026_08_13_110000_enforce_learning_outcome_projection_uniqueness.php'));
        self::assertStringContainsString('deleted_at IS NULL', $source);
        self::assertStringContainsString('source_type IS NOT NULL', $source);
        self::assertStringContainsString('DROP INDEX IF EXISTS', $source);
    }
}
