# Backend quality checklist

## Contract

- Correct CRUD, partial CRUD, workflow, or read-model classification.
- Route, operation, request schema, response envelope, pagination, and status codes agree.
- Search aliases, filters, sortable keys, relation fields, bulk payloads, and action responses are documented.
- OpenAPI regenerated after the final route/request/resource changes.

## Architecture and data

- Controller remains thin.
- Query complexity is in query/repository layers; mutation logic is in actions/services.
- Transactions cover atomic mutations and side effects occur after commit.
- Relation loading avoids N+1 and resource mapping avoids raw object leakage.
- PostgreSQL constraints/indexes support uniqueness, filters, joins, and deterministic pagination.
- Mapping/workflow tables use domain operations instead of accidental generic CRUD.

## Search, filter, and sort

- Every client key is allowlisted by generated catalog/request/query patterns.
- No raw request column, relation, direction, or SQL expression reaches the query builder.
- Text/exact/range/date/boolean/array semantics are validated and tested.
- Relation search/sort has verified Core-applier or explicit repository support.
- Default sort is deterministic.

## Security and operations

- Route permission and record/scope authorization are both enforced where applicable.
- Sensitive fields are absent from resources, logs, audit, errors, and OpenAPI examples.
- Important mutations emit audit/security events with request/correlation context.
- Bulk or retryable operations define duplicate, conflict, idempotency, and partial-failure behavior.
- Migration rollback and deployment order are safe.

## Verification

- Review diff after dry run, generation, customization, and OpenAPI regeneration.
- Run PHP lint for changed files.
- Run focused unit, feature, policy, validation, authorization, lifecycle, and audit tests.
- Run generator tests if command, metadata factory, renderer, or templates changed.
- Inspect affected routes and run IAM route-permission validation.
- Run `git diff --check` only over the task scope when unrelated dirty files exist.
- Report commands that could not run and the concrete environment blocker.
