# LMS Lecturer API — Batch 03 Evidence

## Outcome

Batch 03 is complete. The Batch 02 PostgreSQL views are exposed through stable, authenticated, permission-protected, actor-scoped contracts:

| Endpoint | Source / composition | Existing permission reused |
|---|---|---|
| `GET /api/lms/lecturer/classes` | `vw_lms_lecturer_classes` | `lms.instructor.dashboard` |
| `GET /api/lms/lecturer/dashboard` | lecturer classes, grading queue, calendar, and existing `vw_lms_learner_risk` | `lms.instructor.dashboard` |
| `GET /api/lms/lecturer/grading-queue` | `vw_lms_lecturer_grading_queue` | `lms.instructor.grading_queue` |
| `GET /api/lms/lecturer/calendar` | `vw_lms_lecturer_calendar` | `lms.instructor.dashboard` |
| `GET /api/lms/learning/course-offering/{offeringId}/participants` | `vw_lms_course_participant_summary` plus existing learner-risk view | `lms.instructor.monitoring` |
| `GET /api/lms/learning/course-offering/{courseOfferingId}/workspace` | existing workspace enriched from `vw_lms_course_workspace_summary` | `lms.learning.course_offering.workspace` |

No frontend, PostgreSQL schema, MongoDB/Chat integration, Redis/cache, queue/job, S3/file contract, audit mutation, or permission code was added in this batch.

## Existing-first reconciliation

- The existing instructor endpoints remain backward compatible. The required lecturer workspace paths were added as a stable contract rather than repurposing existing response shapes.
- The existing offering workspace route/controller/query/resource was enriched; no parallel workspace endpoint was created.
- The authenticated IAM actor is the only lecturer scope input. Requests do not accept `lecturer_user_id`, `actor_user_id`, or lecturer IAM identifiers.
- Classes, dashboard, grading, and calendar constrain the lecturer projection by the authenticated actor. Participants additionally authorize the concrete offering through the existing `LmsCourseOfferingPolicy` and reusable `LecturerOfferingScope`.
- Existing elevated operator/system access remains in the entity policy. Ordinary lecturers receive `403` for offerings outside active owner/instructor/assistant membership.
- Dashboard risk counts and risk items reuse `vw_lms_learner_risk`; no second risk algorithm was introduced.
- Participant labels expose the academic identity contract (`nim`, `nama`, `prodi`, `kelas`) and do not expose an internal actor ID as the display label.

## Generator and customization record

`core:module:readmodel` was run with `--dry-run` and reviewed for all four physical read-model sources. The narrow incremental writes used the shared `Instructor/LecturerWorkspace` controller, route, and policy baseline. The participant generator placeholder was immediately reconciled to the final parameterized offering route; no placeholder endpoint remains.

Generated request, resource, query, controller, route, policy, and catalog baselines that required business customization carry:

```text
Generated baseline; customized by backend-builder. Reconcile before regeneration.
```

Search and sort accept only public aliases declared in the relevant whitelist catalogs. Raw lecturer columns and arbitrary database columns are not accepted.

## Contract details

- Classes: search, offering status, delivery mode, academic-period alias, study program, pagination, and the required sort aliases.
- Dashboard: exact summary keys plus `upcoming_items`, `grading_queue`, `classes`, and `risks`.
- Participants: search, member status, risk band, progress bucket, missing submission, overdue, pagination, and academic identity.
- Calendar: required `from`/`to`, optional `offering_ids[]`, optional `event_type[]`, and pagination.
- Grading queue: offering, assessment type, pending/all status, attention flag, due range, search, pagination, and whitelisted sorts.
- Workspace: existing offering/course/academic context plus `actor_membership`, aggregate `counts`, `next_meeting`, and `next_due`.

All paginated contracts use the existing API envelope and pagination metadata. `X-Request-Id` is returned in the response header and `meta.correlation_id`.

## OpenAPI and authorization

The canonical `core:module:docsapi LMS --dry-run` was reviewed, followed by the write run. `storage/api-docs/LMS.openapi.json` now contains all five new paths and the enriched workspace schema. Query parameters, pagination, response Resources, relevant enums, bearer security, permission metadata, and `401/403/404/422` behavior are documented. The generator's reported missing FormRequest/Resource warnings belong to pre-existing unrelated LMS endpoints.

No permission migration or seeder addition was necessary: the IAM lecturer role already grants the four reused permission codes. Every added route remains behind `auth:api` and permission middleware.

## Test evidence

`LmsLecturerWorkspaceApiTest` covers:

- actor-scoped classes and exclusion of another lecturer's offering;
- pagination, filtering, and sort alias rejection;
- correlation ID header/envelope propagation;
- offering-level participant `403` and missing-offering `404`;
- participant academic identity and risk filters;
- dashboard summary counts and required collections;
- calendar range/offering/event filters;
- grading queue assessment and actor scope;
- enriched existing workspace fields;
- route permission and OpenAPI synchronization.

The final Batch 00–03 regression gate passed **23 tests / 988 assertions** after final catalog, formatting, and OpenAPI refinement. The focused API suite passed **4 tests / 87 assertions**. PHP Pint was run only against Batch 03 files.

## Rollback plan

Batch 03 has no database migration. Rollback is application-level and can be performed in dependency order:

1. Remove the `Instructor/LecturerWorkspace.php` include and generated lecturer API artifacts.
2. Revert the additive workspace summary attributes/resource fields.
3. Regenerate LMS OpenAPI.

Existing instructor endpoints, Batch 01 membership linkage, and Batch 02 views remain intact. If Batch 02 is also rolled back, remove Batch 03 consumers first, then roll back the five read-model views in the documented reverse order.

## Stop condition

Batch 03 stops at actor-scoped dashboard/classes/workspace/participants/calendar/grading-queue APIs. No learning-builder or academic-meeting mutation from Batch 04 was started.
