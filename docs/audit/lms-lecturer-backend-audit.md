# LMS Lecturer Workspace Backend Audit

Audit date: 2026-08-13  
Scope: Batch 00, backend and database audit only  
Runtime inspected: `superapps-kampus` / PHP 8.4.23 / PostgreSQL / Redis / Reverb / local filesystem  
Contract authority: current PostgreSQL schema first, then runtime routes, source, migrations, OpenAPI, and tests

## Status Legend

| Status | Meaning |
|---|---|
| `AVAILABLE` | Implemented, registered, and usable for the stated contract. |
| `PARTIAL` | Useful implementation exists, but path, response, authorization, integration, or coverage is incomplete. |
| `MISSING` | No matching implementation was found. |
| `DUPLICATE` | More than one overlapping implementation/read model exists and needs one canonical contract. |
| `UNSAFE` | Current behavior can violate offering ownership, source-of-truth, or integration integrity. |

## Executive Finding

The LMS module is active and substantial; this is not a greenfield lecturer workspace. The registered module currently has 248 authenticated, permission-protected runtime route operations and an OpenAPI document with the same 248 operations. A dedicated instructor surface already exists under `/api/lms/instructor/*`, and an offering workspace exists under `/api/lms/learning/course-offering/{courseOfferingId}/workspace`.

The safe reuse boundary is `Application/Queries/Instructor`, `LmsTeachingAccessService`, the existing offering workspace, and the existing assignment/quiz workspace actions. Do not create a parallel lecturer module.

The next implementation batch must stop before generation or source/schema mutation until the following contradictions are reconciled:

1. PostgreSQL contains five lecturer/workspace views not present anywhere in the current repository. The migration ledger contains `2026_07_22_100000_create_lms_analytics_views`, but that migration source is absent.
2. All 182 active LMS offerings have `id_jadwal_kelas_matkul = NULL`; all use `source_type = jadwal_kelas_matkul`, but none of their `source_id` values resolves to a current `jadwal_kelas_matkul.id`.
3. All 6,473 participant memberships use `enrollment_source = academic_krs`, but `id_krs_mahasiswa_matkul` is null and none of their `enrollment_source_id` values resolves to the current KRS table. The 181 owner memberships have the same unresolved-source problem against `jadwal_kelas_dosen`.
4. The instructor/query-only endpoints enforce offering scope, but several lecturer-granted generic CRUD endpoints rely on policies that only check whether the actor is active. Those surfaces are not sufficient for the business rule “lecturer may only access their responsible offering.”
5. LMS discussion stores a client-supplied `conversation_id` UUID without creating, verifying, or synchronizing a Chat conversation/participant projection.

## Existing Backend Structure Summary

The registered provider is `App\Modules\LMS\Infrastructure\LMSServiceProvider`, loaded by `bootstrap/providers.php`. It loads module routes and migrations, registers 25 policies, binds 21 repository interfaces, registers four console commands, and schedules `lms:lifecycle:expire` every minute with overlap and single-server protection.

| Artifact | Count | Location / convention |
|---|---:|---|
| Controllers | 35 | `Presentation/Http/Controllers` |
| FormRequests | 103 | `Presentation/Http/Requests` |
| API Resources | 47 | `Presentation/Http/Resources` |
| Actions | 74 | `Application/Actions` |
| Services | 27 | `Application/Services` |
| Queries | 68 | `Application/Queries` |
| Repository implementations | 21 | `Application/Repositories` |
| Eloquent/read-model models | 34 | `Infrastructure/Eloquent` |
| Policies | 25 | `Domain/Policies` |
| Search/sort/support catalogs | 69 files | `Domain/Support` |
| Module migrations | 38 | `Infrastructure/Migrations` |
| Route files | 33 | `Presentation/Routes` |

Architectural assessment:

- `AVAILABLE`: thin dedicated instructor controller delegates to six instructor queries.
- `AVAILABLE`: generated CRUD generally follows Request -> DTO -> Action/Query -> Resource.
- `AVAILABLE`: search/sort aliases are catalog-based in generated surfaces; instructor filters use explicit request rules and deterministic query ordering.
- `PARTIAL`: repository placement follows existing LMS convention under `Application/Repositories`, not a new parallel Infrastructure repository tree.
- `DUPLICATE`: dedicated instructor query projections overlap the five database-only lecturer/workspace views.
- `UNSAFE`: policy classes are mostly generated active-account checks and do not consistently traverse entity -> activity/section -> offering -> teaching membership.

## Route / Controller / Model Map

All LMS routes are nested below `/api/lms`, use `api`, `force.json`, `request.id`, `security.headers`, `auth:api`, and one `permission:*` middleware per route.

| Area | Route files | Controllers | Principal models/read models | Assessment |
|---|---|---|---|---|
| Instructor | `Instructor/Workspace.php` | `InstructorWorkspaceController` | Query-builder projections over offering/member/assessment tables | `AVAILABLE` and correctly actor-scoped |
| Learning | Course, offering, member, section, activity, content, assignment, discussion, announcement routes | 11 learning controllers | `LmsCourse`, `LmsCourseOffering`, `LmsCourseMember`, `LmsSection`, `LmsActivity`, `LmsContent`, `LmsAssignment`, `LmsDiscussion`, `LmsAnnouncement` | `PARTIAL`; workspace-specific paths are safer than generic CRUD |
| Assessment | Grade, grade item, quiz, attempt, answer, question, option, submission routes | 11 assessment controllers | `LmsGrade`, `LmsGradeItem`, `LmsQuiz`, `LmsQuizAttempt`, `LmsQuizAnswer`, `LmsQuestion`, `LmsQuestionOption`, `LmsSubmission`, `LmsQuestionCategory` | `PARTIAL`; assignment/quiz workspaces are scoped, generic CRUD is uneven |
| Outcomes | Framework and learning-outcome routes | 2 outcome controllers | `LmsOutcomeFramework`, `LmsLearningOutcome` | `PARTIAL`; LMS outcome model exists, OBE source mapping is not a frozen lecturer contract |
| Monitoring | Progress and outcome routes | 2 monitoring controllers | `LmsActivityProgress`, `LmsCompletion`, `LmsGradeOutcomeResult` | `AVAILABLE` read models with teaching scope in queries |
| Analytics | Dashboard routes | `DashboardController` | Nine `VwLms*` Eloquent view models | `AVAILABLE` with teaching scope, but not offering-tab-shaped |
| Certification | Template and certificate routes | 2 certification controllers | `LmsCertificateTemplate`, `LmsCertificate` | Outside the requested lecturer navigation, but coupled to completion/files |
| Workflow | Lifecycle, aggregate, enrollment, self-service, maintenance | 6 workflow controllers | Cross-table actions/services | `PARTIAL`; important actions are audited, authorization must be assessed action by action |

The nine source-backed analytics views are:

`vw_lms_dashboard_kpi`, `vw_lms_enrollment_trend`, `vw_lms_activity_engagement`, `vw_lms_submission_performance`, `vw_lms_quiz_performance`, `vw_lms_grade_distribution`, `vw_lms_outcome_achievement`, `vw_lms_learner_risk`, and `vw_lms_certificate_summary`.

The five database-only views are:

`vw_lms_lecturer_classes`, `vw_lms_lecturer_grading_queue`, `vw_lms_lecturer_calendar`, `vw_lms_course_workspace_summary`, and `vw_lms_course_participant_summary`.

> Batch 02 addendum (2026-08-13): these five views now have source-controlled LMS migrations. Their existing column contracts were preserved while actor/offering cardinality, Batch 01 academic-teaching linkage, KRS identity fallback, and participant-query performance were reconciled. See `docs/audit/lms-lecturer-read-model-batch-02.md`.

## Database Impact Map

### Core offering ownership

| Object | Current role in contract | Key relations / facts | Status |
|---|---|---|---|
| `lms_course` | Reusable course definition | Offering belongs to course | `AVAILABLE` |
| `lms_course_offering` | Lecturer workspace root | FK to course; nullable FK to `jadwal_kelas_matkul`; partial unique index on active schedule FK | `PARTIAL` because all 182 schedule FKs are null |
| `lms_course_member` | Canonical runtime lecturer and participant scope | `(offering,user,role)` active uniqueness; roles are DB enums; teaching roles used by code are `owner`, `instructor`, `assistant` | `AVAILABLE` for runtime scope, `PARTIAL` for source provenance |
| `iam_users` | Authenticated actor | Integer `id`; Passport identifier UUID is `uid`; current `getAuthIdentifier()` resolves safely through `IamAuditActorResolver` | `AVAILABLE` |
| `iam_users_mapping` | IAM -> lecturer/student identity bridge | `id_dosen_staff`, `id_mahasiswa` | `AVAILABLE` |
| `dosen_staff` + `hr_biodata` | Lecturer identity/profile source | Mapping exists for all 181 teaching memberships | `AVAILABLE` |

Actual membership snapshot:

- 181 active `owner` memberships across 181 offerings and 53 IAM users.
- No current `instructor` or `assistant` rows.
- 6,473 active `participant` memberships across 182 offerings and 1,031 IAM users.
- No duplicate active `(offering,user)` groups were found.
- One offering has no active teaching membership.

### Learning and assessment graph

| Workspace concern | Tables | Current rows / note | Status |
|---|---|---|---|
| Learning plan | `lms_section`, `lms_activity`, `lms_content`, `lms_content_activity` | 2,920 sections; 2,927 activities; 187 content records | `AVAILABLE` |
| Assignments | `lms_assignment*`, `lms_submission*`, rubric/group/export tables | 824 assignments; 2,335 submissions; file/rubric extensions exist | `AVAILABLE` |
| Quizzes/questions | `lms_quiz*`, `lms_question*`, options, versions, snapshots, answers | 452 quizzes; 1,163 questions; version/snapshot schema is active | `AVAILABLE` |
| Gradebook | `lms_grade_item`, `lms_grade` | 1,276 items; 1,616 grades; unique item/member cell | `AVAILABLE` |
| Progress/completion | `lms_activity_progress`, `lms_completion` | Both currently empty; constraints and read models exist | `PARTIAL` |
| Outcomes | `lms_outcome_framework`, `lms_learning_outcome`, `lms_activity_outcome`, `lms_grade_outcome_result` | One framework, 76 outcomes, 3,640 activity links, six grade results | `PARTIAL` |
| Discussions | `lms_discussion` plus MongoDB Chat by UUID convention | Relational table is empty; no verified Chat lifecycle integration | `UNSAFE` |
| Announcements | `lms_announcement` | Table and CRUD exist; currently empty | `AVAILABLE` schema, `PARTIAL` lecturer contract |

Core tables have the expected PostgreSQL foreign keys, checks, and useful partial/unique indexes. Important examples are active member uniqueness, offering/role/status indexes, section/activity sequence uniqueness, unique activity/member progress, unique grade item/member grade, and unique offering grade-item code/sequence. No new table is justified by this audit.

### Academic schedule and participant source

| Source | Intended use | Actual finding | Status |
|---|---|---|---|
| `jadwal_kelas_matkul` | Academic class linked from offering | 15,266 rows, but zero LMS offerings use the explicit FK | `UNSAFE` drift |
| `jadwal_kelas_dosen` | Academic lecturer responsibility | 20,551 rows; current owner `enrollment_source_id` values do not resolve | `UNSAFE` drift |
| `jadwal_kelas_matkul_planning` | Meeting/calendar plan | Empty | `PARTIAL` |
| `jadwal_kelas_matkul_realisasi` | Meeting realization | Empty | `PARTIAL` |
| `krs_mahasiswa` / `krs_mahasiswa_matkul` | Participant enrollment | 36,993 / 309,585 rows; current member source IDs and explicit FK do not resolve | `UNSAFE` drift |
| `mahasiswa` -> `hr_biodata`, `m_prodi`, `m_prodi_kelas` | Participant identity and class context | Existing instructor/gradebook queries use this chain | `AVAILABLE` |
| `m_tahun_akademik` | Academic period label | Used through schedule; unavailable to current LMS rows while schedule FK is null | `PARTIAL` |

The existing `SyncLmsCourseParticipantsAction` correctly derives candidates through `krs_mahasiswa_matkul -> krs_mahasiswa -> iam_users_mapping` and requires the offering schedule FK. With the current data, the guard rejects schedule-less offerings; this is preferable to inventing participant scope.

### OBE impact

Relevant existing OBE objects include `obe_cpl`, `obe_cpmk`, `obe_cpmk_cpl`, `obe_sub_cpmk`, `obe_rps`, `obe_rps_pertemuan`, `obe_rps_pertemuan_cpmk`, assessment mapping/component/class-score tables, rubric tables, and student CPL/CPMK result tables.

The current offering workspace obtains RPS through `lms_course.metadata.rps_id`; `SyncLmsCourseRpsAction` is the existing orchestration boundary. LMS outcomes also carry `source_type/source_id`. This is `PARTIAL`: CPL/CPMK/Sub-CPMK must not be remapped until actual `source_type` values and the RPS/course identity for the offering are frozen.

## Current Lecturer Membership Resolution

Current authenticated scope is:

`request user getAuthIdentifier()` -> `IamAuditActorResolver` -> `iam_users.id` -> active `lms_course_member` for the requested offering with role in `owner|instructor|assistant`.

`LmsTeachingAccessService` provides:

- `authorize(actor, offeringId)` for one offering;
- `scopeOfferingQuery()` for analytics;
- `scopeCourseMemberQuery()` for progress/completion;
- `scopeGradeQuery()` for outcome-grade projections;
- a privileged bypass limited to system actors and the `super_admin` role.

Assessment: `AVAILABLE` for the dedicated instructor and offering-workspace flows. It does not accept a lecturer/actor ID from the client.

Academic lecturer membership creation is not a general continuous resolver. The only discovered schedule-to-owner bootstrap is `MeteorologyLmsBootstrapService`, a dataset-specific bootstrap command. Therefore `jadwal_kelas_dosen` must not replace `lms_course_member` directly at request time without a reconciled sync/backfill design.

## Current Participant Enrollment Resolution

Runtime participant scope is an active/non-deleted `lms_course_member` with `member_role = participant`. Display identity resolves through:

`lms_course_member.id_iam_user -> iam_users -> iam_users_mapping.id_mahasiswa -> mahasiswa -> hr_biodata/prodi/class`.

KRS synchronization exists and is offering-scoped, but the current imported LMS rows do not have resolvable KRS provenance. The runtime membership table remains the only reliable current participant scope. Any future backfill must prove a deterministic match before populating `id_krs_mahasiswa_matkul`; do not infer by name, username, or course alone.

## Existing LMS Read Models

| Read model family | Objects | Runtime usage | Status |
|---|---|---|---|
| Instructor queries | Dashboard, grading queue, gradebook, monitoring, exceptions, participant timeline | Six `/api/lms/instructor/*` operations | `AVAILABLE` |
| Offering workspace | `GetLmsCourseWorkspaceQuery` and `LmsCourseWorkspaceResource` | Offering/course/schedule/team/RPS/sections/activities | `AVAILABLE`, but schedule context is null in current data |
| Analytics | Nine `vw_lms_*` models, queries, catalogs, resources | Nine `/api/lms/analytics/*` operations | `AVAILABLE` |
| Monitoring | Activity progress, completion, grade outcome result | `/api/lms/monitoring/*` | `AVAILABLE` implementation; underlying progress/completion data is empty |
| Lecturer DB projections | Five views listed above | No model/query/controller/route/OpenAPI source found | `MISSING` backend exposure and migration provenance |

Current database row counts for the five database-only views are 181 lecturer classes, 1,266 grading rows, 13 calendar events, 181 workspace summaries, and 6,473 participant summaries.

## Endpoint Matrix

The target paths below are business-facing contract labels. Exact `/api/lms/...` runtime paths are authoritative today; no alias endpoint is proposed by this audit.

| Target contract | Closest current runtime contract | Status | Gap |
|---|---|---|---|
| `/lms` | `GET /api/lms/instructor/dashboard` | `PARTIAL` | Stable payload exists; exact requested path does not. |
| `/lms/classes` | Dashboard `courses` array; DB-only `vw_lms_lecturer_classes` | `PARTIAL` + `DUPLICATE` | No dedicated classes endpoint/read-model source. |
| `/lms/grading` | `GET /api/lms/instructor/grading-queue` | `AVAILABLE` semantically | Exact requested path differs; DB-only aggregate queue also exists. |
| `/lms/calendar` | DB-only `vw_lms_lecturer_calendar`; agenda subset in dashboard | `MISSING` | No LMS calendar route/controller/OpenAPI operation. |
| `/lms/classes/{offeringId}/overview` | `GET /api/lms/learning/course-offering/{courseOfferingId}/workspace` | `PARTIAL` | Current response combines overview and learning tree. |
| `.../learning` | Offering workspace plus section/activity/content CRUD | `PARTIAL` | No canonical nested tab contract; scoped implementations can be reused. |
| `.../participants` | Course-member list, monitoring, participant timeline, DB-only participant summary | `PARTIAL` + `DUPLICATE` | No one stable offering participant contract. |
| `.../assessment` | Offering assignments and quizzes plus assignment/quiz workspaces | `PARTIAL` | Rich surface exists across several paths. |
| `.../discussions` | Generic LMS discussion CRUD | `UNSAFE` | Offering scope is checked, but Chat conversation integrity is not. |
| `.../gradebook` | `GET /api/lms/instructor/gradebook?offering_id=...` | `AVAILABLE` semantically | Offering ID is a validated query parameter rather than a path parent. |
| `.../outcomes` | LMS outcome CRUD, monitoring outcome results, analytics achievement | `PARTIAL` + `DUPLICATE` | OBE/LMS source mapping and offering-specific response need freezing. |
| `.../analytics` | Nine scoped analytics endpoints | `PARTIAL` | Offering filter support exists in read models, but no tab aggregate. |
| `.../settings` | Generic course-offering show/update and workspace `settings` | `UNSAFE` for lecturer use | Generic policy does not enforce teaching membership. |

## Permission Matrix

| Surface | Permission found | Lecturer role grant | Entity scope | Status |
|---|---|---:|---|---|
| Instructor dashboard | `lms.instructor.dashboard` | Yes | Query-scoped | `AVAILABLE` |
| Grading queue | `lms.instructor.grading_queue` | Yes | Query-scoped | `AVAILABLE` |
| Gradebook | `lms.instructor.gradebook` | Yes | Explicit `authorize(offering)` | `AVAILABLE` |
| Monitoring/timeline | `lms.instructor.monitoring` | Yes | Query or explicit offering scope | `AVAILABLE` |
| Exceptions | `lms.instructor.exceptions` | Yes | Query-scoped | `AVAILABLE` |
| Offering workspace | `lms.learning.course_offering.workspace` | Yes | `whereHas` active teaching member | `AVAILABLE` |
| RPS/participant sync | Existing `lms.learning.course_offering.sync-*` permissions | Yes | Action/query calls `authorize(offering)` | `AVAILABLE` authorization; blocked by data drift |
| Section/activity/content/discussion | Existing granular permissions | Yes | Controllers apply teaching/content visibility scope | `PARTIAL`; test each operation |
| Assignment generic CRUD | Existing granular permissions | Yes | No offering ownership in generic policy/controller | `UNSAFE` |
| Submission read/grade flows | Selected permissions granted | Yes | Workspace actions scoped; generic submission surface is not | `PARTIAL` / `UNSAFE` |
| Quiz workspace | Existing quiz permissions | Yes | Workspace action/query calls teaching access | `AVAILABLE` |
| Grade item generic CRUD | `lms.assessment.grade_item.*` routes exist | `update` granted; other grants vary | Generated policy is active-account-only | `UNSAFE` if granted directly |
| Analytics/monitoring read models | Existing analytics/monitoring permissions | Selected grants present | Query-scoped through teaching service | `AVAILABLE` |

Runtime middleware coverage is strong: the contract test asserts every LMS route has `auth:api` and a permission middleware. This is necessary but not sufficient for entity ownership.

## Policy / Scope Matrix

| Boundary | Current implementation | Status |
|---|---|---|
| Instructor query collections | Correlated `EXISTS`/membership filtering by current actor | `AVAILABLE` |
| Single offering workspace | Active teaching membership in query | `AVAILABLE` |
| Analytics/monitoring | Central `LmsTeachingAccessService` scoping | `AVAILABLE` |
| Assignment/quiz dedicated workspaces | Access service inside query/action | `AVAILABLE` |
| Section/activity/announcement/discussion/content | Controller-level teaching or visibility checks | `PARTIAL`; logic is repeated and policy itself is weak |
| Course/offering generic CRUD | Generated policy checks active actor and record deletion/system flags only | `UNSAFE` |
| Assignment/grade-item/submission generic CRUD | Same active-actor policy pattern without entity -> offering traversal | `UNSAFE` |
| Outcome/framework/question-bank | Global/library semantics overlap offering semantics | `PARTIAL`; do not force offering scope without freezing intended ownership |
| Privileged reporting bypass | System actor or `super_admin` | `AVAILABLE`, intentional existing convention |

Recommended direction is to make one offering-access policy/service authoritative and invoke it from entity policies through verified relations. Do not rely on hiding generic routes from the frontend.

## Audit Event Matrix

`IamAuditLoggerService` sanitizes sensitive keys, carries correlation/request ID, and writes MongoDB audit detail after a successful relational commit. Audit failure is intentionally non-blocking.

| Mutation family | Current audit behavior | Status |
|---|---|---|
| Assignment workspace, submission grading/resubmission/files/rubrics | Named `lms.*` mutation events | `AVAILABLE` |
| Quiz workspace, answer grading, attempt finalization, grade publish | Named `lms.*` mutation events | `AVAILABLE` |
| Enrollment, self-enrollment, KRS sync, RPS sync | Named events | `AVAILABLE` |
| Aggregate reorder/replace/toggle and workflow transitions | Named events | `AVAILABLE` |
| Content CRUD/status | Named events | `AVAILABLE` |
| Generic course/offering/member/section/activity/announcement/discussion CRUD | Actor columns are often set, but no `IamAuditLoggerService` call was found in the generic actions | `MISSING` for important lecturer mutations |
| Generic question/category/option/grade-item/outcome CRUD | Same generated-action gap | `MISSING` or `PARTIAL` |
| Instructor reads | No mutation audit expected; API request logging remains an IAM concern | `AVAILABLE` |

## MongoDB / Redis / S3 Impact

### MongoDB and Chat

- IAM audit detail is written to MongoDB through the existing audit service.
- Chat is a separate MongoDB-backed module with conversation, participant, message, cursor, and attachment projections.
- `lms_discussion.conversation_id` is a relational UUID reference only. LMS accepts it from the client and checks only UUID format/relational uniqueness. No Chat lookup, `CreateForumAction`, participant sync, or compensation was found.
- The offering workspace labels any non-null UUID as Chat/realtime even when the conversation may not exist.

Assessment: `UNSAFE`. A future discussion action must use the existing Chat forum lifecycle and define transaction/compensation behavior; MongoDB must not become the source of offering ownership.

### Redis

Runtime cache and queue drivers are Redis. No LMS-specific cache keys, locks, or direct Redis calls were found. Existing permission caches and queue infrastructure remain shared impacts. New read endpoints do not require a cache by default; any later cache key must include actor/permission and offering scope.

### Files / S3-compatible storage

The runtime default disk is currently `local`; S3 capability exists through Shared storage conventions. LMS stores file identifiers, not binary data, in content, course thumbnails, assignment/reference/submission/feedback/export/similarity/certificate tables. Existing content and assignment workspace actions use Shared upload services. No new file contract is required for Batch 00.

## Queue / Job Impact

- No LMS `Jobs`, `Events`, or `Listeners` classes were found.
- `lms:lifecycle:expire` is scheduled every minute and is the only recurring LMS scheduler registration.
- Four LMS commands are registered: lifecycle expiry, two meteorology bootstrap commands, and schedule-hour repair.
- `lms_assignment_export` has a persistence table, but no LMS export job implementation was found.
- Audit detail is deferred with `DB::afterCommit`; it is not implemented as an LMS job.
- Reverb is the runtime broadcast driver, but LMS itself does not dispatch realtime events. Chat owns realtime forum events.

Assessment: no queue/job should be invented for read-only lecturer projections. A Chat discussion integration may require existing Chat realtime behavior, not a new LMS queue.

## OpenAPI Gap Matrix

`storage/api-docs/LMS.openapi.json` is OpenAPI 3.1.0 with 189 unique paths and 248 operations. It matches the 248 runtime route operations. All six instructor operations and their permission middleware are documented.

| Contract area | OpenAPI status | Gap |
|---|---|---|
| Existing instructor operations | `AVAILABLE` | Gradebook/monitoring/exceptions schemas use broad `additionalProperties` for several nested objects, weakening contract stability. |
| Offering workspace | `AVAILABLE` | Rich schema exists, but combines several intended tabs. |
| Desired exact `/lms`, `/classes`, `/grading`, `/calendar` paths | `MISSING` | Do not add until canonical path compatibility is decided. |
| Five DB-only lecturer/workspace views | `MISSING` | No model/request/resource/query/route/OpenAPI artifacts. |
| Search/sort aliases | `AVAILABLE` for generated read models | Instructor custom endpoints have narrow explicit filters but no shared catalogs. |
| Permission descriptions | `PARTIAL` | Operation middleware is reflected; business offering ownership is not expressible in OpenAPI and needs tests/documentation. |

## Migration / Refactor Plan

No generator or migration is authorized in Batch 00. The existing convention should be extended incrementally as follows:

1. **Freeze provenance first.** Recover or recreate from actual PostgreSQL definitions the missing migration for the five lecturer/workspace views. Compare it with migration ledger batch 12 and deploy as a lifecycle-safe reconciliation, not as a blind create.
2. **Reconcile academic links.** Define a deterministic mapping for current offering/member `source_id` values. Backfill `id_jadwal_kelas_matkul` and `id_krs_mahasiswa_matkul` only when current source rows can be proved. Produce exception records for unmatched data; never guess from lecturer/student names.
3. **Choose canonical projections.** Prefer the existing five PostgreSQL views for query-only classes/grading/calendar/workspace/participant summaries if their definitions pass reconciliation. Retire duplicate hand-built query SQL only after response compatibility is proven.
4. **Reuse existing module structure.** Add any approved lecturer read model under the existing LMS `Instructor` query/request/resource/controller/route folders. Do not add another module or alternate membership service.
5. **Use the canonical generator only after the contract is frozen.** For a view-backed endpoint, run `core:module:readmodel` with `--dry-run`, review paths, and use the narrowest incremental write. Do not use CRUD scaffolding for views.
6. **Harden authorization before exposing tabs.** Make `LmsTeachingAccessService`/offering policy the entity-level authority for offering, section, activity, assignment, quiz, grade item, submission, discussion, participant, outcome, analytics, and settings paths.
7. **Stabilize resources.** Replace broad nested `additionalProperties` in instructor resources with discovered fields; keep current API envelope and deterministic pagination.
8. **Integrate discussions through Chat.** Use existing Chat forum actions/repositories, verify actor and participant membership, and define PostgreSQL/MongoDB compensation and audit behavior.
9. **Synchronize IAM/OpenAPI/tests in the same batch.** Reuse existing permissions where semantics match. Add no permission merely to mirror a frontend tab.

## Rollback Plan

Batch 00 changes only this report; rollback is deletion of this file.

For later batches:

- Make read routes additive until consumers switch; remove aliases only in a separately approved compatibility step.
- Store the pre-change PostgreSQL view definitions and restore them on rollback.
- Backfills must be idempotent, counted, and reversible from an explicit mapping/audit table or export; do not overwrite `source_id` before verification.
- Do not drop legacy generic routes, tables, enums, or columns during the lecturer workspace rollout.
- Roll back permission grants independently from permission catalog deletion.
- For PostgreSQL/Chat orchestration, compensate an orphan Chat forum or retain a retryable reconciliation record; never roll back relational truth by deleting unrelated MongoDB conversations.

## Test Plan

### Contract and architecture

- Route registration, auth middleware, exact permission code, operation ID, and OpenAPI parity.
- Controller thinness and one primary query/action per operation.
- Request rejection of unknown filter/sort aliases and any client-supplied lecturer/actor scope.
- Resource field and API envelope snapshots for every lecturer top-level/tab contract.

### Authorization

- Lecturer can access each owned active offering.
- Lecturer receives 403/404 according to existing convention for another lecturer's offering.
- Suspended/withdrawn/deleted teaching membership cannot access the offering.
- Participant membership never grants lecturer workspace access.
- Direct permission grant without teaching membership still cannot access the entity.
- System/super-admin bypass remains explicitly tested.
- Child entity IDs from another offering cannot be mixed with an owned parent path.

### Data and lifecycle

- Schedule/KRS backfill match, unmatched, duplicate, soft-deleted, and retry/idempotency cases.
- Gradebook cells cannot cross offering/member/item boundaries.
- Assignment/quiz publish, grading, reopen/finalize, and concurrency paths.
- Empty progress/completion/outcome datasets return stable zero/empty shapes.
- Deterministic pagination and sort tie-breakers.

### Integration and audit

- Chat forum creation, existing UUID rejection, participant projection, permission, compensation, and realtime event behavior.
- Shared file authorization and cleanup on failed relational transaction.
- Mutation audit event name, actor, correlation ID, safe before/after payload, and after-commit behavior.
- No relational business truth is written to MongoDB or Redis.

### Current verification result

- `LmsEndpointContractTest` completed 12 tests successfully.
- A focused run stopped with one failure after 15 tests / 156 assertions: `LmsCourseContentContractTest::test_non_privileged_visibility_scope_contains_owner_shared_and_course_membership_paths`. The generated SQL contains the intended owner/shared/course-membership predicates, but the assertion expects unquoted `lms_content.created_by` while Laravel emits quoted identifiers. This appears to be a brittle SQL-string assertion, not proof of a missing predicate.
- `LmsInstructorProjectionTest` entered the data-backed test body but did not complete within the observed command window; it must be made deterministic/faster or run with an explicit test database timeout before being used as a release gate.
- No source was changed to make tests pass in this audit batch.

## Acceptance Criteria for the Next Batch

The next batch may begin only when:

1. The five database-only view definitions have source-controlled migration provenance.
2. The canonical offering-to-schedule and member-to-KRS reconciliation rule is approved from actual data.
3. The exact compatibility decision for existing `/api/lms/instructor/*` versus the requested lecturer workspace paths is frozen.
4. Every approved lecturer operation has both permission middleware and an offering/entity scope rule.
5. Discussion ownership and Chat lifecycle are defined without accepting an arbitrary client conversation as trusted scope.
6. OpenAPI resources and authorization tests are part of the same implementation batch.

## Stop Condition

`STOP` before any generator write, migration, endpoint addition, permission addition, or data backfill.

The current architecture does not require a parallel structure, but the database/source drift is fundamental. Proceeding before view provenance and academic source links are reconciled would freeze incorrect schedule/KRS relationships into the lecturer API. The approved implementation should adapt the existing Instructor workspace, offering workspace, `LmsTeachingAccessService`, view/read-model convention, IAM permissions, audit service, and Chat integration boundaries.

## Audit Commands and Evidence

The audit used the required backend-builder inspector and canonical generator check, runtime `route:list`, PostgreSQL `information_schema`/`pg_catalog` read-only queries through Laravel, migration ledger/status inspection, OpenAPI `jq` inspection, source searches, and focused PHPUnit commands. No generator write or dry-run was necessary because Batch 00 authorizes no scaffold target and introduces no endpoint/resource.
