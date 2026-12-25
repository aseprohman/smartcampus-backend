# EOffice Batch 04 — Disposition, Inbox, and Workflow

## Delivered

- Disposition creation supports user/unit recipients, up to 50 parallel items, child dispositions, due dates, and priority.
- Explicit lifecycle endpoints and actions implement `sent → read → accepted → in_progress → completed`, plus return and sender-only cancel. Duplicate/invalid transitions and terminal mutations return conflicts.
- Recipient scope accepts the exact user or the actor's mapped work unit; document owner scope remains enforced and child forwarding cannot escape the parent recipient boundary.
- `/api/eoffice/inbox` composes unread/active/overdue dispositions, pending generic workflow approver assignments, and actor/unit document tasks.
- `EOfficeWorkflowService` submits documents through the shared `WorkflowEngine` using `subject_type=eoffice.document`; no EOffice-specific approval engine was introduced.
- `EOfficeDocumentWorkflowAdapter` maps submission to `in_review`, approval to `approved`, and rejection to `revision_required` using states allowed by the PostgreSQL constraint.
- Workflow subject/action registries expose the eOffice adapter and the requested extension codes. Stage-dependent downstream handlers fail closed until their owning batch enables them; `notify_unit` and `create_reply_document` are implemented.
- Mongo events use the existing IAM writer for disposition and workflow lifecycle events.
- Eleven new protected routes are mapped to `EOffice.Disposition`, `EOffice.Inbox`, and `EOffice.Workflow` features.

## Verification

- Batch 04: 4 tests passed, 88 assertions.
- Cumulative EOffice plus relevant architecture guards: 25 tests passed, 575 assertions.
- IAM registry: 58 EOffice routes, 58 feature mappings, 58 permission bindings.
- Strict OpenAPI generation passed and contains 58 operations.
- No EOffice migration is retained; the supplied PostgreSQL DDL remains authoritative.
