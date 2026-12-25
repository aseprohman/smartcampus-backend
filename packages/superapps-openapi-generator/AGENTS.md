# AGENTS.md — Superapps OpenAPI Generator

Use this package inside the Superapps Kampus Laravel backend.

Project conventions:
- Modular backend lives under `app/Modules/{Module}`.
- Routes live under `app/Modules/{Module}/Presentation/Routes/api.php`.
- Controllers live under `app/Modules/{Module}/Presentation/Http/Controllers`.
- Requests live under `app/Modules/{Module}/Presentation/Http/Requests`.
- Resources live under `app/Modules/{Module}/Presentation/Http/Resources`.
- Controllers are thin and use FormRequest + Action/Service/Query + Resource.
- Generated OpenAPI must reflect real route, request, middleware, permission, and response classes.
- Do not invent endpoints that are not registered in Laravel routes.
- Do not expose secret, password hash, token hash, internal storage path, or credential fields in schemas.

Generator behavior:
- Generate initial OpenAPI docs from real routes.
- Update existing OpenAPI docs when endpoint/request/response changes.
- Preserve manual documentation fields where possible while refreshing generated request/response/route details.
