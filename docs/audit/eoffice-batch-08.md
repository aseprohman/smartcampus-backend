# EOffice Batch 08 — Automatic Inbound Email Feeder and Rule Engine

## Batch Result

Complete. Mailbox CRUD/test/sync, incremental provider checkpoints, deduplication, distributed locking, safe rule automation, recoverable failures, attachment ingestion, scheduling, and operational events pass the Batch 08 gate.

## Existing Structure Reused

- Generator V4 CRUD conventions, canonical DDL-backed Eloquent models, Shared File upload service/category, document aggregate/register lifecycle, IAM unit resolver, Redis/Horizon, scheduler conventions, and IAM Mongo writers.

## Files Created

- Generated mailbox CRUD application/domain/presentation slice.
- Inbound provider contract, normalized message/batch DTOs, provider registry, condition evaluator, action executor, and rule engine.
- Mailbox synchronization service, after-commit unique job, operational Mongo logger, mailbox operation endpoints, inbound message endpoints/resources/requests, and `EOfficeBatch08Test.php`.

## Files Modified

- EOffice provider, route aggregator, canonical inbound models, seeder, `config/eoffice.php`, Horizon configuration, scheduler, and OpenAPI document.

## Generated Files

- `core:module:scaffoldv4` generated the mailbox CRUD baseline.

## Generated Files Customized

- Removed the generated migration and duplicate mailbox model; all generated layers reference the canonical existing inbound model.
- Added semantic permissions, authenticated actor attribution, safe credential-reference validation, recursive configuration secret rejection/redaction, operation routes, and strict request/resource contracts.

## Database Changes

- No migration or DDL change was retained.
- Existing mailbox/state/message/file/rule tables are used. The existing unique `(mailbox_id, provider_message_id)` and `(mailbox_id, folder)` constraints remain the final dedup/checkpoint guards.
- Provider cursor, UID validity/last UID, and safe provider state advance only in the same transaction that persists normalized messages and file links.

## Endpoint Changes

- Added mailbox CRUD plus `POST .../{id}/test` and `POST .../{id}/sync`.
- Added inbound list/detail plus register, ignore, and retry-rules operations.

## Permission / Policy Changes

- Added `Mailbox` and `Inbound` features.
- Routes use `eoffice.mailbox.view/manage` and `eoffice.inbound.view/manage`.
- Inbound reads/actions are constrained to system actors, the creating actor, or the mailbox owner unit.

## Workflow Changes

- Explicit `auto_register=true` rules can create and register incoming documents through `DocumentAggregateService`.
- Failed automation leaves the normalized inbound message in `failed` with a generic recoverable marker; retry-rules/manual register remain available.

## MongoDB Impact

- Integration events cover inbound fetch/provider result and cursor advancement.
- Job events cover mailbox sync start/success/failure.
- Diagnostic events cover provider/persistence, rule, and attachment failures.
- Events use `module=eoffice`, event/correlation IDs, entity, status, and timestamps; sensitive metadata keys are recursively redacted.

## Redis / Queue / Scheduler Impact

- Per-mailbox cache locks prevent concurrent sync.
- Added unique, after-commit `SyncEofficeMailboxJob` on `eoffice-inbound`, plus a dedicated Horizon supervisor.
- Scheduler dispatches active mailboxes every five minutes with `withoutOverlapping()` and `onOneServer()`.

## S3 / File Impact

- Normalized attachments are uploaded through `SharedFileUploadService` into the existing `eoffice_attachment` category; API resources expose file IDs/roles and never internal paths or storage keys.

## Integration Impact

- `InboundMailboxProviderInterface` isolates IMAP/Gmail/Microsoft 365/other adapters behind normalized DTOs.
- Providers remain fail-closed until deployment-specific adapters and secret-manager resolution are registered; credentials are stored only as `secret://`/`vault://` references.

## OpenAPI Changes

- Strict request/resource validation passed. EOffice OpenAPI now contains 101 operations.

## Tests Added

- Secret-reference-only mailbox CRUD, safe mailbox output, provider test, and after-commit sync dispatch.
- Incremental cursor, IMAP UID state, deduplication, attachments, checkpoint transaction, provider timeout, generic errors, and concurrent lock.
- Rule whitelist, priority, stop-processing, explicit auto-register, failed automation recovery, and retry-rules.

## Commands Executed

- V4 scaffold dry-run/write, PostgreSQL schema/constraint inspection, PHP lint, route/scheduler inspection, Pint, EOffice seeder, IAM route/permission sync, strict OpenAPI dry-run/write, focused and split cumulative tests.

## Verification Result

- Batch 08: **5 passed, 35 assertions**.
- Cumulative Batch 01–08 plus selected IAM architecture/security guards: **46 passed, 909 assertions** (verified in split runs because the combined console output stopped after Batch 06).
- IAM registry: **100 protected EOffice routes** synchronized.
- OpenAPI: **101 operations**.
- Scheduler registration: pass; no EOffice migration remains.

## Known Gaps

- IMAP/Gmail/Microsoft 365 network adapters and concrete secret-manager clients are deployment-specific and intentionally not implicitly enabled. The contract, state semantics, lock, normalized persistence, and fake-provider integration are complete and tested.
- The global IAM permission sync continues to report 29 repository-wide unmapped routes outside this batch's EOffice scope.

## Deferred Items

- Dashboard, final inbox categories, delivery monitoring, archive/search read models, available actions, performance plans, and production hardening are owned by Batch 09.

## Recommended Next Batch

Proceed to **Batch 09 — Read Models, Dashboard, Search, and Production Hardening**.
