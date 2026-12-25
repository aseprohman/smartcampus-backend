# LMS Lecturer Workspace — Batch 06 Quiz Versioning, Grading, and Gradebook

## Scope and existing-first decisions

Batch 06 extends the existing quiz workspace, version snapshot tables, learner attempt workflow, grading workflow, and instructor gradebook. It does not add a parallel quiz or gradebook module. PostgreSQL was inspected before implementation and remained the source of truth.

The canonical action/read-model generators were reviewed with `--dry-run`. The action generator could not safely target `lms_quiz` because that table has no lifecycle status column. The generic grade-item read-model output would have duplicated the existing composite instructor gradebook. Consequently, the narrow generated aggregate wrappers were customized and the existing workspace/query surfaces were extended.

## Database impact

- Existing `lms_quiz_version`, `lms_quiz_question_snapshot`, and `lms_quiz_option_snapshot` remain the immutable publication representation.
- Publication locks the quiz row, allocates the next version, and snapshots the current ordered question and option mappings.
- Attempts are bound to `id_lms_quiz_version`; answers are bound to `id_lms_quiz_question_snapshot`.
- Migration `2026_08_13_100000_enforce_quiz_snapshot_bindings` rejects unresolved historical rows before setting both bindings `NOT NULL`.
- Pre-migration inspection found zero attempts without a version and zero answers without a question snapshot. Migration batch 63 was applied, and both columns report `is_nullable = NO`.
- Rollback drops only the two `NOT NULL` constraints. It does not delete versions, snapshots, attempts, answers, grades, or audit history.

## Aggregate and lifecycle behavior

- Quiz creation is one transaction covering activity, quiz configuration, selected questions, grade item, and outcome mappings.
- Aggregate updates are draft-only and replace only current quiz mappings. Snapshot tables are never updated by the builder.
- Availability order, historical `max_attempts`, and total grade-item weight are validated before commit.
- A published quiz may return to draft even when historical attempts exist because those attempts remain version-bound. Publishing again creates V2 rather than modifying V1.
- Concurrent/repeated attempt start is serialized by the existing PostgreSQL advisory lock and returns the existing active attempt instead of allocating duplicates.
- Selected option answers are persisted using snapshot option IDs; legacy source-option IDs are normalized while their source mapping still exists.

## API contract

| Method | Path | Existing permission | Scope |
|---|---|---|---|
| POST | `/api/lms/learning/sections/{sectionId}/quiz` | `lms.assessment.quiz.store` | section offering membership |
| GET | `/api/lms/assessment/quiz/{quizId}/builder` | `lms.assessment.quiz.show` | quiz offering membership |
| PUT | `/api/lms/assessment/quiz/{quizId}/aggregate` | `lms.assessment.quiz.update` | quiz offering membership |
| GET | `/api/lms/assessment/quizzes/{quizId}/attempt-summary` | `lms.assessment.quiz_attempt.index` | quiz offering membership |
| GET | `/api/lms/assessment/quiz-attempts/{attemptId}/grading-workspace` | `lms.assessment.quiz_attempt.show` | attempt offering membership |
| GET | `/api/lms/assessment/course-offerings/{offeringId}/gradebook` | `lms.instructor.gradebook` | offering membership |

The builder returns activity/section context, ordered questions, question summary, total score, grade item, outcomes, latest version, and publication readiness. The grading workspace renders the attempt's snapshot version, snapshot questions/options, participant identity, maximum score, feedback, and explicit automatic/manual grading mode. The gradebook keeps its existing contract and adds stable aliases `course_member_id`, `nim`, `nama`, plus `total_weight`, `unpublished_item_count`, and `ungraded_cell_count`.

## Authorization and audit

- Scope derives only from the authenticated IAM actor through `LmsTeachingAccessService` / `LecturerOfferingScope`.
- No lecturer or actor ownership identifier is accepted from the client.
- Existing permission middleware is retained on every endpoint.
- Grade item publish/unpublish now resolves and authorizes its offering.
- Grade, quiz-attempt, and submission workflow transitions validate teaching scope. Grade mutations also require the grade item and course member to belong to the same offering.
- Aggregate create/update, publish/unpublish, answer grading, attempt finalization, and grade transitions use the existing IAM audit logger. Controllers contain no audit orchestration.
- The pre-existing grade-item CRUD now uses the same actor offering scope: list queries are constrained to taught offerings, entity policy checks resolve the grade item's offering, and create/update/delete actions re-authorize the authenticated actor.
- Grade-item mutation locks the offering aggregate, validates activity/offering consistency, rejects total weight above 100%, preserves relation/scale fields once grades exist, and prevents deletion of an item with historical grades. Create/update/delete are recorded through the existing IAM audit logger.

## OpenAPI

The canonical `core:module:docsapi LMS` generator was dry-run and then executed after routes, requests, and resources were finalized. `storage/api-docs/LMS.openapi.json` contains all six endpoints, their existing permissions, `403` responses, and the `QuizAggregateResource`, `QuizAttemptSummaryResource`, `QuizGradingWorkspaceResource`, and `InstructorGradebookResource` schemas.

The strict dry-run still reports legacy request/resource detection gaps outside the new Batch 06 endpoints. These are pre-existing module-wide documentation gaps and are deferred to the production-hardening scope rather than patched with invented contracts.

## Verification evidence

- Route registration: 265 LMS routes loaded; all six Batch 06 routes present.
- Batch 06 feature/integration suite: **8 passed, 123 assertions** after final formatting and OpenAPI generation.
- Combined Batch 06–07 targeted suite: **13 passed, 165 assertions**.
- Full LMS feature suite: **70 passed, 1,565 assertions**.
- V1/V2 regression publishes V1, starts an attempt, edits the current question source, publishes V2, and verifies the old attempt still renders V1 while the current version contains V2.
- Repeated start returns the same active attempt.
- Actor without teaching membership receives `403`; instructor membership can read the builder.
- Essay attempt reports manual grading pending and snapshot maximum score.
- Generic grade-item regression covers actor-scoped index/detail/mutation, cross-offering activity rejection, total-weight rollback, and explicit gradebook invariants.
- Quiz workspace, instructor projection, LMS workflow, and Batch 05 assignment regression suites were run after the scope changes.

## Stop and rollback plan

If a historical attempt or answer cannot be bound during deployment, the migration stops before altering either column. If application rollback is required, run the migration down to restore nullable bindings, deploy the prior application revision, and retain all version/snapshot rows. Do not delete snapshot history or rewrite attempt version IDs.
