# EOffice Batch 05 — Numbering Engine and Document Finalization

## Batch Result

Complete. All Batch 05 acceptance criteria and the cumulative EOffice regression gate pass.

## Existing Structure Reused

- PostgreSQL functions `fn_eoffice_reserve_document_number` and `fn_eoffice_finalize_document_number` remain the canonical allocator/finalizer.
- Existing EOffice action/service/controller layers, actor unit resolver, generic Workflow Engine action registry, IAM feature registry, and Mongo audit writer were reused.
- The supplied PostgreSQL DDL remains authoritative.

## Files Created

- Generated numbering-scheme CRUD slice under the existing EOffice application, domain, infrastructure, and presentation layers.
- Numbering lifecycle service, reserve/finalize/void actions, HTTP requests, resource, controller, and routes.
- `NumberingSchemePatternRule` and `EOfficeBatch05Test.php`.

## Files Modified

- EOffice service provider, route aggregator, database seeder, and Workflow Engine action handler.
- EOffice OpenAPI document.

## Generated Files

- `core:module:scaffoldv4` generated the numbering-scheme CRUD baseline.

## Generated Files Customized

- Generated imports were aligned to the canonical existing `Infrastructure/Eloquent/Numbering/EofficeNumberingSchemes` model, avoiding a duplicate model.
- Requests enforce supported tokens, required `{{SEQ}}`, reset/scope enums, bounds, foreign keys, and prohibited system fields.
- Controller actor attribution uses the authenticated user and all mutations use FormRequests.
- Routes use semantic `eoffice.numbering-scheme.view/manage` permissions.

## Database Changes

- No migration was retained or executed.
- Allocation uses the supplied PostgreSQL function with row locking and atomic `ON CONFLICT ... last_number + 1` counter advancement; application code contains no `MAX(number)+1` allocator.
- Void retains the ledger and never decrements or rewinds a counter.

## Endpoint Changes

- Added five CRUD endpoints under `/api/eoffice/settings/numbering-schemes`.
- Added `POST /api/eoffice/documents/{document}/number/reserve`.
- Added `POST /api/eoffice/documents/{document}/number/finalize`.
- Added `POST /api/eoffice/documents/{document}/number/void`.

## Permission / Policy Changes

- Added the `Numbering` IAM feature.
- Bound scheme CRUD to `eoffice.numbering-scheme.view/manage`.
- Bound lifecycle endpoints to `eoffice.document.number.reserve/finalize/void` and retained document/unit authorization.

## Workflow Changes

- `allocate_document_number` and `finalize_document_number` now invoke `DocumentNumberingService` through the generic Workflow Engine action handler.
- Reservation requires an approved document or an approved generic workflow result; reserve and finalize are idempotent.

## MongoDB Impact

- Emits `document.number.reserved`, `document.number.finalized`, and `document.number.voided` through the shared EOffice audit writer.
- Void records its mandatory reason without persisting raw tokens or provider secrets.

## Redis / Queue / Scheduler Impact

- None in this batch. Concurrency safety is owned by PostgreSQL locks/functions, not a process-local or Redis counter.

## S3 / File Impact

- None. Numbering responses do not expose file paths, storage keys, or S3 metadata.

## Integration Impact

- The existing generic Workflow Engine can now allocate and finalize document numbers through registered EOffice handlers.

## OpenAPI Changes

- Strict generation passed with mutation FormRequest and response Resource checks.
- `storage/api-docs/EOffice.openapi.json` now contains 66 operations.

## Tests Added

- Scheme CRUD, token whitelist, reset/scope enums, and system-field spoof prevention.
- Reserve/finalize idempotency, mandatory-reason void, retained ledger/counter, and Mongo events.
- Monthly/yearly/never periods and institution/unit/document-type/custom scopes.
- Fifteen independent allocations against the same counter plus database-function source assertions for atomic allocation and absence of `MAX` allocation.

## Commands Executed

- Approved `core:module:scaffoldv4` dry-run/write for the numbering-scheme slice.
- Pint on the EOffice module and Batch 05 files.
- EOffice seeder, IAM route sync, permission sync, and route-permission validation.
- Strict OpenAPI dry-run/write.
- Batch 05 tests and cumulative EOffice/IAM architecture tests.

## Verification Result

- Batch 05: **4 passed, 90 assertions**.
- Cumulative EOffice plus relevant architecture guards: **33 passed, 693 assertions**.
- IAM registry: **66 EOffice routes**, all synchronized; no EOffice route is reported by the global validator.
- OpenAPI: valid OpenAPI 3.1 document with **66 operations**.
- Scoped `git diff --check`: pass.
- No generated EOffice migration remains.

## Known Gaps

- Global `iam:validate-route-permissions` still reports the same 13 pre-existing IAM OAuth/self-service routes; none belongs to EOffice.

## Deferred Items

- Archive, signature, and public verification are owned by Batch 06.
- Delivery, inbound feeder, dashboards, and production hardening remain in later batches.

## Recommended Next Batch

Proceed to **Batch 06 — Archive, Signature, and Public Verification**.
