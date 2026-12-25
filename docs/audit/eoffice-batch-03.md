# EOffice Batch 03 — Core Document Aggregate

## Scope

Batch 03 implements the incoming, outgoing, and internal document aggregate on the PostgreSQL DDL that was already applied. No EOffice migration was retained.

## Delivered

- Eight protected endpoints under `/api/eoffice/documents` for list, draft creation, detail, draft update, incoming registration, reply creation, pending file upload, and authorized file preview.
- Exact list filter whitelist: search, direction, document type, status, priority, confidentiality, owner/origin unit, partner, document date range, and created date range.
- Atomic `CreateDocumentAction`: server-owned lifecycle fields, document-type defaults, published template selection, sender/recipient snapshots, revision 1, and authorized file links.
- Draft-only updates create a new immutable `eoffice_document_versions` row. Model update and delete guards reject historical version mutation.
- Incoming registration generates the registration number and actor/timestamp server-side.
- Reply creation maps the incoming sender to the outgoing recipient, sets `reply_to_document_id`, uses the active outgoing document type/defaults, and creates no delivery outbox.
- File bytes and storage remain owned by Shared File. Pending upload ownership is bound to the authenticated actor; cross-owner or reused files are rejected. Detail responses expose only safe metadata and a scoped eOffice preview URL—never `file_src`, `full_path`, storage disk, or S3 key.
- Creator/owner unit scope is enforced for list, detail, mutations, and preview. System actors retain the repository convention bypass.
- Mongo audit events use the existing IAM writer: `document.created`, `document.updated`, `document.registered`, `document.reply_created`, `document.file_attached`, and `document.file_removed`.
- `EOffice.Document` and `eoffice_attachment` are seeded idempotently. All eight routes are feature-mapped and permission-bound.

## Verification

- Batch 03 feature test: 5 passed, 67 assertions.
- Cumulative EOffice Batch 01–03 suite: 14 passed, 444 assertions.
- Relevant IAM controller/permission architecture guards: 7 passed, 10 assertions.
- Strict OpenAPI dry-run passed and `storage/api-docs/EOffice.openapi.json` was regenerated with 47 operations.
- IAM registry: 8 document routes, 8 feature mappings, 8 permission bindings.
- PHP syntax validation and Pint passed.

The global `iam:validate-route-permissions` command continues to report the same 13 pre-existing IAM OAuth/self-service routes without permission middleware. It reports no EOffice route.
