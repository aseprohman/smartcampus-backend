<?php

namespace Tests\Feature\Modules\EOffice;

use App\Core\Application\Exceptions\ConflictException;
use App\Modules\EOffice\Application\Services\Template\DocumentRendererRegistry;
use App\Modules\EOffice\Application\Services\Template\DocumentVariableResolverRegistry;
use App\Modules\EOffice\Infrastructure\Database\Seeders\EOfficeDatabaseSeeder;
use App\Modules\EOffice\Infrastructure\Eloquent\Template\EofficeTemplateVersions;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class EOfficeBatch02Test extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false]);
        $this->withoutMiddleware(EnsurePermission::class);
        $this->seed(EOfficeDatabaseSeeder::class);
        $this->actingAs($this->createUser(), 'api');
    }

    public function test_template_routes_and_safe_registries_are_complete(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(static fn ($route): bool => str_starts_with((string) $route->getName(), 'eoffice.template'));
        self::assertCount(13, $routes);
        foreach ($routes as $route) {
            self::assertContains('auth:api', $route->gatherMiddleware());
            self::assertContains('iam.active', $route->gatherMiddleware());
            self::assertNotEmpty(array_filter($route->gatherMiddleware(), static fn (string $middleware): bool => str_starts_with($middleware, 'permission:eoffice.template.')));
        }

        $registry = app(DocumentVariableResolverRegistry::class);
        self::assertSame([
            'document.number', 'document.date', 'document.subject', 'institution.profile',
            'recipient.identity', 'sender.identity', 'unit.identity', 'signer.identity',
            'student.identity', 'lecturer.identity',
        ], $registry->codes());
        self::assertSame('Safe Subject', $registry->resolve('document.subject', ['document' => ['subject' => 'Safe Subject']]));
        $this->expectException(InvalidArgumentException::class);
        $registry->resolve('danger.sql', ['document' => ['subject' => 'ignored']]);
    }

    public function test_template_registry_crud_duplicate_code_and_soft_delete(): void
    {
        $documentTypeId = $this->createDocumentType();
        $code = 'registry-'.Str::lower(Str::random(8));
        $created = $this->postJson('/api/eoffice/templates', [
            'code' => $code,
            'name' => 'Registry Template',
            'document_type_id' => $documentTypeId,
        ])->assertCreated();
        $templateId = (int) $created->json('data.id');

        $this->postJson('/api/eoffice/templates', [
            'code' => $code,
            'name' => 'Duplicate',
            'document_type_id' => $documentTypeId,
        ])->assertUnprocessable();
        $this->putJson("/api/eoffice/templates/{$templateId}", ['name' => 'Registry Updated'])
            ->assertOk()->assertJsonPath('data.name', 'Registry Updated');
        $this->getJson("/api/eoffice/templates/{$templateId}")->assertOk()->assertJsonPath('data.id', $templateId);
        $this->getJson('/api/eoffice/templates?search=Registry')->assertOk()->assertJsonFragment(['id' => $templateId]);
        $this->deleteJson("/api/eoffice/templates/{$templateId}")->assertOk();
        $this->assertSoftDeleted('eoffice_templates', ['id' => $templateId]);
    }

    public function test_template_crud_publish_immutability_clone_retire_preview_and_events(): void
    {
        [$templateId, $subjectVariableId] = $this->createTemplateFixture();

        $created = $this->postJson("/api/eoffice/templates/{$templateId}/versions", [
            'render_engine' => 'block_json',
            'content_schema' => ['blocks' => [['type' => 'paragraph', 'content' => 'Subject: {{document.subject}}']]],
            'page_settings' => ['size' => 'A4'],
            'variables' => [[
                'variable_id' => $subjectVariableId,
                'is_required' => true,
                'display_order' => 1,
            ]],
            'version' => 99,
        ])->assertUnprocessable();

        $created = $this->postJson("/api/eoffice/templates/{$templateId}/versions", [
            'render_engine' => 'block_json',
            'content_schema' => ['blocks' => [['type' => 'paragraph', 'content' => 'Subject: {{document.subject}}']]],
            'page_settings' => ['size' => 'A4'],
            'variables' => [[
                'variable_id' => $subjectVariableId,
                'is_required' => true,
                'display_order' => 1,
            ]],
        ])->assertCreated()->assertJsonPath('data.version', 1)->assertJsonPath('data.status', 'draft');
        $versionId = (int) $created->json('data.id');

        $this->postJson("/api/eoffice/template-versions/{$versionId}/preview")
            ->assertUnprocessable();
        self::assertSame('draft', DB::table('eoffice_template_versions')->where('id', $versionId)->value('status'));
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'document.render.failed']));

        $this->postJson("/api/eoffice/template-versions/{$versionId}/preview", [
            'context' => ['document' => ['subject' => 'Quarterly Report']],
        ])->assertOk()->assertJsonPath('data.content.blocks.0.content', 'Subject: Quarterly Report');

        $published = $this->postJson("/api/eoffice/template-versions/{$versionId}/publish")
            ->assertOk()->assertJsonPath('data.status', 'published');
        self::assertNull($published->json('data.definition_hash'));
        self::assertSame(64, strlen((string) DB::table('eoffice_template_versions')->where('id', $versionId)->value('definition_hash')));

        $this->putJson("/api/eoffice/template-versions/{$versionId}", [
            'content_schema' => ['blocks' => []],
        ])->assertConflict();
        $model = EofficeTemplateVersions::query()->findOrFail($versionId);
        $model->content_schema = ['blocks' => []];
        try {
            $model->saveOrFail();
            self::fail('Published model mutation must be blocked.');
        } catch (ConflictException) {
            self::assertTrue(true);
        }

        $second = $this->postJson("/api/eoffice/templates/{$templateId}/versions", [
            'render_engine' => 'block_json',
            'content_schema' => ['blocks' => [['type' => 'paragraph', 'content' => 'Second']]],
        ])->assertCreated();
        $secondId = (int) $second->json('data.id');
        $this->postJson("/api/eoffice/template-versions/{$secondId}/publish")->assertConflict();

        $clone = $this->postJson("/api/eoffice/template-versions/{$versionId}/clone")
            ->assertCreated()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.version', 3);
        self::assertCount(1, $clone->json('data.variables'));

        $this->postJson("/api/eoffice/template-versions/{$versionId}/retire")
            ->assertOk()->assertJsonPath('data.status', 'retired');
        $this->postJson("/api/eoffice/template-versions/{$secondId}/publish")
            ->assertOk()->assertJsonPath('data.status', 'published');
        self::assertSame(1, DB::table('eoffice_template_versions')->where('template_id', $templateId)->where('status', 'published')->count());

        $this->deleteJson("/api/eoffice/templates/{$templateId}")->assertConflict();
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'template.published']));
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'template.retired']));
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'document.render.completed']));
    }

    public function test_publish_rejects_unknown_resolver_and_invalid_schema_without_mutating_version(): void
    {
        [$templateId] = $this->createTemplateFixture();
        $unknownVariableId = (int) DB::table('eoffice_template_variables')->insertGetId([
            'code' => 'unsafe.'.Str::lower(Str::random(8)),
            'label' => 'Unsafe resolver',
            'data_type' => 'text',
            'source_type' => 'context',
            'resolver_code' => 'danger.sql',
            'formatting' => '{}',
            'config' => '{}',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $created = $this->postJson("/api/eoffice/templates/{$templateId}/versions", [
            'render_engine' => 'block_json',
            'content_schema' => ['wrong' => []],
            'variables' => [['variable_id' => $unknownVariableId]],
        ])->assertCreated();
        $versionId = (int) $created->json('data.id');

        $this->postJson("/api/eoffice/template-versions/{$versionId}/publish")->assertUnprocessable();
        self::assertSame('draft', DB::table('eoffice_template_versions')->where('id', $versionId)->value('status'));

        $this->putJson("/api/eoffice/template-versions/{$versionId}", [
            'content_schema' => ['blocks' => [['content' => '{{unknown.token}}']]],
        ])->assertOk();
        $this->postJson("/api/eoffice/template-versions/{$versionId}/publish")->assertUnprocessable();
        self::assertSame('draft', DB::table('eoffice_template_versions')->where('id', $versionId)->value('status'));
    }

    public function test_html_preview_strips_unsafe_markup_and_escapes_resolved_values(): void
    {
        [$templateId, $subjectVariableId] = $this->createTemplateFixture();
        self::assertTrue(app(DocumentRendererRegistry::class)->has('html'));
        self::assertFalse(app(DocumentRendererRegistry::class)->has('docx_template'));

        $created = $this->postJson("/api/eoffice/templates/{$templateId}/versions", [
            'render_engine' => 'html',
            'content_schema' => ['html' => '<script>alert(1)</script><p onclick="evil()">{{document.subject}}</p>'],
            'variables' => [['variable_id' => $subjectVariableId, 'is_required' => true]],
        ])->assertCreated();
        $versionId = (int) $created->json('data.id');

        $response = $this->postJson("/api/eoffice/template-versions/{$versionId}/preview", [
            'context' => ['document' => ['subject' => '<img src=x onerror=evil()>']],
        ])->assertOk();
        $html = (string) $response->json('data.content');
        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('onclick', $html);
        self::assertStringNotContainsString('<img', $html);
        self::assertStringContainsString('&lt;img', $html);
    }

    /** @return array{int, int} */
    private function createTemplateFixture(): array
    {
        $documentTypeId = $this->createDocumentType();
        $template = $this->postJson('/api/eoffice/templates', [
            'code' => 'tpl-'.Str::lower(Str::random(8)),
            'name' => 'Template Test',
            'document_type_id' => $documentTypeId,
        ])->assertCreated()->assertJsonPath('data.status', 'draft');

        return [
            (int) $template->json('data.id'),
            (int) DB::table('eoffice_template_variables')->where('code', 'document.subject')->value('id'),
        ];
    }

    private function createDocumentType(): int
    {
        return (int) DB::table('eoffice_document_types')->insertGetId([
            'code' => 'type-'.Str::lower(Str::random(8)),
            'name' => 'Template Test Type',
            'direction' => 'outgoing',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
