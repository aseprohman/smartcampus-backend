# Library Phase 3 — Finance and Notification Boundaries

## Finance billing publication

Library never reads or writes Finance-owned tables. It calls
`LibraryFineBillingGateway::publish()` only after the fine assessment transaction
has committed. Every call carries the stable idempotency key
`library-fine:{fine_id}`. The result must contain a public `reference_type` and
`reference_id`; Library persists those fields in a short, locked transaction and
changes the fine from `outstanding` to `billed`.

The default adapter is `UnavailableLibraryFineBillingGateway`, because the current
Finance module does not expose a public external-billing contract. Deployments must
bind `LibraryFineBillingGateway` to a Finance-owned adapter before enabling
`LIBRARY_FINANCE_AUTO_PUBLISH=true`. The adapter must honor the supplied idempotency
key and must not require Library to know Finance table names.

Finance can synchronize settlement by dispatching the public
`FinanceBillingPaid(referenceType, referenceId, paidAt)` integration event. Library
locks the matching fine and idempotently changes `billed` to `paid`.

## Notifications

Notification delivery is queued. The current in-repository channel is the student
in-app inbox (`mahasiswa_notifications`) resolved through `iam_users_mapping`.
Users without a student mapping are intentionally skipped because no shared
notification gateway currently exists. The job does not send email or WhatsApp
directly; a future shared notification adapter can replace this delivery boundary.
