# EOffice Batch 06 — Archive, Signature, and Public Verification

## Batch Result

Complete. Archive lifecycle, provider-separated signature requests, and safe public verification pass the Batch 06 and cumulative gates.

## Existing Structure Reused

- Existing EOffice document aggregate/unit scope, immutable document versions, Shared File foreign keys, Workflow Engine action registry, IAM logging services, and supplied PostgreSQL tables.

## Files Created

- Archive service plus the five required archive actions.
- Signature provider contract/registry, signature service, and public verification service.
- Archive/signature requests, resources, thin controllers, protected routes, and public verification route.
- `EOfficeBatch06Test.php`.

## Files Modified

- EOffice route aggregator, service provider, feature seeder, Workflow Engine action handler, and two generated signature models whose timestamp settings were aligned with the DDL.
- EOffice OpenAPI document.

## Generated Files

- None in this batch.

## Generated Files Customized

- Existing `EofficeDocumentSignatures` and `EofficePublicVerifications` models now declare no `updated_at`, matching their PostgreSQL tables.

## Database Changes

- No migration or DDL change was created.
- Archive rows snapshot retention policy, final action, inactive date, and review date.
- Public verification stores only SHA-256 token hashes; the raw token is returned only by the internal issuance service.

## Endpoint Changes

- Added archive create/list/detail plus explicit inactive/review/transfer/destroy transitions.
- Added signature request list/create/cancel endpoints.
- Added throttled unauthenticated `GET /api/public/eoffice/verify/{token}`.

## Permission / Policy Changes

- Added `Archive` and `Signature` features.
- Protected routes use semantic archive view/manage/destroy and signature view/request/cancel permissions.
- Archive/signature reads and writes enforce the existing actor/document unit scope.

## Workflow Changes

- Generic Workflow Engine actions `archive_document` and `request_signature` are now enabled through the shared EOffice services.

## MongoDB Impact

- Archive, signature-request, signature-cancel, and verification-issuance events use the shared audit writer.
- Configured digital-provider requests/results use the shared integration event logger without provider payloads or secrets.

## Redis / Queue / Scheduler Impact

- None in this batch.

## S3 / File Impact

- Signature result records only Shared File IDs. Archive destruction is logical and does not physically delete a file.
- Public resources expose no file ID, storage key, or path.

## Integration Impact

- `DocumentSignatureProviderInterface` and registry separate `digital_provider` integrations from visual signatures.
- No local/custom cryptographic signature engine was introduced.

## OpenAPI Changes

- Strict request/resource generation passed.
- EOffice OpenAPI now contains 77 operations, including the public verification contract.

## Tests Added

- Archive retention snapshots and explicit lifecycle.
- Logical destruction retaining immutable document data.
- Visual/digital-provider separation, final-version binding, cancellation, and signed-version immutability.
- Valid checksum verification, token hashing, revoked/expired/unknown handling, and public data-leak guards.

## Commands Executed

- PostgreSQL schema/constraint inspection, Pint, route boot inspection, EOffice seeder, IAM route/permission sync, strict OpenAPI dry-run/write, focused and cumulative tests.

## Verification Result

- Batch 06: **4 passed, 51 assertions**.
- Cumulative EOffice plus relevant architecture/security guards: **37 passed, 774 assertions**.
- IAM registry synchronized **76 protected EOffice routes**; public verification remains outside permission middleware by design.
- OpenAPI: **77 operations**.
- Scoped `git diff --check`: pass.
- No EOffice migration remains.

## Known Gaps

- Global IAM validation retains the previously documented 13 unrelated IAM OAuth/self-service findings.
- Concrete digital signature adapters are intentionally available only when configured; the base registry fails closed.

## Deferred Items

- Delivery outbox/email providers are owned by Batch 07.
- Inbound feeder and production read models remain in Batches 08–09.

## Recommended Next Batch

Proceed to **Batch 07 — Outbound Email, Delivery Outbox, and Automated Reply**.
