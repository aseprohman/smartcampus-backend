# EOffice Batch 07 — Outbound Email, Delivery Outbox, and Automated Reply

## Batch Result

Complete. Email-template lifecycle, transactional per-recipient outbox, after-commit Redis jobs, provider isolation, retry, and idempotency gates pass.

## Existing Structure Reused

- Generator V4 CRUD conventions, EOffice immutable document versions/recipient snapshots, Shared File ownership, Redis/Horizon, generic Workflow Engine, and shared Mongo audit/integration/job writers.

## Files Created

- Generated email-template CRUD application/domain/presentation slice.
- Email-template version lifecycle service, requests, resource, controller, and routes.
- Outbound provider contract/result/registry and configured Laravel SMTP adapter.
- Queue delivery action/service, outbox processing service, `SendEofficeDocumentEmailJob`, send endpoint/resource, and `config/eoffice.php`.
- `EOfficeBatch07Test.php`.

## Files Modified

- EOffice route aggregator, provider, seeder, workflow handler, delivery/template models, Horizon worker configuration, and OpenAPI.

## Generated Files

- `core:module:scaffoldv4` generated the email-template CRUD baseline.

## Generated Files Customized

- Removed the generated migration and duplicate model; generated layers reference the canonical existing delivery model.
- CRUD actor attribution, FormRequest coverage, system-field protection, semantic permissions, and published-template mutation guards were added.

## Database Changes

- No migration/DDL change was retained.
- One outbox row is created per email recipient inside the document transaction, with deterministic UUIDv5 idempotency and immutable subject/body snapshots.
- Retry state uses existing attempts/max-attempts/next-retry columns.

## Endpoint Changes

- Added email-template CRUD and version create/list/update/publish/retire/clone endpoints.
- Added `POST /api/eoffice/documents/{document}/send`.

## Permission / Policy Changes

- Added the `Delivery` feature.
- Template endpoints use `eoffice.email-template.view/manage`; send uses `eoffice.delivery.send`.
- Existing document/unit and attachment authorization remains authoritative.

## Workflow Changes

- Generic Workflow Engine `send_email` now queues delivery through `QueueDocumentDeliveryService`.
- Automated replies remain drafts and must pass the existing approval/sign/send lifecycle; creation never auto-sends.

## MongoDB Impact

- Template and delivery queue mutations emit audit events.
- Provider attempts/results emit sanitized integration events; job start/success/failure emit job events.
- Raw provider exception messages and secrets are not stored or logged.

## Redis / Queue / Scheduler Impact

- Added Redis queue `eoffice-delivery`, an after-commit queued job, and a dedicated Horizon supervisor.
- Jobs claim rows under PostgreSQL row locks, retry with backoff, and stop at max attempts.

## S3 / File Impact

- Only files already authorized and attached through Shared File are copied to per-outbox attachment rows.
- SMTP resolves bytes through the configured local/S3 disk only inside the provider adapter.

## Integration Impact

- `OutboundMailProviderInterface` supports configured adapters; SMTP is registered only when configured. Gmail/Microsoft provider codes fail closed unless an adapter is installed.

## OpenAPI Changes

- Strict FormRequest/resource generation passed; EOffice OpenAPI contains 89 operations.

## Tests Added

- Draft/publish/retire/clone and published immutability.
- Safe template variables and unknown-variable rejection.
- Multiple to/cc/bcc recipients, one row per recipient, attachment snapshots, duplicate-send idempotency, and after-commit job marker.
- Atomic job claim, success, provider failure, retry, max attempts, sanitized error persistence, rollback, integration/job events, and no provider call on rollback.

## Commands Executed

- V4 scaffold dry-run/write, schema introspection, Pint, route boot, EOffice seeder, IAM route/permission sync, strict OpenAPI dry-run/write, focused and cumulative tests.

## Verification Result

- Batch 07: **4 passed, 64 assertions**.
- Cumulative EOffice plus architecture/security guards: **41 passed, 874 assertions**.
- IAM registry: **88 protected EOffice routes** synchronized.
- OpenAPI: **89 operations**, including public verification.
- Scoped `git diff --check`: pass; no EOffice migration remains.

## Known Gaps

- Global IAM validator retains the documented 13 unrelated IAM OAuth/self-service findings.
- Gmail API and Microsoft Graph adapters require deployment-specific credentials/configuration and therefore remain fail-closed rather than being implicitly enabled.

## Deferred Items

- Inbound mailbox feeder/rules are owned by Batch 08.
- Delivery monitoring/read models and final hardening are owned by Batch 09.

## Recommended Next Batch

Proceed to **Batch 08 — Automatic Inbound Email Feeder and Rule Engine**.
