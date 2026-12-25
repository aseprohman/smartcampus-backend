# LMS Lecturer Workspace Backend — Batch Execution Manifest

This manifest freezes the execution order for the lecturer workspace backend refactor. PostgreSQL and the current repository remain the source of truth. Each batch must be completed and verified before the next batch starts; frontend changes are outside this scope.

| Order | Batch | Goal | Status |
|---:|---|---|---|
| 00 | Existing LMS Backend Audit & Contract Freeze | Audit the current LMS implementation and freeze the existing contract. | COMPLETE |
| 01 | Lecturer Membership & Actor-Scoped Access | Link academic teaching assignments to LMS membership and make the authenticated actor the lecturer scope source. | COMPLETE |
| 02 | LMS Lecturer Read Models | Build database read models supporting the lecturer workspace UI. | COMPLETE |
| 03 | Lecturer Dashboard, Classes, Workspace, Participants & Calendar API | Expose read models through actor-scoped API contracts. | COMPLETE |
| 04 | Learning Workspace & Academic Meeting Integration | Integrate the learning builder with the academic schedule without duplicating sources of truth. | COMPLETE |
| 05 | Assignment, Submission & Grading Refactor | Treat assignments as business aggregates and align the grading workspace with the current LMS schema. | COMPLETE |
| 06 | Quiz Versioning, Quiz Grading & Gradebook | Preserve historical quiz attempts and provide the lecturer gradebook backend. | COMPLETE |
| 07 | OBE, Discussion, OpenAPI & Production Hardening | Finalize cross-module boundaries and production contract completeness. | COMPLETE |

## Execution rules

- Execute exactly one batch at a time and preserve the order above.
- Repeat the backend-builder preflight before every batch.
- Reconcile with existing routes, permissions, policies, schemas, migrations, tests, and OpenAPI; do not invent parallel contracts.
- Use canonical generators with a reviewed dry run and the narrowest safe write run.
- Stop after the current batch is verified. Starting the next batch requires an explicit continuation request.

## Current checkpoint

Batch 00 is recorded in `docs/audit/lms-lecturer-backend-audit.md`. Batch 01 introduced the academic-teaching membership link, idempotent sync action, and reusable actor-scoped offering access. Batch 02 source-controlled and verified the five lecturer read models. Batch 03 exposes the actor-scoped lecturer API and enriches the existing offering workspace. Batch 04 adds the actor-scoped nested learning tree, academic meeting resolver, hierarchy integrity, and activity publish readiness; evidence is recorded in `docs/audit/lms-learning-workspace-batch-04.md`. Batch 05 exposes the actor-scoped assignment aggregate and grading workspace, preserves submission history, hardens grading invariants, and is recorded in `docs/audit/lms-assignment-grading-workspace-batch-05.md`. Batch 06 preserves immutable quiz history, exposes aggregate/grading/gradebook contracts, hardens grade scope, and is recorded in `docs/audit/lms-quiz-gradebook-batch-06.md`. Batch 07 finalizes the OBE projection boundary, Outcome read contracts, immutable validated Chat binding, and generated OpenAPI; evidence and repository-wide test caveats are recorded in `docs/audit/lms-obe-discussion-hardening-batch-07.md`.
