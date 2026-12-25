# LMS Lecturer Read Models — Batch 02 Evidence

## Outcome

Batch 02 is complete. The five PostgreSQL lecturer views that existed only in the runtime database are now source-controlled under the LMS Analytics migrations:

| View | Cardinality / purpose | Source status |
|---|---|---|
| `vw_lms_lecturer_classes` | One active lecturer IAM actor per offering, with academic context and class-card aggregates | AVAILABLE |
| `vw_lms_lecturer_grading_queue` | One assessment per active lecturer actor, with assignment and quiz grading counts | AVAILABLE |
| `vw_lms_course_participant_summary` | One non-deleted participant member per offering, enriched from IAM, KRS, student, biodata, progress, completion, and submissions | AVAILABLE |
| `vw_lms_lecturer_calendar` | Academic planning, activity availability/deadline, and announcement events per active lecturer actor | AVAILABLE |
| `vw_lms_course_workspace_summary` | One active lecturer actor per offering with workspace aggregates and next meeting/deadline | AVAILABLE |

Existing column names, order, and PostgreSQL types were retained so current database consumers remain compatible. The required normalized calendar `status` was appended additively (`planned`, `approved`, `draft`, `published`, or `expired`). No raw JSON/settings columns were added.

## Existing-first reconciliation

- Runtime inspection found all five views already existed despite `artisan db:table` not recognizing PostgreSQL views. Their `information_schema` columns and `pg_get_viewdef` definitions were frozen before migration changes.
- Lecturer projections now collapse multiple active teaching roles for the same IAM actor/offering using the existing role precedence `owner`, `instructor`, then `assistant`.
- Only active, non-deleted teaching membership is projected. Client-supplied lecturer identifiers are not part of the view contract.
- Academic lecturer flags use `lms_course_member.id_jadwal_kelas_dosen`, introduced in Batch 01, instead of inferring an unrelated teaching assignment through a broad IAM join.
- Participant academic identity uses the linked KRS enrollment first and falls back to the existing IAM-to-student mapping.
- Soft-deleted course, offering, membership, section, activity, submission, academic schedule, and identity rows are excluded at their relevant boundaries.

## Generator decision

`core:module:readmodel` was dry-run for every view after schema validation. Each run planned eleven artifacts, including a controller, route, policy, request, resource, API route registration, and provider update. A write run would therefore implement Batch 03 endpoint scope prematurely. Batch 02 intentionally writes only the PostgreSQL migration lifecycle; the reviewed generator baseline is deferred to the actor-scoped API batch.

No endpoint, permission, policy, API Resource, or OpenAPI operation changed in this batch.

## Performance evidence

`EXPLAIN (ANALYZE, BUFFERS)` used a real dev offering with 40 participants. Representative execution times were:

| Query | Execution time |
|---|---:|
| Lecturer classes by actor | 15.393 ms |
| Grading queue by actor/attention | 25.558 ms |
| Participant summary by offering, before query-shape fix | 104.061 ms |
| Participant summary by offering, after lateral aggregation | 3.943 ms |
| Lecturer calendar by actor/date range | 3.835 ms |
| Workspace summary by actor/offering | 0.418 ms |

The participant bottleneck came from aggregating every participant before the offering predicate. Moving progress and assignment aggregates to per-member lateral queries removed the full 6,473-member aggregation. Existing partial/compound indexes support actor membership, offering sections, section activities, submissions, quiz attempts, and academic planning joins; no new index was justified.

## Migration and rollback

The migrations were applied as runtime batch 61. Rollback and reapply were both executed successfully with the nested Analytics path, in dependency-safe reverse order:

```text
workspace summary
calendar
participant summary
grading queue
lecturer classes
```

Rollback removes the five Batch 02 views; reapply recreates them in dependency order. No materialized view, table, enum, queue, Redis, MongoDB, S3, audit mutation, or data backfill was introduced.

## Test evidence

`LmsLecturerReadModelTest` uses transaction-scoped fixtures and covers:

- offering with no participants;
- multiple participants;
- team teaching plus duplicate-role actor deduplication;
- deleted membership/activity exclusion;
- draft and published activities;
- pending assignment submission grading;
- pending quiz grading;
- past and future calendar events;
- normalized draft/published/expired calendar status and announcement publish/expiry interval;
- workspace and class actor/offering uniqueness.

Focused result: 2 tests, 30 assertions passed. The final actor-scope/read-model gate passed 9 tests / 76 assertions, including the data-backed instructor projection. The combined read-model/question/quiz/unit run also passed 19 tests / 164 assertions.

One pre-existing full-suite failure remains outside Batch 02: `LmsCourseContentContractTest` expects an unquoted SQL fragment while Laravel emits quoted identifiers. The query contains the intended predicate, and no content visibility source was changed in this batch.

## Stop condition

Batch 02 stops at database read models. Lecturer controllers, query catalogs, request filters, resources, permissions, policies, routes, OpenAPI, and endpoint tests belong to Batch 03 and were not generated here.

## Requirement completion matrix

| Requirement | Authoritative evidence | Result |
|---|---|---|
| Five named read models exist and are source-controlled | Five `2026_08_13_08000*` LMS Analytics migrations; runtime migration ledger batch 61 | PASS |
| Classes are one row per lecturer IAM actor + offering | Runtime grouped duplicate check returned `0`; team-teaching fixture includes two roles for one actor | PASS |
| Classes expose course, academic context, counts, pending grading, and next due | Runtime `information_schema` minimum-column check returned no missing columns | PASS |
| Grading queue combines assignments and manually graded quiz attempts without assessment duplication | Assignment/quiz fixture plus grouped runtime duplicate check returned `0` | PASS |
| Participant summary enriches IAM, KRS/student/biodata, progress/completion/submissions without per-row HTTP | View SQL uses PostgreSQL joins/lateral aggregates only; participant duplicate check returned `0` | PASS |
| Calendar combines academic planning, activity availability/due, and announcement publish/expiry with normalized status | Calendar migration and fixture assertions for `published`, `draft`, and `expired`; runtime required-column check | PASS |
| Workspace summary is one actor + offering row with counts, next due/meeting, and announcement summary | Runtime grouped duplicate check returned `0`; required-column check returned no missing columns | PASS |
| Soft deletes and draft/published semantics are respected | Transactional fixture and source predicates | PASS |
| Performance is measured and indexes are evidence-driven | `EXPLAIN (ANALYZE, BUFFERS)` evidence above; participant query reduced to 3.943 ms; no unsupported index added | PASS |
| Generator is reviewed without starting Batch 03 | Five `core:module:readmodel --dry-run` reviews; write surface documented as eleven API artifacts per view | PASS |
| No materialized view or new calendar table | Migration source and runtime catalog | PASS |
