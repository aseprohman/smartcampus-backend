<?php

namespace Tests\Feature\Modules\EOffice;

use App\Modules\EOffice\Application\Services\Settings\ArchiveClassificationHierarchyService;
use App\Modules\EOffice\Infrastructure\Eloquent\Document\EofficeDocuments;
use App\Modules\EOffice\Infrastructure\Eloquent\Inbound\EofficeMailboxes;
use App\Modules\EOffice\Infrastructure\Eloquent\Master\Partner\EofficePartners;
use App\Modules\EOffice\Infrastructure\Eloquent\Settings\EofficeDocumentTypes;
use App\Modules\EOffice\Infrastructure\Eloquent\Template\EofficeTemplates;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class EOfficeBatch01Test extends IamFeatureTestCase
{
    public function test_all_eoffice_tables_have_loadable_models_and_required_aggregate_relations(): void
    {
        $files = collect(File::allFiles(app_path('Modules/EOffice/Infrastructure/Eloquent')))
            ->reject(static fn ($file): bool => str_contains($file->getPathname(), '/Workflow/'));
        self::assertCount(31, $files);

        foreach ($files as $file) {
            $relative = str_replace([app_path().'/', '/', '.php'], ['', '\\', ''], $file->getPathname());
            $class = 'App\\'.$relative;
            self::assertTrue(class_exists($class), $class);
            $model = new $class;
            self::assertTrue(DB::getSchemaBuilder()->hasTable($model->getTable()), $model->getTable());
            if (! $model->getIncrementing()) {
                self::assertSame('string', $model->getKeyType(), $class);
            }
        }

        $relations = [
            EofficeDocumentTypes::class => [
                'defaultTemplate', 'defaultNumberingScheme', 'defaultWorkflowTemplate',
                'defaultArchiveClassification', 'defaultRetentionPolicy', 'defaultEmailTemplate',
            ],
            EofficePartners::class => ['contacts'],
            EofficeTemplates::class => ['versions'],
            EofficeDocuments::class => [
                'documentType', 'templateVersion', 'numberingScheme', 'recipients', 'versions', 'files',
                'dispositions', 'archive', 'signatureRequests', 'workflowInstance', 'replyToDocument', 'replies',
            ],
            EofficeMailboxes::class => [
                'syncStates', 'inboundRules', 'inboundMessages',
            ],
        ];
        foreach ($relations as $class => $methods) {
            $model = new $class;
            foreach ($methods as $method) {
                self::assertInstanceOf(Relation::class, $model->{$method}());
            }
        }

        $document = new EofficeDocuments;
        self::assertSame('array', $document->getCasts()['data']);
        self::assertSame('date', $document->getCasts()['document_date']);
        self::assertSame('datetime', $document->getCasts()['received_at']);
        $mailbox = new EofficeMailboxes;
        self::assertSame('boolean', $mailbox->getCasts()['is_active']);
        self::assertSame('array', $mailbox->getCasts()['config']);
    }

    public function test_batch_one_routes_use_auth_active_account_and_semantic_permissions(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(static fn ($route): bool => str_starts_with($route->uri(), 'api/eoffice/'));

        self::assertGreaterThanOrEqual(26, $routes->count());
        foreach ($routes as $route) {
            self::assertContains('auth:api', $route->gatherMiddleware(), $route->uri());
            self::assertContains('iam.active', $route->gatherMiddleware(), $route->uri());
            self::assertCount(1, array_filter(
                $route->gatherMiddleware(),
                static fn (string $middleware): bool => str_starts_with($middleware, 'permission:eoffice.'),
            ), $route->uri());
        }

        $this->getJson('/api/eoffice/partners')->assertUnauthorized();
        $this->actingAs($this->createUser(), 'api')->getJson('/api/eoffice/partners')->assertForbidden();
    }

    public function test_partner_and_nested_contact_crud_validation_and_soft_delete(): void
    {
        config(['audit.defer_until_commit' => false]);
        $this->withoutMiddleware(EnsurePermission::class);
        $actor = $this->createUser();
        $code = 'partner-'.Str::lower(Str::random(8));

        $this->actingAs($actor, 'api')->postJson('/api/eoffice/partners', [
            'code' => $code,
            'name' => 'Partner Test',
            'partner_type' => 'invalid-type',
        ])->assertUnprocessable();

        $created = $this->postJson('/api/eoffice/partners', [
            'code' => strtoupper($code),
            'name' => 'Partner Test',
            'partner_type' => 'university',
            'created_by' => 999999,
        ])->assertUnprocessable();

        $created = $this->postJson('/api/eoffice/partners', [
            'code' => strtoupper($code),
            'name' => 'Partner Test',
            'partner_type' => 'university',
        ])->assertCreated()->assertJsonPath('data.code', $code);
        $partnerId = (int) $created->json('data.id');
        $audit = $this->latestMongoDocumentByKey('audit_events', ['action' => 'eoffice.partners.created']);
        self::assertSame((string) $actor->id, data_get($audit, 'actor.id'));
        self::assertSame('eoffice', data_get($audit, 'metadata.module'));

        $this->postJson('/api/eoffice/partners', [
            'code' => $code,
            'name' => 'Duplicate',
            'partner_type' => 'company',
        ])->assertUnprocessable();

        $contact = $this->postJson("/api/eoffice/partners/{$partnerId}/contacts", [
            'name' => 'Contact One',
            'email' => 'CONTACT@EXAMPLE.TEST',
            'is_primary' => true,
        ])->assertCreated()->assertJsonPath('data.partner_id', $partnerId);
        $contactId = (int) $contact->json('data.id');

        $otherPartnerId = (int) DB::table('eoffice_partners')->insertGetId([
            'code' => 'other-'.Str::lower(Str::random(8)),
            'name' => 'Other',
            'partner_type' => 'other',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->getJson("/api/eoffice/partners/{$otherPartnerId}/contacts/{$contactId}")->assertNotFound();

        $this->getJson("/api/eoffice/partners/{$partnerId}")
            ->assertOk()->assertJsonPath('data.contacts.0.id', $contactId);
        $this->putJson("/api/eoffice/partners/{$partnerId}", ['name' => 'Partner Updated'])
            ->assertOk()->assertJsonPath('data.name', 'Partner Updated');
        $this->deleteJson("/api/eoffice/partners/{$partnerId}")->assertOk();
        $this->assertSoftDeleted('eoffice_partners', ['id' => $partnerId]);
        $this->getJson("/api/eoffice/partners/{$partnerId}")->assertNotFound();
    }

    public function test_settings_validation_crud_tree_and_cycle_guard(): void
    {
        $this->withoutMiddleware(EnsurePermission::class);
        $this->actingAs($this->createUser(), 'api');

        $rootId = (int) DB::table('eoffice_archive_classifications')->insertGetId([
            'code' => 'ROOT-'.Str::upper(Str::random(6)),
            'name' => 'Root',
            'sort_order' => 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $childId = (int) DB::table('eoffice_archive_classifications')->insertGetId([
            'code' => 'CHILD-'.Str::upper(Str::random(6)),
            'name' => 'Child',
            'parent_id' => $rootId,
            'sort_order' => 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getJson('/api/eoffice/settings/archive-classifications/tree')
            ->assertOk()->assertJsonFragment(['id' => $rootId])->assertJsonFragment(['id' => $childId]);

        try {
            app(ArchiveClassificationHierarchyService::class)->assertValidParent($rootId, $childId);
            self::fail('Cycle validation should fail.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('parent_id', $exception->errors());
        }

        $documentTypeCode = 'type-'.Str::lower(Str::random(8));
        $this->postJson('/api/eoffice/settings/document-types', [
            'code' => $documentTypeCode,
            'name' => 'Bad Direction',
            'direction' => 'sideways',
        ])->assertUnprocessable();
        $documentType = $this->postJson('/api/eoffice/settings/document-types', [
            'code' => $documentTypeCode,
            'name' => 'Incoming Letter',
            'direction' => 'incoming',
        ])->assertCreated();
        $documentTypeId = (int) $documentType->json('data.id');

        $retentionCode = 'ret-'.Str::lower(Str::random(8));
        $this->postJson('/api/eoffice/settings/retention-policies', [
            'code' => $retentionCode,
            'name' => 'Invalid Retention',
            'archive_classification_id' => $rootId,
            'active_years' => -1,
            'final_action' => 'erase',
        ])->assertUnprocessable();
        $retention = $this->postJson('/api/eoffice/settings/retention-policies', [
            'code' => $retentionCode,
            'name' => 'Standard Retention',
            'archive_classification_id' => $rootId,
            'document_type_id' => $documentTypeId,
            'active_years' => 2,
            'inactive_years' => 3,
            'final_action' => 'review',
            'effective_from' => '2026-01-01',
            'effective_until' => '2026-12-31',
        ])->assertCreated();

        $instruction = $this->postJson('/api/eoffice/settings/disposition-instructions', [
            'code' => 'review-'.Str::lower(Str::random(8)),
            'label' => 'Review',
        ])->assertCreated();

        $this->deleteJson('/api/eoffice/settings/disposition-instructions/'.$instruction->json('data.id'))->assertOk();
        $this->deleteJson('/api/eoffice/settings/retention-policies/'.$retention->json('data.id'))->assertOk();
        $this->deleteJson("/api/eoffice/settings/document-types/{$documentTypeId}")->assertOk();
    }
}
