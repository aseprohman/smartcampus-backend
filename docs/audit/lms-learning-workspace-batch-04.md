# LMS Lecturer Workspace — Batch 04 Learning Workspace & Academic Meeting Integration

## Outcome

Batch 04 adds the actor-scoped learning tree contract without introducing a second academic schedule source. The new endpoint is `GET /api/lms/learning/course-offering/{offeringId}/tree`, protected by the existing `lms.learning.course_offering.workspace` permission and the reusable teaching-offering scope.

## Existing-First Decisions

- The canonical readmodel dry-run against `lms_section` proposed an independent generic controller, policy, request, and route. Its write run was intentionally skipped because the required tree is a composite of existing LMS aggregates and needs the offering path parameter; accepting the generated surface would create a parallel contract.
- The canonical action dry-run could not target activity publishing because `lms_activity` has no lifecycle `status` column. The existing `ManageLmsAggregateAction` publish/unpublish workflow was extended instead.
- No CRUD scaffold was used. All entities and typed detail tables already exist.
- The tree reuses the existing course-offering workspace permission. No new permission or lecturer identifier supplied by the client was introduced.

## Contract and Query Map

The response contains offering identity and ordered root sections. Each section contains ordered `activities` and nested `children`. The audited PostgreSQL trigger limits the hierarchy to root plus one child level.

Activity `detail` is discriminated by `detail.type`:

| `activity_type` | `detail.type` | Existing source |
|---|---|---|
| `content` | `content` | `lms_content_activity` + `lms_content` |
| `assignment` | `assignment` | `lms_assignment` |
| `quiz` | `quiz` | `lms_quiz` + question count from `lms_quiz_question` |
| `discussion` | `discussion` | `lms_discussion`; messages remain owned by Chat/MongoDB |
| `meeting` | `academic_meeting` | `jadwal_kelas_matkul_planning` + realization summary |

The query performs a fixed set of bulk queries for sections, activities, each typed detail family, and meetings. The Batch 04 feature test asserts a maximum of 15 queries independently of row cardinality.

## Academic Meeting Resolution

`ResolveAcademicMeetingActivityQuery` only resolves an activity when all of these conditions hold:

- `activity_type = meeting`;
- `source_type = academic_meeting`;
- `source_id` references a non-deleted `jadwal_kelas_matkul_planning` row;
- `planning.id_jadwal_kelas_matkul` equals `lms_course_offering.id_jadwal_kelas_matkul`.

The LMS does not copy meeting dates, times, or rooms. The tree reads `jadwal_ke`, `tanggal`, `jam_start`, `jam_end`, room identity, UTS/UAS flags, approval state, and a bounded summary of non-deleted `jadwal_kelas_matkul_realisasi` rows at request time. Deleted or cross-offering planning references are not resolved, and mutations attempting to create them are rejected.

## Hierarchy and Publish Integrity

`LmsSectionHierarchyService` mirrors the audited database rule and validates same-offering parents, no self-parent, no cycles, maximum two levels, and sibling/root sequence uniqueness. Migration `2026_08_13_090000_source_control_lms_section_hierarchy_trigger.php` source-controls the existing PostgreSQL trigger, closes its self/cycle gaps, and reconciles the audited partial unique indexes for active section/activity sequences.

`LmsActivityPublishReadinessService` is invoked by activity create/update and the existing generic activity publish workflow. A content, assignment, quiz, discussion, or meeting activity cannot be published without its matching typed detail/reference. Meeting references are validated even while the activity remains draft. Existing assignment and quiz aggregate workflows continue to own their richer readiness rules.

Moving an activity or section now authorizes both the current and target offering, preventing an instructor from moving owned content into an offering outside their membership.

## Attendance, MongoDB, Redis, S3, and Queue Impact

The actual PostgreSQL catalog contains no LMS or academic attendance/presence table (`attendance`, `presensi`, or `absen`). `jadwal_kelas_matkul_realisasi` records meeting realization, not participant attendance. Therefore Batch 04 does not invent an attendance table or adapter. A future attendance adapter must wait for an authoritative academic source.

- MongoDB/Chat: no message writes or schema changes; discussion detail only exposes the existing conversation reference.
- Redis/cache: no new key or invalidation behavior.
- File/S3: no new upload or file ownership behavior; content detail exposes the existing `file_id` only.
- Queue/jobs/events/listeners: no new asynchronous side effect.
- Audit: publish/unpublish continues through `ManageLmsAggregateAction` and its existing IAM audit logger. Read-only tree calls produce no mutation audit event.

## OpenAPI and Permission Matrix

| Surface | Permission | Entity scope | OpenAPI |
|---|---|---|---|
| `GET /api/lms/learning/course-offering/{offeringId}/tree` | `lms.learning.course_offering.workspace` | authenticated actor teaching membership or existing privileged operator role | explicit resource schema with nested sections and typed discriminator |
| activity publish/unpublish | existing activity publish/unpublish permissions | existing activity policy + teaching offering authorization | existing paths retained |
| activity/section move | existing update permissions | current and target offerings authorized | existing paths retained |

The canonical LMS OpenAPI generator was reviewed with `--dry-run` and then written. Its pre-existing warnings for unrelated endpoints were unchanged.

## Migration and Rollback Plan

- Deploy the hierarchy migration before application instances using the new validation service.
- The migration recreates only named partial indexes and the named hierarchy trigger/function; it does not alter business data.
- Application rollback can remove the new route/query/resource and readiness calls while leaving the integrity trigger and partial indexes in place. The migration `down()` deliberately retains these protections so rollback cannot silently weaken production integrity.
- The learning tree is read-only, so endpoint rollback has no data migration requirement.

## Verification

- `LmsLearningWorkspaceBatch04Test`: tree ordering, nested sections, five typed detail variants, bounded query count, actor scope, 404 behavior, cross-offering reference rejection, deleted planning behavior, incomplete publish rejection, hierarchy checks, and target-offering authorization.
- Regression gate: Batch 01 membership/scope, Batch 03 lecturer workspace API, and the general LMS endpoint contract.
- OpenAPI contract test asserts route permission, `403/404/422` responses, and the `detail.type` discriminator.
- Focused completion gate: 25 tests passed with 1,000 assertions.
- Entire `tests/Feature/Modules/LMS` run: 52 tests passed; one pre-existing `LmsCourseContentContractTest` assertion failed because it searches for unquoted `lms_content.created_by` while the PostgreSQL query grammar emits `"lms_content"."created_by"`. The content visibility service and its test were not modified by Batch 04, so this unrelated assertion was recorded rather than changing content-library scope.
- Migration status is `Ran`; the three partial unique indexes and `trg_lms_validate_section_parent` were verified in the live PostgreSQL catalog.
- `git diff --check` passed.

## Stop Condition

Batch 04 met its focused completion gate, the migration was applied successfully, OpenAPI was regenerated, and the execution manifest was updated. Batch 05 remains out of scope until a new explicit continuation request.
