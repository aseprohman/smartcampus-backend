# AGENTS.md

Use these rules for all Codex work in this repository.

## Repo Identity

- Project type: Superapps Kampus backend re-engineering, not greenfield development.
- Backend stack: PHP 8.3, Laravel 13, REST API, Laravel Reverb, Queue, Scheduler, Event/Listener, Policy/Middleware.
- Data stack: PostgreSQL as source of truth, MongoDB for audit/log/event detail, Redis for cache/queue/lock/rate-limit/idempotency, S3-compatible storage for binary files.
- Architecture target: modular monolith under `app/Modules/{Module}` integrated with shared `app/Core`.
- Frontend/tooling present in repo: Blade views, Vite, Tailwind CSS v4, `resources/js`, `resources/css`, and frontend guidance under `skills/frontend`.

## Default Entry Points

- For generator-driven backend CRUD, read-model, workflow, search/filter/sort,
  permission, audit, OpenAPI, and test tasks, start with
  `skills/backend-builder/SKILL.md`.
- For backend work, start with `skills/backend/SKILL.md`.
- For frontend/UI work, start with `skills/frontend/SKILL.md`.
- For tasks that generate, scaffold, regenerate, or extend module UI through
  the sibling frontend generators, start with
  `skills/superapps-ui-generator/SKILL.md`.
- For changes spanning this Laravel backend and the sibling React frontend at
  `../frontend`, start with `skills/superapps-fullstack-contract-loop/SKILL.md`.
- For backend repo context, use `skills/backend/AGENTS.md` and `skills/backend/references/superapps-project-context.md`.

## Runtime Commands

- For this repository, replace direct PHP commands with `podman exec superapps-kampus php`.
- Use `podman exec superapps-kampus php artisan ...` instead of `php artisan ...`.
- Use `podman exec superapps-kampus php vendor/bin/phpunit ...` or the repo's existing test entrypoint instead of running PHP test binaries directly on the host.

## Always Do First

1. Read the existing implementation before editing:
   - routes
   - controllers
   - requests
   - resources
   - models
   - migrations
   - services/actions/queries
   - policies/middleware
   - jobs/events/listeners
   - config and tests
2. Treat the codebase as existing-system re-engineering.
3. Map the change to database, API contract, permission, audit, queue, integration, storage, and frontend-consumer impact before adding new artifacts.
4. Prefer incremental changes over rewrites.

## Backend Rules

- Keep controllers thin. Controllers should validate input, authorize when needed, delegate to one primary action/service/query, and return a response/resource.
- Controller methods must be limited to route actions actually referenced by module route files, plus framework-required constructors. Do not add extra public controller methods for internal helpers; move reusable logic to Application actions/services/queries or keep controller-only helpers non-public.
- Use `App\Core\Application\Http\Controllers\ApiController` for API controllers and `App\Core\Application\Http\ApiResponse` for envelope consistency.
- Prefer `App\Core\Application\Http\Resources\BaseJsonResource` for API resources when resource classes are involved.
- Put business logic in Application actions/services.
- Put read/query complexity in dedicated query or repository layers.
- Keep repository contracts in Domain and implementations in Infrastructure when that boundary is used by the module.
- Use transaction boundaries for write flows and dispatch side effects only after successful commit.
- Preserve request ID propagation. `X-Request-Id` from `RequestIdMiddleware` must continue through logs, audit, queue, integration, and error handling.
- Enforce permission and scope in the backend. Frontend visibility is never authorization.
- Important mutations must produce audit/security events.

## Data and Security Rules

- PostgreSQL is the relational source of truth.
- MongoDB is not a second primary database; use it for audit/log/event detail and semi-structured supporting data only when the module already follows that pattern.
- Redis is for cache, queue, locks, idempotency, rate limiting, and temporary runtime state.
- S3-compatible storage is for files and objects, not relational metadata.
- Never store or log plain passwords, tokens, OTPs, API keys, OAuth secrets, SSO secrets, private keys, or raw credentials.
- Do not introduce API versioning, multitenancy, or broad cross-module restructuring unless explicitly requested.

## Testing and Verification

- Add or update tests for happy path, validation failure, authorization failure, and important lifecycle/action failure paths when behavior changes.
- Prefer verifying affected commands/tests locally when feasible.
- If you cannot run verification, say so clearly in the final response.

## Task Routing

- Backend generation, refactor, review, migrations, resources, permissions, seeders, audit, OAuth2/SSO: use `skills/backend/SKILL.md`.
- UI generation, page refactor, governance, Playwright, responsive behavior: use `skills/frontend/SKILL.md`.

## Avoid

- Do not create new controllers, models, migrations, endpoints, permissions, or jobs before understanding the existing structure.
- Do not put Eloquent queries, transactions, audit payload building, queue orchestration, or integration calls directly in controllers.
- Do not assume every table needs generic CRUD endpoints.
- Do not revert unrelated user changes.
