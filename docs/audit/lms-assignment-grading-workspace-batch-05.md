# LMS Lecturer Workspace — Batch 05 Assignment, Submission & Grading Refactor

## Outcome

Batch 05 reuses the existing assignment-management aggregate and exposes the missing stable lecturer contracts:

- `POST /api/lms/learning/sections/{sectionId}/assignment`
- `PUT /api/lms/learning/assignments/{assignmentId}/aggregate`
- `GET /api/lms/assessment/assignments/{assignmentId}/grading-workspace`

All three routes use existing permissions, entity policies, and authenticated teaching-membership scope. No lecturer, actor, or IAM user identifier is accepted from the client as an ownership source.

## Existing-First Decisions

- The actual PostgreSQL catalog already contains the complete assignment, group, rubric, submission, feedback, attempt-event, resubmission, rubric-score, similarity, grade-item, and grade tables. No Batch 05 migration or parallel table was required.
- The canonical `core:module:scaffold-action` dry-run was reviewed. It stopped safely because `lms_assignment` has no lifecycle `status` column. No generated file was written.
- The existing `ManageCourseAssignmentWorkspaceAction` remains the aggregate orchestration owner. The contract-named `CreateAssignmentAggregateAction` and `UpdateAssignmentAggregateAction` adapt the new stable routes to that implementation instead of duplicating assignment business logic.
- Existing assignment creation always creates its owned grade item. This existing convention was preserved because publish readiness and all grading flows depend on that grade item.
- Existing explicit grading, batch grading, resubmission, and publish workflows were retained. The generic learner lifecycle continues to own learner-side draft/submit/return transitions.

## Aggregate Integrity

Create remains one PostgreSQL transaction across activity, assignment, grade item, outcomes, reference files, rubric, and groups. Requested publication is applied only after publish-readiness succeeds; otherwise the complete transaction rolls back.

Update now rejects changes that would invalidate history:

- `max_attempts` cannot be reduced below a recorded attempt;
- assignment mode and one-submission-per-group cannot change after a submission exists;
- group configuration cannot be replaced after a submission exists;
- a rubric cannot be replaced after rubric scores exist;
- maximum score or grade type cannot change after grades exist;
- total active grade-item weight in an offering cannot exceed 100%;
- availability remains ordered as `available_from < due_at < available_until`;
- assignment rows are updated in place; submission and attempt histories are never delete/recreated.

Rubric grading additionally verifies that a selected rubric level belongs to the submitted criterion. Late penalties continue to be calculated server-side from the persisted `is_late` value and assignment penalty configuration. Batch grading remains enclosed by an outer transaction; a failure in any item rolls back the batch.

## Grading Workspace Contract

The grading workspace returns:

- assignment/offering/section header;
- grade item, rubric, group mode, and late-penalty configuration;
- participant/submission summary;
- participant-first paginated queue including academic NIM, name, attempt, status, late flag, score, grading state, and latest similarity result;
- an optional selected submission with text/URL, bounded file references, feedback files, rubric scores, similarity result, resubmission requests, attempt history, and attempt events.

The response exposes file IDs and authorized file metadata only. It does not expose object-storage keys or paths. Similarity output excludes `external_reference`, provider error details, and arbitrary metadata.

## Permission and Policy Matrix

| Surface | Permission | Entity/scope enforcement |
|---|---|---|
| create assignment aggregate | `lms.learning.assignment.store` | `LmsAssignmentPolicy::create` plus section offering authorization from current actor |
| update assignment aggregate | `lms.learning.assignment.update` | `LmsAssignmentPolicy::update` plus actor teaching membership |
| grading workspace | `lms.assessment.submission.index` | `LmsAssignmentPolicy::view` plus actor teaching membership |
| draft/finalize/batch grade | existing assessment grade/submission permissions | existing submission/assignment teaching scope |
| request resubmission | `lms.assessment.submission.resubmission-required` | existing submission teaching scope |

Existing privileged operator/system behavior in the lecturer scope and policies is unchanged.

## Audit, MongoDB, Redis, File, and Queue Impact

Mutation audit events use the existing IAM audit logger and its request correlation ID:

- `lms.assignment.created`
- `lms.assignment.updated`
- `lms.assignment.published`
- `lms.submission.graded`
- `lms.submission.resubmission_requested`
- `lms.grade.published`

Audit persistence remains deferred until transaction commit, so rolled-back aggregate and batch operations do not emit successful mutation detail. MongoDB is affected only through the existing IAM audit mechanism; Chat collections are unchanged. No Redis/cache key, queue/job/listener, or S3 storage behavior was added. Existing Shared File ownership and upload workflows remain authoritative.

## OpenAPI

The LMS OpenAPI document was regenerated from the actual routes, FormRequests, and API Resources. The three Batch 05 operations contain their existing permission identifiers, authenticated security, `403/422` responses, and explicit `AssignmentAggregateResource` or `AssignmentGradingWorkspaceResource` schemas. Pre-existing generator warnings for unrelated legacy LMS endpoints remain outside this batch.

## Migration and Rollback Plan

No database migration is needed because the latest production schema already provides every required table, foreign key, unique constraint, and lifecycle column.

Application rollback can remove the three new routes, their contract adapters/query/request/resources, and revert the strengthened aggregate guards and audit names. Existing assignment, submission, grade, file, and audit data require no conversion. OpenAPI can then be regenerated from the reverted routes. Historical data must not be deleted during rollback.

## Verification

- Focused Batch 05 and regression gate: 36 tests passed with 1,163 assertions.
- Batch 05 behavior covers route permissions, actor scope, unauthorized offering access, aggregate rollback, group configuration, max-attempt guards, late penalty, rubric scoring, resubmission, similarity sanitization, and atomic batch grading.
- Full `tests/Feature/Modules/LMS` run: 56 tests passed with one pre-existing `LmsCourseContentContractTest` failure. The assertion expects unquoted `lms_content.created_by`, while PostgreSQL grammar emits `"lms_content"."created_by"`; neither the content visibility service nor that test was modified in Batch 05.
- Canonical formatter completed on all Batch 05 PHP files.
- `git diff --check` is part of the final completion gate.

## Stop Condition

Batch 05 is complete when the final diff check and focused tests remain green, this evidence is recorded, and the execution manifest marks Batch 05 complete. Batch 06 remains out of scope until a new explicit continuation request.
