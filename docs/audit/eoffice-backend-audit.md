# eOffice Backend Audit and Contract Freeze

Audit date: 2026-08-14  
Batch: 00 — Existing Backend Audit & Contract Freeze  
Result: **COMPLETED**

## Classification Legend

| Classification | Meaning |
|---|---|
| `AVAILABLE` | Implemented, registered, and usable as the canonical contract. |
| `PARTIAL` | A reusable implementation exists, but eOffice needs an adapter, scope rule, or hardening. |
| `MISSING` | No eOffice implementation or reusable complete contract exists yet. |
| `CONFLICT` | Existing behavior cannot satisfy the eOffice requirement without an explicit reconciliation. |

## Existing Backend Structure Summary

| Concern | Classification | Frozen contract |
|---|---|---|
| Runtime | `AVAILABLE` | Laravel 13.9.0 on PHP 8.4.23 in `superapps-kampus`; PostgreSQL, Redis cache/queue/session, Reverb, and local filesystem are active. PHP/Artisan commands must run through `podman exec superapps-kampus php ...`. |
| Architecture | `AVAILABLE` | Modular monolith under `app/Modules/{Module}` with `Application`, `Domain`, `Infrastructure`, and `Presentation`; shared behavior remains under `app/Core`. |
| Request flow | `AVAILABLE` | Route/middleware → thin `ApiController` → FormRequest/DTO → one primary Action/Service/Query → repository/model/integration → `BaseJsonResource`/`ApiResponse`. |
| Transaction | `AVAILABLE` | Use `TransactionManagerInterface`; side effects are dispatched after successful commit. |
| Request identity | `AVAILABLE` | `request.id` preserves `X-Request-Id`; critical eOffice flows must pass the correlation ID into audit, queue, workflow, and integration events. |
| eOffice application module | `MISSING` | `app/Modules/EOffice` does not exist and no eOffice provider is registered. This is expected before Batch 01. |
| eOffice database schema | `AVAILABLE` | 31 `eoffice_*` tables and both required numbering functions exist in the live PostgreSQL `public` schema. |
| eOffice migration lifecycle | `MISSING` | No eOffice migration is present or recorded in Laravel migration status. The runtime DDL is therefore not reproducible from this repository yet. |

No eOffice business code was created in Batch 00.

## Module Registration Map

The authoritative provider registry is `bootstrap/providers.php`. Existing modules register a module service provider there. A representative full module provider performs these operations:

1. bind Domain contracts to Infrastructure/Application implementations in `register()`;
2. load module migration directories and `Presentation/Routes/api.php` in `boot()`;
3. register Eloquent policies with `Gate::policy`;
4. register commands, listeners, rate limiters, workflow adapters, and workflow actions only when the module owns them.

| Registration item | Existing source | Classification | eOffice decision |
|---|---|---|---|
| Provider list | `bootstrap/providers.php` | `AVAILABLE` | Add `EOfficeServiceProvider` in Batch 01. |
| Module root scaffold | V4 generator | `AVAILABLE` | Use the V4-generated four-layer module root; do not hand-roll a conflicting layout. |
| Route loading | Module provider → `Presentation/Routes/api.php` | `AVAILABLE` | Use one `api/eoffice` group and split feature route files below it. |
| Migration loading | Module provider `loadMigrationsFrom(...)` | `AVAILABLE` | Point only to the approved eOffice migration location if/when a baseline migration is introduced. |
| Repository bindings | Module provider `register()` | `AVAILABLE` | Bind only contracts actually used by eOffice actions/queries. |
| Policy registration | Module provider `boot()` | `AVAILABLE` | Register master and entity policies explicitly. |
| Workflow extensions | Registry registration from provider `boot()` | `AVAILABLE` | Register `eoffice.document` subject adapter and allowlisted action handlers in the batches that introduce them. |

Current runtime provider order includes Core and IAM before business modules, so eOffice may safely depend on their registered contracts. It must not modify unrelated provider behavior.

## Route Map

Runtime verification found no route matching `eoffice`, and `iam_routes` contains no `api/eoffice%` row. The following contract is frozen from the task; every protected route must use the standard API middleware group plus a matching IAM route catalog entry.

| Route area | Planned path(s) | Classification before implementation | Batch |
|---|---|---|---|
| Partners and contacts | `/api/eoffice/partners`, partner contact subresources | `MISSING` | 01 |
| Document settings | `/api/eoffice/settings/document-types`, `/archive-classifications/tree`, `/retention-policies`, `/disposition-instructions` | `MISSING` | 01 |
| Templates and versions | `/api/eoffice/templates`, `/template-versions/{version}`, lifecycle and preview actions | `MISSING` | 02 |
| Documents | `/api/eoffice/documents`, register, create-reply | `MISSING` | 03 |
| Dispositions and inbox | `/api/eoffice/documents/{document}/dispositions`, `/api/eoffice/dispositions/{id}/*`, `/api/eoffice/inbox` | `MISSING` | 04 |
| Workflow submit | `/api/eoffice/documents/{document}/submit` | `MISSING` | 04 |
| Numbering | `/api/eoffice/settings/numbering-schemes`, document number reserve/finalize/void actions | `MISSING` | 05 |
| Archive/signature | `/api/eoffice/archive`, document archive and signature-request actions | `MISSING` | 06 |
| Public verification | `/api/public/eoffice/verify/{token}` | `MISSING` | 06 |
| Outbound delivery | `/api/eoffice/documents/{document}/send` | `MISSING` | 07 |
| Mailbox/inbound | `/api/eoffice/settings/mailboxes`, `/api/eoffice/inbound` and explicit actions | `MISSING` | 08 |
| Dashboard/search/monitoring | `/api/eoffice/dashboard`, `/inbox`, `/deliveries`, `/archive`, `/search` | `MISSING` | 09 |

Protected route middleware baseline:

```text
api, force.json, request.id, security.headers, auth:api, iam.active, permission:{code}
```

The public verification route must omit authentication, use a dedicated rate limiter, return only the task-approved safe fields, and never accept a raw database token/hash as an identifier.

## Generator

| Generator | Classification | Use |
|---|---|---|
| `core:module:scaffoldv4` | `AVAILABLE` | Canonical CRUD/partial CRUD generator. Use `--bulk=0`, explicit actions, `--dry-run` first, and incremental mode after the initial module root exists. |
| `core:module:eloquentv4` | `AVAILABLE` | Eloquent-only generation for tables that need models but no CRUD surface. |
| `core:module:eloquent:regenerate` | `AVAILABLE` | Regenerate an existing V4 Eloquent model only after ownership/diff review. |
| `core:module:scaffold-action` | `AVAILABLE` | Explicit lifecycle/status actions on a V4 feature. |
| `core:module:readmodel` | `AVAILABLE` | Inbox, dashboard, archive search, delivery monitoring, or other query-only read models where appropriate. |
| `core:module:migrationv4` | `AVAILABLE` | Narrow migration generation; raw PostgreSQL functions/checks/indexes require reviewed customization. |
| `core:module:docsapi` | `AVAILABLE` | Generate/update module OpenAPI after route/request/resource contracts stabilize. |
| V1/V2/V3 CRUD generators | `CONFLICT` | Legacy and prohibited when V4 applies. |

The Batch 00 dry run for `eoffice_partners` planned 44 artifacts and correctly wrote none. It also reported unresolved related-model dependencies for `eoffice_partner_contacts`, `eoffice_documents`, and `eoffice_document_recipients`. Batch 01 must therefore establish all eOffice models (preferably Eloquent-only generation for non-CRUD tables) before or together with narrow CRUD generation; generator success alone is not completion.

## API Resource Convention

| Concern | Classification | Contract |
|---|---|---|
| Controller base | `AVAILABLE` | Extend `App\Core\Application\Http\Controllers\ApiController`. |
| Response envelope | `AVAILABLE` | Use Core `ApiResponse`: success contains `success`, `message`, `data`, `meta`; pagination is under `meta.pagination`; correlation ID remains in response metadata/header. |
| Resource base | `AVAILABLE` | Extend `BaseJsonResource` and explicitly map fields/loaded relations. |
| Sensitive fields | `AVAILABLE` | Never serialize storage path/key, credential reference value, provider raw payload, token hash, internal workflow graph, or Mongo raw document. |
| Composite document detail | `MISSING` | Must be implemented as an explicit resource/read query in Batch 03, not raw Eloquent serialization. |

## FormRequest / DTO Convention

`FormRequest` owns normalization and validation and exposes a typed DTO through `toData()`. Index requests allowlist direct filters, search aliases, sort aliases/direction, pagination, ranges, booleans, dates, and enums. Unknown client expressions must never reach SQL. System-owned fields (`id`, audit actors/timestamps, lifecycle fields, hashes, counters, provider state) must be prohibited or omitted and forced server-side.

Classification: `AVAILABLE` as a repository convention; eOffice requests/DTOs are `MISSING` until their owning batches.

## Repository Pattern

The V4 convention uses Domain repository interfaces and Eloquent implementations under the module Application repository tree, with Core search/sort appliers. Dedicated Query classes own list/read complexity; Actions/Services own writes and transaction boundaries. Relation filters and sorts must remain alias-based and allowlisted. eOffice should not expose mapping, ledger, version, or outbox tables as generic CRUD.

Classification: `AVAILABLE`; eOffice bindings and implementations are `MISSING`.

## Candidate Table Map

All rows below were verified in the live `public` schema. PostgreSQL is the sole operational source of truth.

| Aggregate | Tables | Runtime status | Intended exposure |
|---|---|---|---|
| Partner | `eoffice_partners`, `eoffice_partner_contacts` | `AVAILABLE` (0 rows) | Partner CRUD plus contacts subresource. |
| Document settings | `eoffice_document_types`, `eoffice_archive_classifications`, `eoffice_retention_policies`, `eoffice_disposition_instructions` | `AVAILABLE`; disposition instructions contain 7 seed rows, others 0 | Narrow settings APIs only. |
| Template engine | `eoffice_template_variables`, `eoffice_templates`, `eoffice_template_versions`, `eoffice_template_version_variables` | `AVAILABLE` (0 rows) | Registry CRUD plus immutable version lifecycle; mapping table is not CRUD. |
| Document core | `eoffice_documents`, `eoffice_document_recipients`, `eoffice_document_versions`, `eoffice_document_files` | `AVAILABLE` (0 rows) | Aggregate actions/read models; child/mapping/versions are not generic CRUD. |
| Disposition | `eoffice_dispositions` | `AVAILABLE` (0 rows) | Explicit lifecycle actions only. |
| Numbering | `eoffice_numbering_schemes`, `eoffice_number_counters`, `eoffice_document_numbers` | `AVAILABLE` (0 rows) | Scheme admin CRUD; counters/ledger only through numbering actions/functions. |
| Archive | `eoffice_document_archives` | `AVAILABLE` (0 rows) | Explicit archive lifecycle/read model. |
| Signature/verification | `eoffice_signature_requests`, `eoffice_document_signatures`, `eoffice_public_verifications` | `AVAILABLE` (0 rows) | Signature actions and safe public verification; signature rows and token hashes are not CRUD. |
| Email | `eoffice_email_templates`, `eoffice_email_template_versions`, `eoffice_delivery_outbox`, `eoffice_delivery_outbox_files` | `AVAILABLE` (0 rows) | Immutable templates, send command, delivery monitoring; outbox/file map not generic CRUD. |
| Inbound mailbox | `eoffice_mailboxes`, `eoffice_mailbox_sync_states`, `eoffice_inbound_rules`, `eoffice_inbound_messages`, `eoffice_inbound_message_files` | `AVAILABLE` (0 rows) | Mailbox/rule admin, sync commands, inbound read/actions; state/file map not generic CRUD. |

The schema has primary keys, domain checks, foreign keys, and task-relevant unique/index coverage, including one-published-version constraints, active document number uniqueness, counter scope uniqueness, provider-message deduplication, outbox idempotency, final document-version uniqueness, verification-token uniqueness, and inbox/disposition lookup indexes.

## Workflow Integration Map

| Component | Classification | Frozen integration contract |
|---|---|---|
| Generic engine | `AVAILABLE` | `App\Core\Workflow\Application\Services\WorkflowEngine` provides idempotent create/submit/decide/cancel/retry and transactional state transitions. |
| Subject extension | `AVAILABLE` | Implement `WorkflowSubjectAdapterInterface`; register it in `WorkflowSubjectAdapterRegistry` from `EOfficeServiceProvider::boot()`. Subject type is exactly `eoffice.document`; subject ID is the document UUID. |
| Action extension | `AVAILABLE` | Implement `WorkflowActionHandlerInterface`; register allowlisted handlers in `WorkflowActionRegistry`. Configuration is validated and action codes cannot resolve arbitrary classes. |
| Async actions | `AVAILABLE` | `ExecuteWorkflowActionJob` dispatches after commit and propagates correlation ID; allowed queues come from `config/workflow.php`. |
| Actor resolvers | `AVAILABLE` | Reuse `ActorResolverRegistry`/`ActorDataSourceRegistry`; add eOffice-specific resolvers only when generic role/user selectors cannot express the task. |
| eOffice subject adapter/template | `MISSING` | No `eoffice.document` adapter, workflow template, or action handler is registered yet. Batch 04 owns them. |
| Action registry population | `PARTIAL` | The registry and safe executor exist, but no current module registers workflow action handlers. eOffice handlers must be explicit and tested. |

The `eoffice_document_types.default_workflow_template_id` FK points to `workflow_templates.id`, `eoffice_documents.current_workflow_instance_id` points to `workflow_instances.id`, and no eOffice workflow template currently exists.

## File / S3 Integration Map

| Component | Classification | Contract / gap |
|---|---|---|
| Metadata owner | `AVAILABLE` | Shared `file` table and `File` model remain the binary metadata owner. All eOffice file FKs target `file.id`. |
| Upload | `AVAILABLE` | `SharedFileUploadService` stores via configured Laravel filesystem and creates/updates `file` metadata transactionally with best-effort object cleanup on DB failure. |
| Preview | `PARTIAL` | `SharedFilePreviewService` streams local/S3 objects, but its generic preview identifier is not an eOffice entity authorization boundary. eOffice must authorize the document/file association before preview/download. |
| Delete | `AVAILABLE` | Reuse `SharedFileDeletionService`; archive destruction must not imply physical object deletion. |
| S3 adapter | `AVAILABLE` | Laravel filesystem supports the `s3` disk; current runtime default is local. eOffice must remain disk-agnostic. |
| Ownership/attach authorization | `PARTIAL` | The shared `file` record has no generic uploader/owner field and upload service does not prove that the current actor may attach an existing file ID. Batch 03 needs an eOffice authorization adapter or an approved shared ownership contract. |
| API secrecy | `AVAILABLE` | Resources may expose safe file IDs/preview endpoints and metadata, never `file_src`, `full_path`, disk, bucket, or object key. |

## IAM / Unit Mapping

| Concern | Classification | Frozen contract / gap |
|---|---|---|
| Actor | `AVAILABLE` | API actor is `IamUsers.id` (integer); `uid` is the Passport identifier and must not be confused with relational actor FKs. |
| Unit master | `AVAILABLE` | `m_unit_kerja` is owned by Tenant through `MUnitKerja`, with `id_parent`, soft delete, active flag, and parent relation. All eOffice unit FKs point to this table. |
| Staff mapping | `PARTIAL` | `iam_users_mapping.id_dosen_staff` → `dosen_staff.id_unit_kerja` resolves staff/lecturer unit. There is no shared current-unit resolver and non-staff users may have no unit. |
| Explicit scopes | `AVAILABLE` | IAM has `unit` and `owner` access-scope types with user scope values and role scope requirements. |
| Child-unit traversal | `PARTIAL` | The unit hierarchy exists, but no canonical reusable `own/unit/child_units/institution` eOffice resolver was found. Batch 01/03 must define one bounded service/query contract and tests. |

Actor-to-unit resolution must prefer explicit IAM `unit` scope values for authorization, validate them against active `m_unit_kerja`, and use staff mapping only as a documented context/default source. A client-supplied unit ID is never authority.

## Permission Matrix

IAM permission codes are stored canonically on `iam_routes.permission_code`, linked through `iam_routes_permissions` to permission groups. The naming shape is dot-delimited lower-case semantic codes. Route middleware fails closed when the route catalog is missing or disagrees with the middleware code. No eOffice route or permission currently exists.

| Capability | Proposed canonical code(s) | Classification |
|---|---|---|
| Partner read/manage | `eoffice.partner.view`, `eoffice.partner.manage` | `MISSING` |
| Document type settings | `eoffice.settings.document_type.view`, `eoffice.settings.document_type.manage` | `MISSING` |
| Archive settings | `eoffice.settings.archive.view`, `eoffice.settings.archive.manage` | `MISSING` |
| Retention settings | `eoffice.settings.retention.view`, `eoffice.settings.retention.manage` | `MISSING` |
| Disposition instruction settings | `eoffice.settings.disposition.view`, `eoffice.settings.disposition.manage` | `MISSING` |
| Template lifecycle | `eoffice.template.view`, `eoffice.template.manage`, `eoffice.template.publish` | `MISSING` |
| Documents | `eoffice.document.view`, `eoffice.document.manage`, `eoffice.document.register`, `eoffice.document.submit` | `MISSING` |
| Dispositions/inbox | `eoffice.disposition.view`, `eoffice.disposition.manage`, `eoffice.inbox.view` | `MISSING` |
| Numbering | `eoffice.settings.numbering.manage`, `eoffice.document.number.manage` | `MISSING` |
| Archive/signature | `eoffice.archive.view`, `eoffice.archive.manage`, `eoffice.signature.manage` | `MISSING` |
| Delivery | `eoffice.delivery.view`, `eoffice.document.send` | `MISSING` |
| Mailbox/inbound | `eoffice.settings.mailbox.manage`, `eoffice.inbound.view`, `eoffice.inbound.manage` | `MISSING` |
| Dashboard/search | `eoffice.dashboard.view`, `eoffice.search.view` | `MISSING` |

The Batch 01 semantic candidates are preserved; separate `view` codes are proposed for settings because read-only access should not require manage authority. Final code-to-route bindings must be synchronized by IAM route tooling/seeding and verified with `iam:routes:validate` (or the current equivalent command signature).

## Policy / Scope Matrix

| Entity/action | Route permission | Entity/scope rule | Classification |
|---|---|---|---|
| Global master read | Matching `*.view` | Active actor; institution/global access as configured | `PARTIAL` |
| Global master mutation | Matching `*.manage` | Active actor; system actor override only where repo policy allows | `PARTIAL` |
| Document list/detail | `eoffice.document.view` | Owner actor, owner/origin unit, allowed child units, or institution scope; confidentiality applies before query returns rows | `MISSING` |
| Document mutation/actions | Action-specific code | Same scope plus explicit lifecycle and creator/owner checks | `MISSING` |
| Disposition | Disposition code | Sender may manage allowed transitions; recipient user/unit may read/accept/start/complete; parent/child unit cannot escalate | `MISSING` |
| Workflow assignment | Workflow/submit permission | Only requester submits; only assigned actor decides, as enforced by generic engine | `PARTIAL` |
| File attach/read | Document action permission | Actor must access both document and file association; storage possession is insufficient | `MISSING` |
| Mailbox/inbound | Mailbox/inbound permission | Mailbox owner unit or institution integration administrator | `MISSING` |
| Public verification | None | Hashed token lookup, status/expiry/revocation/checksum checks, rate limit, safe projection | `MISSING` |

IAM `ScopeAccessService` can match role-required scope types against explicit context values, but `EnsurePermission` supplies route metadata rather than entity unit values. Therefore route middleware is necessary but not sufficient: eOffice Query/Policy services must inject/enforce record-level unit scope.

## MongoDB Audit / Event Matrix

| Writer/collection | Classification | eOffice use |
|---|---|---|
| `IamAuditLoggerService` → `IamMongoLogService` / `audit_events` | `AVAILABLE` | Important relational mutations; use the existing shared writer and safe snapshots. Do not create PostgreSQL audit/history tables. |
| `IamActivityLoggerService` / `activity_logs` | `AVAILABLE` | Sensitive reads and actor activity where required. |
| `IamIntegrationEventLoggerService` or `IamMongoLogService::recordStandardIntegrationEvent` / `integration_events` | `AVAILABLE` | Mail/signature/provider operations and safe provider summaries. |
| `IamMongoLogService::recordStandardJobEvent` / `job_events` | `AVAILABLE` | Render, delivery, and mailbox job lifecycle. |
| `IamMongoLogService::writeDiagnosticEvent` / `diagnostic_events` | `AVAILABLE` | Parser/provider/rule/attachment failures without secrets. |
| `api_request_logs` | `AVAILABLE` | Existing request observability contract where middleware is enabled. |
| `notification_events` | `PARTIAL` | Collection is configured, but no standard notification write method was found in `IamMongoLogService`. Add a shared method or explicitly approved adapter before using it. |
| eOffice event implementation | `MISSING` | Event names are defined by later batches; all must include event ID, correlation ID, module `eoffice`, entity, status, timestamp, and actor when applicable. |

Secrets, raw credentials, public raw verification tokens, S3 keys/paths, email provider payloads, and unrestricted template data must be masked or excluded.

## Redis / Queue Impact

| Concern | Classification | Contract |
|---|---|---|
| Queue backend | `AVAILABLE` | Runtime queue is Redis. Redis queue connection has `after_commit=true`; explicit `->afterCommit()` is already used by the workflow job and is preferred for clarity. |
| Queue monitoring | `AVAILABLE` | Horizon is registered; new named queues require Horizon worker configuration review. Prefer existing `default` unless workload isolation is justified. |
| Distributed locks | `AVAILABLE` | Use `Cache::lock` for per-mailbox sync and other cross-worker exclusion. Lock keys must be namespaced and TTL/release behavior tested. |
| Idempotency | `PARTIAL` | Generic workflow and several modules show DB unique-key/payload-hash patterns; no universal eOffice idempotency utility exists. eOffice must use schema unique constraints plus deterministic command keys. |
| Cache | `AVAILABLE` | Redis-backed cache exists; do not cache restricted data without actor/unit-aware keys and invalidation. |
| eOffice jobs | `MISSING` | Renderer, delivery, and inbound feeder jobs are owned by later batches. |

## Email Integration Impact

| Concern | Classification | Contract / gap |
|---|---|---|
| Laravel mail transport | `AVAILABLE` | Standard mail configuration supports SMTP and other Laravel transports; current runtime mailer is `log`. |
| Outbound provider abstraction | `MISSING` | No shared `OutboundMailProviderInterface`, Gmail adapter, or Microsoft Graph mail adapter exists. Batch 07 must define an eOffice Domain contract with an unavailable/default adapter and only enable configured providers. |
| Inbound provider abstraction | `MISSING` | No IMAP/Gmail/Microsoft mailbox feeder contract exists. Batch 08 owns normalized DTO/adapters. |
| Secret storage | `PARTIAL` | Schema stores `credential_secret_ref`, which is acceptable only as a reference; secret retrieval/provider configuration contract still needs implementation. |
| Delivery safety | `AVAILABLE` in schema, implementation `MISSING` | One outbox row per recipient, unique idempotency key, retry columns, correlation ID, and attachment map are present. Sending must occur only after commit. |

## Scheduler Impact

The canonical scheduler is `routes/console.php`. Scheduled commands use `withoutOverlapping()` and `onOneServer()`; configurable tasks use `when(...)`. Batch 08 should add one scheduler command that dispatches active mailboxes, while the job also takes a per-mailbox distributed lock. Do not perform provider I/O directly in the scheduler process.

Classification: convention `AVAILABLE`; eOffice command/job/schedule `MISSING`.

## OpenAPI Gap Matrix

| Concern | Classification | Required action |
|---|---|---|
| Generator/package | `AVAILABLE` | `core:module:docsapi EOffice --format=json --update` after each batch changes routes/requests/resources. |
| eOffice document | `MISSING` | `storage/api-docs/EOffice.openapi.json` does not exist. |
| Merged document | `PARTIAL` | `smartkampus.openapi.json` exists but has no eOffice paths; merge only after module generation succeeds. |
| Request schemas | `MISSING` | Must reflect allowlists, enums, lifecycle action payloads, prohibited fields, and multipart contracts. |
| Response schemas | `MISSING` | Must reflect Core envelope, pagination, safe relation projections, and composite document detail. |
| Authorization metadata | `MISSING` | Protected operations require bearer security plus generated `x-permission`; public verify must not. |
| Secret/internal field exclusion | `MISSING` | Explicitly verify absence of credential refs/values, storage keys/paths, token hashes, raw provider/Mongo payloads, and internal workflow graph. |

## Migration Impact

Live DDL verification:

- 31/31 discovered `eoffice_*` tables are present in `public`.
- 31/31 tables have primary keys and foreign-key relationships resolve to existing eOffice, `iam_users`, `m_unit_kerja`, `file`, and Workflow tables as appropriate.
- Required functions are present:
  - `fn_eoffice_reserve_document_number(uuid, integer, varchar)` returns `(document_number_id, formatted_number, sequence_number)`;
  - `fn_eoffice_finalize_document_number(uuid, integer)` returns the formatted number.
- The reserve function locks the document, is idempotent for reserved/finalized numbers, and increments `eoffice_number_counters` through `INSERT ... ON CONFLICT DO UPDATE`; it does not use `MAX(number)+1`.
- The finalize function locks the reserved ledger row and returns an existing finalized number idempotently.
- All eOffice business tables are empty except seven disposition-instruction seed rows.

Gap: no repository migration represents this schema and neither function appears in Laravel migration status. Because DDL is already applied, Batch 00 did not create or run a migration. Before deployment to another environment, obtain/freeze the authoritative final DDL and add a reviewed baseline migration that preserves exact PostgreSQL types, named constraints, partial unique indexes, functions, and dependency order. Do not infer or redesign the schema from generated models.

## Rollback Plan

Batch 00 changed documentation only, so rollback is deletion of this audit document.

Future module rollback contract:

1. disable eOffice routes/provider and stop eOffice workers/scheduler dispatch;
2. drain or quarantine eOffice jobs/outbox rows and revoke provider credentials outside the database;
3. rollback code, IAM route catalog/permission grants, OpenAPI, and menu registrations independently of data;
4. retain PostgreSQL eOffice data and Mongo event detail by default;
5. never drop eOffice tables/functions or physically delete files as an application rollback;
6. schema rollback requires a separately approved, backed-up, dependency-aware DBA operation because tables already exist outside Laravel migration history.

## Test Plan

| Layer | Required coverage |
|---|---|
| Architecture | Provider registration, route/controller action parity, thin-controller rules, repository bindings, no generic CRUD for mappings/ledgers/versions/outbox. |
| Model | Table/key types, UUID/integer behavior, casts, soft deletes, every required relationship, hidden/sensitive attributes. |
| Request/DTO | Success, validation, enum/date/range rules, duplicate code, prohibited system fields, filter/search/sort allowlists. |
| Permission/policy | Route catalog match, missing permission fail-closed, permission denied, entity denied, own/unit/child/institution scope, confidentiality. |
| Actions/services | Transaction rollback, lifecycle conflicts, idempotency, immutable versions, actor attribution, after-commit effects. |
| Workflow | Adapter registration, subject locking, submit/approve/reject mapping, duplicate transition, action allowlist and queue behavior. |
| File | Upload ownership, attach authorization, cross-unit denial, safe resource projection, delete/archive semantics. |
| Mongo | Correct collection/event schema, correlation propagation, secret masking, writer failure behavior. |
| Queue/Redis | After-commit dispatch, retry/failure, distributed lock contention/expiry, deterministic idempotency. |
| PostgreSQL | Constraint behavior, function signatures, reserve/finalize idempotency, concurrent number allocation, rollback behavior. |
| OpenAPI | Generation succeeds; path/request/resource/permission parity; no secret/internal fields. |
| Regression | Focused module suite each batch, then full suite/static analysis/formatting at Batch 09. |

## Conflict and Gap Register

| ID | Classification | Gap/conflict | Owning batch |
|---|---|---|---|
| EO-00-01 | `MISSING` | eOffice provider/module/routes/models/contracts do not exist. | 01 |
| EO-00-02 | `MISSING` | Runtime eOffice DDL has no repository migration lifecycle. | Deployment gate / earliest approved schema batch |
| EO-00-03 | `PARTIAL` | V4 Partner dry-run encounters missing related eOffice models. | 01 |
| EO-00-04 | `PARTIAL` | Shared File services lack a generic file-owner/attach-authorization contract. | 03 |
| EO-00-05 | `PARTIAL` | IAM has unit scope data and hierarchy but no canonical actor/unit/child-unit resolver. | 01/03 |
| EO-00-06 | `MISSING` | No `eoffice.document` Workflow adapter/template/action handlers. | 04 |
| EO-00-07 | `PARTIAL` | Workflow action registry exists but currently has no registered handlers. | 04/05–08 |
| EO-00-08 | `MISSING` | No eOffice IAM route/permission records or role grants. | 01 onward |
| EO-00-09 | `MISSING` | No eOffice OpenAPI contract. | 01 onward |
| EO-00-10 | `MISSING` | No outbound/inbound email provider abstractions. | 07/08 |
| EO-00-11 | `PARTIAL` | `notification_events` is configured but lacks a standard shared writer method. | 04/09 as needed |
| EO-00-12 | `MISSING` | No eOffice queue jobs, scheduler command, or lock keys. | 02/07/08 |

## Batch 00 Execution Report

### Batch Result

**COMPLETED** — every fundamental contract is known. Partial/missing eOffice adapters are explicitly assigned to later batches and do not represent an unknown dependency.

### Existing Structure Reused

Core HTTP envelope/controller/resource conventions, V4 generators, module provider pattern, Workflow engine/registries, Shared File services/table, IAM permission/policy/scope infrastructure, IAM Mongo writers, Redis queue/cache/locks, scheduler conventions, and OpenAPI generator.

### Files Created

- `docs/audit/eoffice-backend-audit.md`

### Files Modified

- None.

### Generated Files

- None. The V4 command was run with `--dry-run` only.

### Generated Files Customized

- None.

### Database Changes

- None. Database access was read-only.

### Endpoint Changes

- None.

### Permission / Policy Changes

- None; future matrix documented above.

### Workflow Changes

- None; integration contract frozen above.

### MongoDB Impact

- None; shared writer/event matrix documented above.

### Redis / Queue / Scheduler Impact

- None; future effects documented above.

### S3 / File Impact

- None; Shared File reuse and authorization gap documented above.

### Integration Impact

- None; email/provider gaps documented above.

### OpenAPI Changes

- None; generator and gap matrix documented above.

### Tests Added

- None, as required for an audit-only batch.

### Commands Executed

- Repository inspection with `rg`, `find`, and targeted file reads.
- `skills/backend-builder/scripts/inspect-backend-target.sh --check-generators`
- `skills/backend-builder/scripts/inspect-backend-target.sh EOffice eoffice_partners Master/Partner partners`
- `podman exec superapps-kampus php artisan about --only=environment,cache,drivers`
- Read-only PostgreSQL metadata queries through Artisan Tinker for eOffice tables, columns, constraints, indexes, FKs, functions, row counts, IAM route entries, and Workflow templates.
- `podman exec superapps-kampus php artisan migrate:status --no-ansi`
- `podman exec superapps-kampus php artisan route:list --path=eoffice --json`
- `podman exec superapps-kampus php artisan core:module:scaffoldv4 EOffice --table=eoffice_partners --folder=Master/Partner --route=partners --mode=create-new --action=index,show,store,update,destroy --bulk=0 --interactive=0 --dry-run`

### Verification Result

- Backend structure, generator, registration, Workflow, File/S3, IAM/unit, Mongo, Redis/queue/scheduler, OpenAPI, permission, and policy conventions are mapped.
- Live PostgreSQL contains all 31 discovered eOffice tables and both required numbering functions.
- No eOffice application route, module, permission route entry, workflow template, or OpenAPI document exists yet, matching the pre-Batch-01 state.
- No business code, route, migration, permission, or existing-module behavior was changed.

### Known Gaps

EO-00-01 through EO-00-12 in the conflict and gap register.

### Deferred Items

All implementation is deferred to its owning Batch 01–09. A reproducible baseline migration requires the authoritative final DDL or a database schema dump reviewed against the live objects before deployment to a fresh environment.

### Recommended Next Batch

Proceed to **Batch 01 — Module Foundation, Models & Master Configuration**, closing EO-00-01, EO-00-03, the Batch-01 portion of EO-00-05, EO-00-08, and EO-00-09 before Batch 02.
