<?php

namespace Tests\Feature\Modules\LMS;

use App\Modules\IAM\Infrastructure\Eloquent\IamUserProfiles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\LMS\Application\Services\Learning\LmsContentMutationService;
use App\Modules\LMS\Application\Services\Learning\LmsContentVisibilityService;
use App\Modules\LMS\Infrastructure\Eloquent\Learning\LmsContent;
use App\Modules\LMS\Presentation\Http\Requests\Learning\IndexContentRequest;
use App\Modules\LMS\Presentation\Http\Resources\Learning\LmsContentResource;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class LmsCourseContentContractTest extends TestCase
{
    public function test_material_facets_route_reuses_index_permission(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(static fn ($candidate): bool => $candidate->uri() === 'api/lms/learning/course-content/facets');

        self::assertNotNull($route);
        self::assertContains('permission:lms.learning.course_content.index', $route->gatherMiddleware());
    }

    public function test_index_request_accepts_material_library_filters(): void
    {
        $request = IndexContentRequest::create('/api/lms/learning/course-content', 'GET', [
            'search' => 'normalisasi',
            'content_type' => 'document',
            'status' => 'published',
            'visibility' => 'institution',
            'created_by' => 17,
            'sort_by' => 'title',
            'sort_order' => 'asc',
            'page' => 2,
            'per_page' => 24,
        ]);
        $request->setContainer($this->app);
        $request->setRedirector($this->app->make('redirect'));

        $request->validateResolved();
        $data = $request->toData();

        self::assertSame('normalisasi', $data->search);
        self::assertSame([
            'content_type' => 'document',
            'visibility' => 'institution',
            'status' => 'published',
            'created_by' => 17,
        ], $data->filters);
        self::assertSame(24, $data->perPage);
        self::assertSame('title', $data->sortBy);
        self::assertSame('asc', $data->sortDirection);
    }

    public function test_material_payload_is_validated_by_content_type(): void
    {
        $service = new LmsContentMutationService;

        foreach ([
            ['content_type' => 'text', 'body' => null, 'field' => 'body'],
            ['content_type' => 'link', 'external_url' => null, 'field' => 'external_url'],
            ['content_type' => 'document', 'file_id' => null, 'field' => 'file_id_file'],
        ] as $case) {
            try {
                $service->assertValid(new LmsContent($case));
                self::fail("Expected validation failure for [{$case['content_type']}].");
            } catch (ValidationException $exception) {
                self::assertArrayHasKey($case['field'], $exception->errors());
            }
        }

        $service->assertValid(new LmsContent([
            'content_type' => 'text',
            'body' => 'Materi normalisasi database.',
        ]));
        $service->assertValid(new LmsContent([
            'content_type' => 'link',
            'external_url' => 'https://www.postgresql.org/docs/',
        ]));
        $service->assertValid(new LmsContent([
            'content_type' => 'document',
            'file_id' => 91,
        ]));

        self::assertTrue(true);
    }

    public function test_resource_exposes_stable_owner_file_and_usage_shapes(): void
    {
        $profile = new IamUserProfiles;
        $profile->full_name = 'Asep Rohman';

        $owner = new IamUsers;
        $owner->id = 17;
        $owner->username = 'asep';
        $owner->setRelation('profile', $profile);

        $file = new File;
        $file->id = 91;
        $file->file_src = 'modul-normalisasi.pdf';
        $file->file_size = '4404019';
        $file->file_type = 'application/pdf';

        $content = new LmsContent([
            'title' => 'Modul Normalisasi',
            'content_type' => 'document',
            'visibility' => 'institution',
            'status' => 'published',
        ]);
        $content->id = 42;
        $content->activity_usage_count = 4;
        $content->course_usage_count = 3;
        $content->usage_locations = [[
            'course_offering_id' => 8,
            'course_code' => 'IF-2A',
            'course_name' => 'Basis Data',
            'section_id' => 12,
            'section_title' => 'Pertemuan 4',
            'section_sequence' => 4,
            'activity_id' => 20,
            'activity_title' => 'Baca Modul Normalisasi',
        ]];
        $content->setRelation('createdBy', $owner);
        $content->setRelation('fileId', $file);

        $payload = LmsContentResource::make($content)->resolve(Request::create('/'));

        self::assertSame([
            'id' => 17,
            'name' => 'Asep Rohman',
            'username' => 'asep',
        ], $payload['owner']);
        self::assertSame(4404019, $payload['file']['size_bytes']);
        self::assertSame([
            'activity_count' => 4,
            'course_count' => 3,
            'locations' => [[
                'course_offering_id' => 8,
                'course_code' => 'IF-2A',
                'course_name' => 'Basis Data',
                'section_id' => 12,
                'section_title' => 'Pertemuan 4',
                'section_sequence' => 4,
                'activity_id' => 20,
                'activity_title' => 'Baca Modul Normalisasi',
            ]],
        ], $payload['usage']);
    }

    public function test_non_privileged_visibility_scope_contains_owner_shared_and_course_membership_paths(): void
    {
        $query = LmsContent::query();

        (new LmsContentVisibilityService)->apply($query, 17, false);

        $sql = str_replace('"', '', strtolower($query->toSql()));
        self::assertStringContainsString('lms_content.created_by', $sql);
        self::assertStringContainsString('lms_content_activity', $sql);
        self::assertStringContainsString('lms_course_member', $sql);
        self::assertContains('published', $query->getBindings());
        self::assertContains('institution', $query->getBindings());
        self::assertContains('public', $query->getBindings());
        self::assertContains(17, $query->getBindings());
    }
}
