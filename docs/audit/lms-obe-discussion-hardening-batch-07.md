# LMS Lecturer Workspace — Batch 07 OBE, Discussion, OpenAPI, and Production Hardening

## OBE ownership and projection

Academic OBE remains authoritative. The actual database contains `obe_cpl`, `obe_cpmk`, `obe_sub_cpmk`, their mapping tables, and student result tables. LMS already contained 19 `obe_cpl` and 57 `obe_cpmk` projection rows; therefore no parallel sync service was introduced. No duplicate active `(framework, source_type, source_id)` projection was found.

Migration `2026_08_13_110000_enforce_learning_outcome_projection_uniqueness` adds a partial unique index for non-null, non-deleted projection references. It was applied as migration batch 64. Client requests can no longer set `source_type` or `source_id`, and the learning-outcome policy prevents update/delete of `obe_cpl`, `obe_cpmk`, and `obe_sub_cpmk` projections. Custom LMS outcomes remain editable under the existing policy.

## Outcome endpoints

- `GET /api/lms/outcome/framework/{outcomeFrameworkId}/tree`
- `GET /api/lms/outcome/course-offering/{offeringId}/activity-matrix`

Both use existing `lms.monitoring.outcome_results` permission. Framework tree also uses the existing framework view policy. Activity matrix derives scope from the authenticated lecturer membership and returns activity, mappings, contribution, measurement type, and coverage.

The tree is built from one bounded PostgreSQL query. Activity matrix profiling used the actual offering filter indexes: `idx_lms_section_offering_sequence`, `uq_lms_activity_section_sequence_active`, and `uq_lms_activity_outcome`; execution was 0.252 ms with no disk reads in the sampled plan.

Participant outcome matrix is deferred. Current cardinality is 6 outcome-result rows for 6,473 participant memberships and 3,640 activity mappings. A matrix endpoint now would expose a misleading mostly-empty projection before the academic/LMS outcome-result semantics and grading population lifecycle are finalized. No materialized view or cache was added without that profiling justification.

## Discussion and Chat boundary

PostgreSQL remains owner of `lms_discussion` and its activity/rule/reference data. MongoDB Chat remains owner of conversations, participants, messages, and cursors. No LMS message table, Mongo query, Redis cache, or LMS-specific log collection was added.

The existing Chat public Application contract supports conversation lookup and owner authorization. LMS discussion creation now requires `conversation_id`, validates both the lecturer's activity/offering scope and that the Chat conversation exists with the authenticated actor as owner before writing PostgreSQL, and audits `lms.discussion.created`. Update/delete re-authorize the current activity offering, lock the PostgreSQL row, and emit `lms.discussion.updated` / `lms.discussion.deleted`. The Chat binding is immutable through the update request. This prevents arbitrary/orphan references, conversation substitution, and cross-offering discussion mutation.

Automatic forum creation in the LMS transaction is deferred: the existing non-null PostgreSQL reference and MongoDB action do not provide a transactional outbox/compensation contract. Creating Mongo first could leave a Chat orphan; creating PostgreSQL first cannot satisfy the non-null reference. The safe current flow is Chat forum creation followed by validated LMS binding. A future Chat-owned idempotent ensure-by-external-reference/outbox contract can close this gap.

## OpenAPI and hardening

The canonical LMS OpenAPI generator was dry-run and executed after final routes/resources. All lecturer, workspace, assignment, quiz, gradebook, and Outcome endpoints required by Batches 03–07 are present. Batch 07 resources are `OutcomeFrameworkTreeResource` and `OutcomeActivityMatrixResource`; both use explicit closed schemas. The recursive outcome node reference is a valid OpenAPI 3.1 JSON pointer under the component-local `$defs`. Quiz aggregate, attempt summary, grading workspace, and instructor gradebook schemas are also explicit and reject unspecified response properties.

The generator still reports legacy FormRequest detection gaps for pre-existing delete/status routes and generic responses for two question export/template reads. These are documented existing gaps; no fake request/resource contracts were added.

No Redis caching was introduced because the sampled query is already index-backed and fast. No S3, queue, or frontend changes were made.

## Rollback

- Roll back the Batch 07 migration to drop only `uq_lms_learning_outcome_projection_active`.
- Revert the two read routes/resources/query without changing OBE source data.
- Revert discussion validation only together with an alternative Chat reference integrity mechanism; existing valid conversation bindings are preserved.
- OpenAPI is regenerated from routes and resources after rollback.

## Tests

- Batch 07 targeted suite: **5 passed, 42 assertions**. It covers permission/resource routes, closed response schemas, bounded tree/matrix output, OBE mutation protection, immutable Chat Application binding, activity/offering scope on discussion mutations, audit calls, and migration rollback shape.
- Combined Batch 06–07 targeted suite: **13 passed, 165 assertions**.
- LMS feature suite: **70 passed, 1,565 assertions**. Batch 01–07 tests are green. The PostgreSQL quoted-identifier assertion in `LmsCourseContentContractTest` was normalized to the actual grammar output; production behavior was not changed.
- Repository-wide suite is not green independently of Batch 07. It reported pre-existing/non-Batch-07 failures in OBE RPS, OpenAPI extractor, and PMB request unit tests, then exited 2 when the PHP process ended prematurely in `GenerateModuleDocsApiCommandTest::test_command_supports_merged_output_for_all_modules`.
- Pint passed for the final Batch 06–07 touched PHP set. `git diff --check`, generated LMS OpenAPI 3.1 schema assertions, all 265 LMS routes, and migration status passed. Snapshot binding migration is applied in batch 63; outcome projection uniqueness is applied in batch 64.
- Read-path plans remain index-backed in the sampled database: grade-item lookup 0.054 ms, participant lookup 0.204 ms, and quiz-attempt status lookup 0.038 ms, all with no sampled disk reads. No Redis cache is justified by these profiles.
- Global route-permission validation still reports 13 existing IAM/OAuth/auth routes outside LMS without permission middleware. Every Batch 06–07 endpoint carries its discovered LMS permission and `403` contract.
