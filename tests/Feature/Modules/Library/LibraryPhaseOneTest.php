<?php

namespace Tests\Feature\Modules\Library;

use App\Core\Application\Exceptions\ConflictException;
use App\Modules\Library\Application\Actions\Catalog\CreateDigilibBibliographiesAction;
use App\Modules\Library\Application\Actions\Catalog\DeleteDigilibBibliographiesAction;
use App\Modules\Library\Application\Actions\Catalog\PublishBibliographyAction;
use App\Modules\Library\Application\Actions\Catalog\UnpublishBibliographyAction;
use App\Modules\Library\Application\Actions\Catalog\UpdateDigilibBibliographiesAction;
use App\Modules\Library\Application\Actions\Collection\ChangeLibraryItemStatusAction;
use App\Modules\Library\Application\Actions\Collection\CreateDigilibItemsAction;
use App\Modules\Library\Application\Actions\Collection\MoveLibraryItemAction;
use App\Modules\Library\Application\DTO\Catalog\CreateDigilibBibliographyData;
use App\Modules\Library\Application\DTO\Catalog\IndexDigilibBibliographyData;
use App\Modules\Library\Application\DTO\Catalog\UpdateDigilibBibliographyData;
use App\Modules\Library\Application\DTO\Collection\CreateDigilibItemData;
use App\Modules\Library\Application\Queries\Authority\GetAuthorityLookupQuery;
use App\Modules\Library\Application\Queries\Catalog\GetDigilibBibliographiesListQuery;
use App\Modules\Library\Infrastructure\Database\Seeders\LibraryDatabaseSeeder;
use App\Modules\Library\Infrastructure\Eloquent\Authority\Author;
use App\Modules\Library\Infrastructure\Eloquent\Authority\Frequency;
use App\Modules\Library\Infrastructure\Eloquent\Authority\Location;
use App\Modules\Library\Infrastructure\Eloquent\Authority\RelationType;
use App\Modules\Library\Infrastructure\Eloquent\Authority\Subject;
use App\Modules\Library\Infrastructure\Eloquent\Catalog\DigilibBibliographies;
use App\Modules\Library\Presentation\Http\Controllers\Catalog\CatalogController;
use App\Modules\Library\Presentation\Http\Controllers\Collection\ItemsController;
use App\Modules\Library\Presentation\Http\Requests\Catalog\StoreDigilibBibliographyRequest;
use App\Modules\Library\Presentation\Http\Requests\Collection\StoreDigilibItemRequest;
use App\Modules\Library\Presentation\Http\Resources\Catalog\DigilibBibliographiesResource;
use App\Modules\Library\Presentation\Http\Resources\Collection\DigilibItemsResource;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use ReflectionClass;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LibraryPhaseOneTest extends IamFeatureTestCase
{
    public function test_library_routes_are_authenticated_and_permission_protected(): void
    {
        $this->seed(LibraryDatabaseSeeder::class);

        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with($route->uri(), 'api/library/'));
        // Phase-one routes remain present while later Library phases append
        // protected management endpoints to the same module.
        self::assertGreaterThanOrEqual(61, $routes->count());
        $selfServiceRoutes = [
            'library.me.summary',
            'library.me.loans',
            'library.me.loan-history',
            'library.me.reservations',
            'library.me.fines',
            'library.me.bookmarks',
            'library.me.bookmarks.store',
            'library.me.bookmarks.destroy',
            'library.reservations.store',
            'library.reservations.cancel',
        ];
        $permissions = [];
        foreach ($routes as $route) {
            self::assertContains('auth:api', $route->gatherMiddleware(), $route->uri());
            $permissionMiddleware = array_values(array_filter($route->gatherMiddleware(), fn ($middleware) => str_starts_with($middleware, 'permission:')));
            if (in_array($route->getName(), $selfServiceRoutes, true)) {
                self::assertCount(0, $permissionMiddleware, $route->uri());

                continue;
            }
            self::assertCount(1, $permissionMiddleware, $route->uri());
            $permissions[] = substr($permissionMiddleware[0], strlen('permission:'));
        }
        sort($permissions);
        $phaseOnePermissions = [
            'library.authority.manage', 'library.authority.manage', 'library.authority.view',
            'library.catalog.create', 'library.catalog.delete', 'library.catalog.publish', 'library.catalog.publish',
            'library.catalog.update', 'library.catalog.view', 'library.catalog.view',
            'library.dashboard.view', 'library.items.create', 'library.items.delete', 'library.items.move',
            'library.items.status', 'library.items.update', 'library.items.view', 'library.items.view', 'library.items.view',
        ];
        foreach ($phaseOnePermissions as $permission) {
            self::assertContains($permission, $permissions);
        }

        $seededRouteIds = DB::table('iam_routes')->where('uri_pattern', 'like', 'api/library%')->pluck('id');
        self::assertGreaterThanOrEqual(19, $seededRouteIds->count());
        self::assertSame($seededRouteIds->count(), DB::table('iam_routes_permissions')->whereIn('id_iam_routes', $seededRouteIds)->distinct()->count('id_iam_routes'));
        $this->getJson('/api/library/catalog')->assertUnauthorized();
    }

    public function test_authenticated_actor_without_library_permission_is_forbidden(): void
    {
        $actor = $this->createUser();
        $this->actingAs($actor, 'api');
        $this->getJson('/api/library/catalog')->assertForbidden();
        $this->postJson('/api/library/catalog', ['title' => 'Forbidden'])->assertForbidden();
        $this->postJson('/api/library/items', [])->assertForbidden();
        $this->postJson('/api/library/authority/authors', ['name' => 'Forbidden'])->assertForbidden();
        $this->putJson('/api/library/authority/authors/1', ['name' => 'Forbidden'])->assertForbidden();
    }

    public function test_management_dashboard_exposes_operational_summary_and_attention_panels(): void
    {
        $this->seed(LibraryDatabaseSeeder::class);
        $this->disablePermissionMiddleware();
        $actor = $this->createUser();

        $this->actingAs($actor, 'api')->getJson('/api/library/dashboard')
            ->assertOk()
            ->assertJsonStructure(['data' => [
                'bibliographies', 'items', 'available_items', 'borrowed_items',
                'overdue_loans', 'active_members', 'waiting_reservations',
                'ready_reservations', 'outstanding_fines', 'today_visitors',
                'digital_assets', 'loans_due_today', 'overdue_attention',
                'reservations_ready', 'recent_returns', 'recent_catalog_additions',
                'items_requiring_attention', 'recent_repository_uploads',
                'circulation_trend', 'visitor_trend', 'popular_collections',
            ]]);
    }

    public function test_authority_management_and_audit_endpoint_metadata_work(): void
    {
        config(['audit.defer_until_commit' => false]);
        $this->disablePermissionMiddleware();
        $actor = $this->createUser();
        $requestId = (string) Str::uuid();

        $created = $this->actingAs($actor, 'api')->withHeader('X-Request-Id', $requestId)
            ->postJson('/api/library/authority/material-types', [
                'code' => 'map-'.Str::lower(Str::random(8)),
                'name' => 'Peta',
                'description' => 'Bahan kartografis',
                'is_active' => true,
            ])->assertCreated()->assertJsonPath('data.name', 'Peta');

        $authorityId = (int) $created->json('data.id');
        $this->putJson("/api/library/authority/material-types/{$authorityId}", ['name' => 'Peta Cetak'])
            ->assertOk()->assertJsonPath('data.name', 'Peta Cetak');

        $relation = $this->postJson('/api/library/authority/relation-types', [
            'code' => 'IS_PART_OF_'.Str::upper(Str::random(6)),
            'name' => 'Bagian dari',
        ])->assertCreated();
        $this->putJson('/api/library/authority/relation-types/'.$relation->json('data.id'), ['name' => 'Merupakan bagian dari'])
            ->assertOk()->assertJsonMissingPath('data.deleted_at');

        $audit = $this->latestMongoDocumentByKey('audit_events', ['action' => 'library.authority.updated']);
        self::assertNotNull($audit);
        self::assertSame($requestId, $audit['correlation_id']);
        self::assertSame((string) $actor->id, data_get($audit, 'actor.id'));
        self::assertSame('PUT', data_get($audit, 'metadata.endpoint.method'));
        self::assertSame('library.authority.update', data_get($audit, 'metadata.endpoint.route_name'));
        self::assertNotNull(data_get($audit, 'occurred_at'));

        $this->getJson('/api/library/authority/material-types?keyword=Peta&per_page=10')
            ->assertOk()
            ->assertJsonPath('data.0.id', $authorityId)
            ->assertJsonPath('meta.pagination.per_page', 10);
        $this->deleteJson("/api/library/authority/material-types/{$authorityId}")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
        self::assertFalse((bool) DB::table('digilib_material_types')->where('id', $authorityId)->value('is_active'));
    }

    public function test_catalog_nested_sync_search_publish_and_integrity_guard(): void
    {
        $actorId = (string) DB::table('iam_users')->where('status', 'active')->value('id');
        self::assertNotSame('', $actorId);
        $authorId = DB::table('digilib_authors')->insertGetId(['name' => 'Test Author '.Str::random(8), 'created_at' => now(), 'updated_at' => now()]);
        $secondAuthorId = DB::table('digilib_authors')->insertGetId(['name' => 'Second Author '.Str::random(8), 'created_at' => now(), 'updated_at' => now()]);
        $subjectId = DB::table('digilib_subjects')->insertGetId(['term' => 'Algorithms '.Str::random(8), 'created_at' => now(), 'updated_at' => now()]);
        $title = 'Indexed Library '.Str::uuid();

        $created = app(CreateDigilibBibliographiesAction::class)->execute(new CreateDigilibBibliographyData(
            attributes: ['title' => $title, 'isbn_issn' => '978'.random_int(1000000000, 9999999999), 'is_opac_visible' => false],
            authors: [['author_id' => $authorId, 'role_code' => 'author', 'sequence_no' => 1, 'is_primary' => true]],
            subjects: [['subject_id' => $subjectId, 'sequence_no' => 1, 'is_primary' => true]],
        ), $actorId);
        self::assertSame([$authorId], $created->authors->modelKeys());
        self::assertSame([$subjectId], $created->subjects->modelKeys());

        $updated = app(UpdateDigilibBibliographiesAction::class)->execute((string) $created->id, new UpdateDigilibBibliographyData(
            attributes: ['subtitle' => 'Fourth edition'],
            authors: [['author_id' => $secondAuthorId, 'role_code' => 'author', 'sequence_no' => 1, 'is_primary' => true]],
            subjects: [],
        ), $actorId);
        self::assertSame([$secondAuthorId], $updated->authors->modelKeys());
        self::assertCount(0, $updated->subjects);
        self::assertSame($created->public_id, $updated->public_id);

        $result = app(GetDigilibBibliographiesListQuery::class)->execute(new IndexDigilibBibliographyData(search: 'Indexed Library', perPage: 10));
        self::assertContains($created->id, collect($result->items())->pluck('id')->all());
        $authorFiltered = app(GetDigilibBibliographiesListQuery::class)->execute(new IndexDigilibBibliographyData(filters: ['author_id' => $secondAuthorId], perPage: 10));
        self::assertContains($created->id, collect($authorFiltered->items())->pluck('id')->all());
        $oldAuthorFiltered = app(GetDigilibBibliographiesListQuery::class)->execute(new IndexDigilibBibliographyData(filters: ['author_id' => $authorId], perPage: 10));
        self::assertNotContains($created->id, collect($oldAuthorFiltered->items())->pluck('id')->all());

        self::assertTrue(app(PublishBibliographyAction::class)->execute((string) $created->id, $actorId)->is_opac_visible);
        self::assertFalse(app(UnpublishBibliographyAction::class)->execute((string) $created->id, $actorId)->is_opac_visible);

        $statusId = (int) DB::table('digilib_item_statuses')->where('code', 'AVAILABLE')->value('id');
        $item = app(CreateDigilibItemsAction::class)->execute(new CreateDigilibItemData(['bibliography_id' => $created->id, 'barcode' => 'TEST-'.Str::upper(Str::random(12)), 'item_status_id' => $statusId]), $actorId);
        $this->expectException(ConflictException::class);
        app(DeleteDigilibBibliographiesAction::class)->execute((string) $created->id, $actorId);
    }

    public function test_catalog_api_create_pagination_resource_shape_and_soft_delete(): void
    {
        config(['audit.defer_until_commit' => false]);
        $this->disablePermissionMiddleware();
        $actor = $this->createUser();
        $requestId = (string) Str::uuid();
        $authorId = DB::table('digilib_authors')->insertGetId(['name' => 'API Author '.Str::random(8), 'created_at' => now(), 'updated_at' => now()]);
        $subjectId = DB::table('digilib_subjects')->insertGetId(['term' => 'API Subject '.Str::random(8), 'created_at' => now(), 'updated_at' => now()]);
        $title = 'API Catalog '.Str::uuid();

        $created = $this->actingAs($actor, 'api')->withHeader('X-Request-Id', $requestId)->postJson('/api/library/catalog', [
            'title' => $title,
            'authors' => [['author_id' => $authorId, 'role_code' => 'author', 'sequence_no' => 1, 'is_primary' => true]],
            'subjects' => [['subject_id' => $subjectId, 'sequence_no' => 1, 'is_primary' => true]],
        ])->assertCreated()
            ->assertJsonPath('data.title', $title)
            ->assertJsonPath('data.authors.0.id', $authorId)
            ->assertJsonPath('data.subjects.0.id', $subjectId)
            ->assertJsonMissingPath('data.search_vector')
            ->assertJsonMissingPath('data.created_by');

        $bibliographyId = (int) $created->json('data.id');
        $this->postJson('/api/library/catalog', ['title' => $title.' second'])->assertCreated();
        $this->getJson('/api/library/catalog?keyword='.urlencode('API Catalog').'&per_page=1&page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.pagination.per_page', 1)
            ->assertJsonPath('meta.pagination.current_page', 1);

        $this->deleteJson("/api/library/catalog/{$bibliographyId}")->assertOk();
        $this->assertSoftDeleted('digilib_bibliographies', ['id' => $bibliographyId]);
        self::assertNull(DigilibBibliographies::query()->find($bibliographyId));
        $audit = $this->latestMongoDocumentByKey('audit_events', ['action' => 'library.catalog.deleted']);
        self::assertSame($requestId, $audit['correlation_id'] ?? null);
        self::assertSame($title, data_get($audit, 'before.title'));
        self::assertSame('library.catalog.destroy', data_get($audit, 'metadata.endpoint.route_name'));
    }

    public function test_catalog_detail_exposes_related_works_and_physical_item_summary(): void
    {
        $this->disablePermissionMiddleware();
        $actor = $this->createUser();
        $actorId = (string) $actor->id;
        $target = app(CreateDigilibBibliographiesAction::class)->execute(
            new CreateDigilibBibliographyData(['title' => 'Related target '.Str::uuid()]),
            $actorId,
        );
        $relationTypeId = DB::table('digilib_relation_types')->insertGetId([
            'code' => 'CONTINUES_'.Str::upper(Str::random(8)),
            'name' => 'Melanjutkan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $source = app(CreateDigilibBibliographiesAction::class)->execute(new CreateDigilibBibliographyData(
            attributes: ['title' => 'Related source '.Str::uuid()],
            relations: [[
                'target_bibliography_id' => $target->id,
                'relation_type_id' => $relationTypeId,
                'notes' => 'Volume lanjutan',
            ]],
        ), $actorId);
        $statusId = (int) DB::table('digilib_item_statuses')->where('code', 'AVAILABLE')->value('id');
        app(CreateDigilibItemsAction::class)->execute(new CreateDigilibItemData([
            'bibliography_id' => $source->id,
            'barcode' => 'DETAIL-'.Str::upper(Str::random(12)),
            'item_status_id' => $statusId,
        ]), $actorId);

        $this->actingAs($actor, 'api')->getJson("/api/library/catalog/{$source->id}")
            ->assertOk()
            ->assertJsonPath('data.related_works.0.id', $target->id)
            ->assertJsonPath('data.related_works.0.notes', 'Volume lanjutan')
            ->assertJsonPath('data.item_summary.total', 1)
            ->assertJsonPath('data.item_summary.statuses.0.code', 'AVAILABLE');
    }

    public function test_catalog_create_is_atomic_when_nested_relation_fails(): void
    {
        $actorId = (string) DB::table('iam_users')->where('status', 'active')->value('id');
        $authorId = DB::table('digilib_authors')->insertGetId(['name' => 'Atomic Author '.Str::random(8), 'created_at' => now(), 'updated_at' => now()]);
        $title = 'Atomic rollback '.Str::uuid();

        try {
            app(CreateDigilibBibliographiesAction::class)->execute(new CreateDigilibBibliographyData(
                attributes: ['title' => $title],
                authors: [['author_id' => $authorId, 'role_code' => 'author', 'sequence_no' => 1, 'is_primary' => true]],
                subjects: [['subject_id' => 999999999, 'sequence_no' => 1, 'is_primary' => true]],
            ), $actorId);
            self::fail('Expected the nested subject foreign key to fail.');
        } catch (QueryException) {
            self::assertDatabaseMissing('digilib_bibliographies', ['title' => $title]);
            self::assertSame(0, DB::table('digilib_bibliography_authors as pivot')->join('digilib_bibliographies as bibliography', 'bibliography.id', '=', 'pivot.bibliography_id')->where('bibliography.title', $title)->count());
        }
    }

    public function test_item_can_move_and_change_status_using_explicit_actions(): void
    {
        $actorId = (string) DB::table('iam_users')->where('status', 'active')->value('id');
        $bibliography = app(CreateDigilibBibliographiesAction::class)->execute(new CreateDigilibBibliographyData(['title' => 'Item lifecycle '.Str::uuid()]), $actorId);
        $firstLocation = DB::table('digilib_locations')->insertGetId(['code' => 'T'.Str::upper(Str::random(8)), 'name' => 'Shelf A', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $secondLocation = DB::table('digilib_locations')->insertGetId(['code' => 'T'.Str::upper(Str::random(8)), 'name' => 'Shelf B', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $available = (int) DB::table('digilib_item_statuses')->where('code', 'AVAILABLE')->value('id');
        $damaged = (int) DB::table('digilib_item_statuses')->where('code', 'DAMAGED')->value('id');
        $item = app(CreateDigilibItemsAction::class)->execute(new CreateDigilibItemData(['bibliography_id' => $bibliography->id, 'barcode' => 'MOVE-'.Str::upper(Str::random(12)), 'location_id' => $firstLocation, 'item_status_id' => $available]), $actorId);

        self::assertSame($secondLocation, app(MoveLibraryItemAction::class)->execute((string) $item->id, $secondLocation, null, $actorId)->location_id);
        self::assertSame($damaged, app(ChangeLibraryItemStatusAction::class)->execute((string) $item->id, $damaged, 'Cover damaged', $actorId)->item_status_id);
    }

    public function test_item_api_registration_validation_filter_resource_and_soft_delete(): void
    {
        config(['audit.defer_until_commit' => false]);
        $this->disablePermissionMiddleware();
        $actor = $this->createUser();
        $actorId = (string) $actor->id;
        $requestId = (string) Str::uuid();
        $bibliography = app(CreateDigilibBibliographiesAction::class)->execute(new CreateDigilibBibliographyData(['title' => 'Item API '.Str::uuid()]), $actorId);
        $locationId = DB::table('digilib_locations')->insertGetId(['code' => 'API-'.Str::upper(Str::random(8)), 'name' => 'Rak API', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $statusId = (int) DB::table('digilib_item_statuses')->where('code', 'AVAILABLE')->value('id');
        $barcode = 'API-ITEM-'.Str::upper(Str::random(12));

        $this->actingAs($actor, 'api')->withHeader('X-Request-Id', $requestId)->postJson('/api/library/items', [
            'bibliography_id' => 999999999,
            'barcode' => 'INVALID-'.Str::upper(Str::random(8)),
        ])->assertUnprocessable()->assertJsonValidationErrors('bibliography_id');

        $created = $this->postJson('/api/library/items', [
            'bibliography_id' => $bibliography->id,
            'barcode' => $barcode,
            'inventory_code' => 'INV-'.Str::upper(Str::random(10)),
            'location_id' => $locationId,
            'item_status_id' => $statusId,
        ])->assertCreated()
            ->assertJsonPath('data.barcode', $barcode)
            ->assertJsonPath('data.bibliography.id', $bibliography->id)
            ->assertJsonPath('data.location.id', $locationId)
            ->assertJsonPath('data.status.code', 'AVAILABLE')
            ->assertJsonMissingPath('data.deleted_at');

        $itemId = (int) $created->json('data.id');
        $this->postJson('/api/library/items', ['bibliography_id' => $bibliography->id, 'barcode' => $barcode])
            ->assertUnprocessable()->assertJsonValidationErrors('barcode');
        $this->getJson('/api/library/items?barcode='.urlencode($barcode))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $itemId);
        $this->getJson("/api/library/catalog/{$bibliography->id}/items")
            ->assertOk()->assertJsonPath('data.0.id', $itemId);

        $this->deleteJson("/api/library/items/{$itemId}")->assertOk();
        $this->assertSoftDeleted('digilib_items', ['id' => $itemId]);
        $audit = $this->latestMongoDocumentByKey('audit_events', ['action' => 'library.item.deleted']);
        self::assertSame($requestId, $audit['correlation_id'] ?? null);
        self::assertSame($barcode, data_get($audit, 'before.barcode'));
        self::assertSame('library.items.destroy', data_get($audit, 'metadata.endpoint.route_name'));
    }

    public function test_batch_item_registration_generates_unique_configured_barcodes_atomically(): void
    {
        $this->disablePermissionMiddleware();
        $actor = $this->createUser();
        $this->actingAs($actor, 'api');
        $bibliography = app(CreateDigilibBibliographiesAction::class)->execute(
            new CreateDigilibBibliographyData(['title' => 'Batch copies '.Str::uuid()]),
            (string) $actor->id,
        );
        $locationId = DB::table('digilib_locations')->insertGetId(['code' => 'BATCH-'.Str::upper(Str::random(6)), 'name' => 'Rak Batch', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $statusId = (int) DB::table('digilib_item_statuses')->where('code', 'AVAILABLE')->value('id');

        $response = $this->postJson('/api/library/items/batch', [
            'bibliography_id' => $bibliography->id,
            'count' => 3,
            'barcode_prefix' => 'TST'.Str::upper(Str::random(4)),
            'start_number' => 101,
            'inventory_prefix' => 'INV',
            'location_id' => $locationId,
            'item_status_id' => $statusId,
        ])->assertCreated()->assertJsonCount(3, 'data');

        $barcodes = collect($response->json('data'))->pluck('barcode');
        self::assertCount(3, $barcodes->unique());
        self::assertTrue($barcodes->every(fn (string $barcode): bool => str_ends_with($barcode, '101') || str_ends_with($barcode, '102') || str_ends_with($barcode, '103')));
        self::assertSame(3, DB::table('digilib_items')->where('bibliography_id', $bibliography->id)->count());
    }

    public function test_lookup_excludes_inactive_records_and_is_bounded(): void
    {
        DB::table('digilib_material_types')->updateOrInsert(['code' => 'INACTIVE_TEST'], ['name' => 'Inactive Test', 'is_active' => false, 'created_at' => now(), 'updated_at' => now()]);
        $deletedName = 'Deleted Authority '.Str::random(8);
        $deletedAuthor = DB::table('digilib_authors')->insertGetId(['name' => $deletedName, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => now()]);
        $items = app(GetAuthorityLookupQuery::class)->execute('material-types', 'Inactive Test', 50);
        self::assertSame([], $items);
        self::assertSame([], app(GetAuthorityLookupQuery::class)->execute('authors', $deletedName, 50));
        self::assertNotNull($deletedAuthor);
        self::assertLessThanOrEqual(50, count(app(GetAuthorityLookupQuery::class)->execute('material-types', null, 50)));
    }

    public function test_nested_validation_and_controller_architecture_are_explicit(): void
    {
        $rules = (new StoreDigilibBibliographyRequest)->rules();
        self::assertArrayHasKey('authors.*.author_id', $rules);
        self::assertArrayHasKey('subjects.*.subject_id', $rules);
        self::assertSame(['prohibited'], $rules['public_id']);

        foreach ([CatalogController::class, ItemsController::class] as $controller) {
            $source = file_get_contents((new ReflectionClass($controller))->getFileName());
            self::assertIsString($source);
            self::assertStringNotContainsString('::query()', $source);
            self::assertStringNotContainsString('DB::', $source);
        }
    }

    public function test_resources_have_stable_normalized_shape(): void
    {
        $actorId = (string) DB::table('iam_users')->where('status', 'active')->value('id');
        $bibliography = app(CreateDigilibBibliographiesAction::class)->execute(new CreateDigilibBibliographyData(['title' => 'Resource shape '.Str::uuid()]), $actorId);
        $statusId = (int) DB::table('digilib_item_statuses')->where('code', 'AVAILABLE')->value('id');
        $item = app(CreateDigilibItemsAction::class)->execute(new CreateDigilibItemData(['bibliography_id' => $bibliography->id, 'barcode' => 'RESOURCE-'.Str::upper(Str::random(12)), 'item_status_id' => $statusId]), $actorId);

        $catalogPayload = DigilibBibliographiesResource::make($bibliography)->resolve(request());
        self::assertSame([
            'id', 'public_id', 'title', 'subtitle', 'statement_of_responsibility', 'edition', 'isbn_issn',
            'classification', 'call_number', 'publication_year', 'physical_description', 'series_title',
            'notes', 'abstract', 'cover_object_key', 'publisher', 'publication_place', 'language',
            'material_type', 'content_type', 'media_type', 'carrier_type', 'authors', 'subjects',
            'related_works', 'item_summary', 'is_opac_visible', 'is_promoted', 'created_at', 'updated_at',
        ], array_keys($catalogPayload));

        $itemPayload = DigilibItemsResource::make($item)->resolve(request());
        self::assertSame([
            'id', 'public_id', 'barcode', 'inventory_code', 'call_number', 'bibliography', 'collection_type',
            'location', 'status', 'supplier', 'received_at', 'price', 'currency_code', 'notes', 'created_at', 'updated_at',
        ], array_keys($itemPayload));
    }

    public function test_priority_authority_models_expose_expected_relationships(): void
    {
        self::assertSame('digilib_relation_types', (new RelationType)->getTable());
        self::assertSame('digilib_frequencies', (new Frequency)->getTable());
        self::assertSame('digilib_bibliography_authors', (new Author)->bibliographies()->getTable());
        self::assertSame('digilib_bibliography_subjects', (new Subject)->bibliographies()->getTable());
        self::assertSame('parent_id', (new Subject)->children()->getForeignKeyName());
        self::assertSame('parent_id', (new Location)->children()->getForeignKeyName());
    }

    public function test_invalid_nested_foreign_keys_and_duplicate_barcode_are_rejected(): void
    {
        $catalogValidator = Validator::make([
            'title' => 'Validation test',
            'authors' => [['author_id' => 999999999, 'role_code' => 'author']],
            'subjects' => [['subject_id' => 999999999]],
        ], (new StoreDigilibBibliographyRequest)->rules());
        self::assertTrue($catalogValidator->fails());
        self::assertArrayHasKey('authors.0.author_id', $catalogValidator->errors()->toArray());
        self::assertArrayHasKey('subjects.0.subject_id', $catalogValidator->errors()->toArray());

        $bibliographyId = DB::table('digilib_bibliographies')->insertGetId(['title' => 'Barcode validation '.Str::uuid(), 'created_at' => now(), 'updated_at' => now()]);
        $barcode = 'DUP-'.Str::upper(Str::random(12));
        DB::table('digilib_items')->insert(['bibliography_id' => $bibliographyId, 'barcode' => $barcode, 'created_at' => now(), 'updated_at' => now()]);
        $itemValidator = Validator::make(['bibliography_id' => $bibliographyId, 'barcode' => $barcode], (new StoreDigilibItemRequest)->rules());
        self::assertTrue($itemValidator->fails());
        self::assertArrayHasKey('barcode', $itemValidator->errors()->toArray());
    }
}
