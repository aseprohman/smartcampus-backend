# EOffice Batch 09 — Read Models, Dashboard, Search, and Production Hardening

## Batch Result

**Partial.** Seluruh kontrak dan gate scoped eOffice Batch 01–09 lulus. Completion gate repository penuh belum hijau karena baseline non-eOffice `BootstrapProvidersTest` gagal: `CoreDevToolsServiceProvider` masih terdaftar untuk environment production/staging. Percobaan suite penuh tanpa stop juga berhenti prematur setelah banyak failure non-eOffice; test terakhir yang disebut runner (`GenerateModuleDocsApiCommandTest::test_command_supports_merged_output_for_all_modules`) lulus ketika dijalankan sendiri. Provider global yang tidak terkait tidak diubah.

## Existing Structure Reused

- Generator read-model incremental canonical, pola Query/FormRequest/Controller/API Resource, route aggregator, dan seeder fitur modul.
- `DocumentSimilaritySearchService` milik Shared Document Intelligence untuk semantic search; tidak dibuat parser atau pipeline embedding kedua.
- Model DDL existing untuk document, workflow, disposition, delivery outbox, archive, inbound, IAM user access scope, dan hierarki `m_unit_kerja`.
- IAM permission middleware, actor resolver, Mongo writer, request logger, Redis/Horizon, scheduler, dan Shared File authorization.

## Files Created

- Dashboard query, controller, request, resource, dan route.
- Delivery monitoring query, index/show requests, controller, resource, dan route.
- `EOfficeDocumentScopeService` untuk scope `own`, `unit`, `child_units`, dan `institution`.
- `DocumentAvailableActionService` untuk menghitung aksi berdasarkan state dan actor di server.
- `EOfficeSearchService`, search request/controller/resource/route untuk mode keyword, semantic, dan hybrid.
- `EOfficeBatch09Test.php`.

## Files Modified

- Document list DTO/request/query/resource untuk scope dan `available_actions`/delivery summary.
- Inbox query/request/controller untuk kategori canonical `unread`, `disposition`, `approval`, `draft_task` (alias `draft/task`), dan `overdue`.
- Archive request/service untuk pencarian dan scope dokumen sebelum hasil dikembalikan.
- EOffice route aggregator, feature seeder, dan OpenAPI specification.
- `IamMongoLogService` untuk module derivation, promoted actor/entity, timestamp, dan kontrak API request eOffice.
- Mailbox list request/search/sort/repository agar credential reference tidak dapat difilter atau diurutkan.

## Generated Files

- Baseline dashboard read model dibuat dengan `core:module:readmodel EOffice --table=eoffice_documents --route=dashboard --folder=Dashboard --file=Dashboard --mode=incremental` setelah dry-run.

## Generated Files Customized

- Query/controller/request/resource dashboard disesuaikan menjadi agregasi multi-widget yang actor/unit scoped.
- Duplicate generated model, policy, dan catalog yang tidak sesuai aggregate existing dihapus; implementasi memakai model/policy/catalog canonical modul.
- Resource dan validasi generator dipersempit agar tidak mengekspos atau menerima filter pada field internal/sensitif.

## Database Changes

- Tidak ada migration atau perubahan DDL.
- Tidak ada PostgreSQL audit/log history table yang ditambahkan.
- Lima query representative dianalisis dengan `EXPLAIN (ANALYZE, BUFFERS)`. Test database kosong setelah rollback, sehingga hasil memvalidasi bentuk plan dan join/filter tetapi bukan benchmark volume produksi:
  - document listing: actual 0.046 ms, estimated cost 1.03;
  - inbox: actual 0.042 ms, estimated cost 2.43;
  - dashboard aggregate: actual 0.009 ms, estimated cost 1.05;
  - archive search: actual 0.007 ms, estimated cost 3.42;
  - delivery monitoring: actual 0.012 ms, estimated cost 2.10.
- Tidak ada index baru karena plan representative tidak menunjukkan kebutuhan yang dapat dijustifikasi pada dataset yang tersedia.

## Endpoint Changes

- Added `GET /api/eoffice/dashboard`.
- Finalized `GET /api/eoffice/inbox` categories.
- Added `GET /api/eoffice/deliveries` and `GET /api/eoffice/deliveries/{id}`.
- Extended `GET /api/eoffice/archive` with scoped search.
- Added `GET /api/eoffice/search?mode=keyword|semantic|hybrid&q=...`.
- Document detail/list resources now include server-derived `available_actions` and grouped delivery summary.

## Permission / Policy Changes

- Added/synchronized semantic permissions for dashboard, search, and delivery monitoring.
- All 104 protected eOffice routes use authentication, active-account enforcement, and permission middleware; public signature verification remains intentionally public.
- Default document visibility is own plus direct units. `child_units` explicitly expands descendants using a cycle-safe recursive CTE. `institution` is limited to system actors or actors with an IAM global access scope.
- Disposition targets and workflow approval assignments remain independently authorized and are not accidentally hidden by document-owner scope.

## Workflow Changes

- No workflow state machine was duplicated or replaced.
- Dashboard/inbox approval projections query existing workflow assignments.
- Available actions are derived from document/workflow/signature/delivery/archive state and actor visibility; clients cannot submit their own action list.

## MongoDB Impact

- Shared IAM Mongo writer remains the only writer contract.
- Generic eOffice events promote `module=eoffice`, `event_id`, `correlation_id`, entity, actor where applicable, status, and timestamp.
- API request logs infer eOffice from route/path and add the same eOffice contract without changing the compact IAM request-log behavior.
- Recursive sensitive-key redaction remains active. No Mongo raw payload, object ID, query vector, or provider secret is exposed through API resources.

## Redis / Queue / Scheduler Impact

- No new Batch 09 queue or Redis projection was introduced.
- Existing Batch 08 per-mailbox lock, unique after-commit inbound job, `eoffice-inbound` Horizon supervisor, and five-minute single-server scheduler remain registered and verified.

## S3 / File Impact

- No direct object-storage access was introduced.
- Search maps Document Intelligence candidates through authorized `eoffice_document_files` and scoped documents before returning safe document metadata.
- Responses do not expose internal path, storage key, filename, Mongo object ID, or raw vector.

## Integration Impact

- Semantic/hybrid search reuses `Shared\Application\Services\DocumentSimilaritySearchService` and its existing parser/vector pipeline.
- Existing outbound and inbound provider adapters/contracts are unchanged by Batch 09.

## OpenAPI Changes

- Strict dry-run and write passed with missing-request and missing-resource failures enabled.
- `storage/api-docs/EOffice.openapi.json` contains 105 operations (104 protected plus public verification).
- Credential secret references exist only as validated mailbox store/update inputs; they are hidden from response schemas and removed from mailbox list filters/sorts.
- Response resources do not expose token hashes, provider payload/body snapshots, S3 paths/keys, Mongo IDs, raw vectors, or internal workflow payloads.

## Tests Added

- Dashboard structure, actor visibility, server-derived actions, and hidden restricted documents.
- Direct-unit, child-unit, institution, and system scope behavior.
- Delivery monitoring and archive search safe/scoped response contracts.
- Keyword/semantic authorization, including a higher-scored restricted semantic candidate that must not leak.
- Mongo operational and eOffice API-request event contracts.

## Commands Executed

- Canonical read-model generator dry-run/write.
- PostgreSQL schema inspection and five `EXPLAIN (ANALYZE, BUFFERS)` queries.
- EOffice seeder; IAM route and permission synchronization; route/scheduler inspection.
- Strict OpenAPI dry-run/write and response-field scans.
- Pint, PHP lint, `git diff --check`, focused tests, split cumulative tests, IAM Mongo writer tests, architecture/security tests, and repository-full test attempts.

## Verification Result

- Batch 09 focused: **5 passed, 67 assertions**.
- Batch 01–09 plus selected IAM architecture/security guards: **48 passed, 1,021 assertions** in split runs.
- Additional IAM Mongo initialization/job writer guards: **4 passed, 165 assertions**.
- API request/Mongo schema regression with Batch 09: **12 passed, 119 assertions**.
- Formatter: Pint passed; PHP lint passed; `git diff --check` passed.
- Static analysis: no PHPStan/Larastan/Psalm dependency or repository configuration exists, so no static analyzer command is available.
- OpenAPI: strict validation passed, 105 operations.
- IAM registry: 104 protected eOffice routes synchronized; no eOffice migration remains.
- Repository-full suite: **not green**. A resource-safe split run of `tests/Unit` completed with **444 passed and 36 failed (1,797 assertions)**. Failures span pre-existing non-eOffice contracts including production dev-tools registration, missing Shared/IAM command/job classes, Akademik/PMB request expectations, OpenAPI fixtures, and a stale SQLite Shared File schema. The IAM writer failure was isolated and occurs before invoking the writer because `WriteActivityLogJob` does not exist. The cumulative all-tests run also terminated prematurely from the PHP process, while its named terminal generator test passes in isolation.

## Known Gaps

- Repository-global full-suite baseline must be repaired outside eOffice: the Unit group alone currently has 36 failures across unrelated modules/contracts. Dev-tools provider environment registration is the first deterministic failure. This blocks the literal Batch 09 `full test suite green` criterion.
- Repository has no configured static analyzer, so the literal static-analysis half of the formatter/static-analysis gate cannot be executed.
- IMAP/Gmail/Microsoft 365 concrete network adapters and secret-manager clients remain deployment-specific as documented in Batch 08.
- Semantic mode depends on the existing Document Intelligence service and its configured parser/embedding dependencies.
- IAM permission sync continues to report 29 repository-wide unmapped routes and route validation reports existing IAM OAuth/self-service/navigation findings outside eOffice.
- Query plans were measured on an empty transactional test dataset; production-scale statistics should be captured after representative data is available.

## Deferred Items

- Repair the repository-global provider/environment baseline and rerun the complete suite.
- Add/configure the repository's chosen static analyzer before claiming that gate.
- Capture production-volume query plans and add indexes only if those plans demonstrate a justified need.

## Recommended Next Batch

Do not open a new eOffice feature batch yet. First clear the repository-global test/static-analysis blockers above, then rerun the Batch 09 completion gate and change this result from **Partial** to **Complete** only when the full suite is green.
