---
name: backend-builder
description: Generate, extend, customize, and verify Superapps Kampus Laravel backend modules from repository generators. Use when a task mentions backend-builder or asks to build CRUD, read models, reports, bulk or workflow endpoints, custom search/filter/sort, relations, permissions, audit, OpenAPI contracts, or backend tests in this repository.
---

# Backend Builder

Build backend features by combining the repository generators with context-aware customization. Treat generated output as a baseline, not task completion.

## Required context

1. Read `../../AGENTS.md`, `../backend/AGENTS.md`, and `../backend/SKILL.md` completely.
2. Run `scripts/inspect-backend-target.sh` before choosing a generator.
3. Read `references/generator-routing.md` before any generator command.
4. Read `references/customization-patterns.md` when changing search, filter, sort, relations, writes, read models, or generated files.
5. Read `references/backend-quality-checklist.md` before verification.
6. Load the smallest matching workflow skills under `../backend/skills/`; this skill orchestrates them rather than replacing their architecture rules.

## Workflow

### 1. Intake and impact mapping

- Derive module, feature folder, source table/view, route, endpoint mode, operations, relations, permissions, audit needs, consumer contract, and acceptance criteria from the task and repository.
- Inspect routes, controller, requests, DTOs, actions/services, queries, repository, model, migration or database object, resources, policies, tests, generated headers, OpenAPI, and Git status.
- Inspect representative modules with the same data shape. Do not ask for information discoverable from the repository.
- Classify the target as CRUD, partial CRUD, subresource, mapping/workflow, read model, report/export, status action, or contract-only change.
- Report a backend/frontend contract gap; do not invent frontend fallback data or broaden the task into unrelated backend changes.

### 2. Select the canonical generator

- Re-read command signatures under `app/Core/Application/Commands` before execution.
- Use `core:module:scaffoldv4` for CRUD and partial CRUD.
- Use `core:module:readmodel` for views, materialized views, reports, analytics, dashboards, and query-only endpoints.
- Use `core:module:scaffold-action` for incremental status actions on a V4 scaffold.
- Use `core:module:migrationv4`, `core:module:eloquentv4`, or `core:module:eloquent:regenerate` only for their narrow purposes.
- Never select `core:module:scaffold`, `core:module:scaffold-v2`, or `core:module:scaffoldv3` when V4 covers the task. If an existing legacy target cannot safely accept V4 incremental mode, stop generation and describe the required migration.
- Run the chosen generator with `--dry-run` first. Review exact planned paths and dependency resolution before the write run.
- Execute PHP only through `podman exec superapps-kampus php ...`.

### 3. Generate the narrow baseline

- Prefer `--mode=incremental` for an existing module and the narrowest `--action` set needed.
- Use `--bulk=0` unless standard bulk behavior is explicitly required and fits the task. Mapping tables usually need assign, unassign, replace, sync, or upsert workflows instead of generic CRUD bulk.
- Supply `--folder`, `--route`, `--parent`, and `--connection` from inspected context.
- Do not use `--force` or `--replace` until the target, generated ownership, and diff have been reviewed.
- Review the diff immediately after generation. Preserve user changes and unrelated dirty files.

### 4. Customize from the data contract

- Compare generated code with the full task and actual database/OpenAPI/frontend contract.
- Customize in this order: generator-supported options, generated catalogs/metadata boundaries, repository/query composition, request/DTO normalization, action/service workflow, resource mapping, then generated-file patch as a last resort.
- Keep custom search and sort aliases in `Domain/Support/*SearchCatalog` and `*SortCatalog`. Apply them through Core query helpers and whitelist them in the index request/query. Never accept raw client column names or directions directly into SQL.
- Put relation search/filter/sort targets in catalogs using repository-supported qualified paths; add joins or `whereHas` composition in the repository only when the shared applier cannot express the contract.
- Keep query/read complexity in query and repository layers. Keep controllers thin.
- Normalize wire payloads in FormRequest/DTO boundaries. Put transactions, bulk upsert, lifecycle rules, idempotency, and audit in actions/services.
- Expose only task-relevant relation fields through resources; avoid serializing raw Eloquent objects or sensitive columns.
- Enforce route permission middleware plus policy/scope authorization. Frontend visibility is not authorization.
- Add an ownership marker to a generated file that must be manually patched: `Generated baseline; customized by backend-builder. Reconcile before regeneration.`

### 5. Synchronize contracts

- Regenerate the affected module OpenAPI using `core:module:docsapi {Module} --format=json --update` after request/resource/route changes.
- Update a sibling frontend contract only when the task spans repositories or explicitly asks for it. Use `../superapps-fullstack-contract-loop/SKILL.md` for that workflow.
- Ensure request schemas, response resources, permissions, operation IDs, bulk envelopes, pagination, search aliases, and sort keys agree across backend and consumers.

### 6. Verify and report

- Review the diff after generation, customization, OpenAPI synchronization, and tests.
- Run focused PHP lint, route inspection, generator tests when generator source/templates changed, relevant feature/unit/policy tests, permission validation, and `git diff --check` on the task scope.
- Cover success, validation, authorization/scope denial, duplicate or concurrency behavior, lifecycle failure, and audit behavior as applicable.
- Report classification, generator and exact command, generated paths, custom search/sort/filter mappings, workflow changes, permission/audit, OpenAPI synchronization, tests, and regeneration risk.

## Guardrails

- Do not make every table generic CRUD.
- Do not query Eloquent, start transactions, or build audit payloads in controllers.
- Do not expose arbitrary filter or sort expressions from requests.
- Do not silently edit database objects that are outside the task contract.
- Do not overwrite customized generated files without inspecting ownership and diff.
- Do not claim completion from a successful generator command alone.
