# Generator routing

Read command source before every run because signatures may change.

## Decision table

| Task shape | Canonical command | Notes |
|---|---|---|
| CRUD or partial CRUD | `core:module:scaffoldv4` | Use `--action` to limit operations and `--mode=incremental` for existing modules. |
| Child/subresource CRUD | `core:module:scaffoldv4` | Supply `--parent`, route, and folder from existing module conventions. |
| Mapping/assignment | V4 baseline only if useful, then custom action | Prefer assign/unassign/replace/sync/upsert semantics over generic CRUD. |
| View, materialized view, report, analytic, dashboard | `core:module:readmodel` | Requires table/view, complete route path, folder, and shared file/class name. |
| Status transition | `core:module:scaffold-action` | Add incrementally to an existing V4 entity. |
| Module database migrations from models | `core:module:migrationv4` | Inspect generated DDL; PostgreSQL objects may require manual lifecycle-safe customization. |
| Eloquent-only generation | `core:module:eloquentv4` | Use when endpoint scaffolding is not desired. |
| Existing V4 Eloquent regeneration | `core:module:eloquent:regenerate` | Inspect generated ownership and diff first. |
| OpenAPI | `core:module:docsapi` | Run after routes, requests, and resources are final. |

## CRUD V4 options

`core:module:scaffoldv4 {module}` requires one or more `--table`. Important options:

- `--route`: feature route prefix.
- `--folder`: nested module artifact folder.
- `--mode=auto|incremental|create-new`.
- `--validation=on|off`.
- `--bulk=1|0`.
- `--parent`: parent table or foreign key for subresources.
- `--action=index,show,store,update,destroy`: narrow operation list.
- `--status=draft,approve`: status actions generated with the entity.
- `--interactive=0|1`: related-model dependency prompting.
- `--connection`, `--force`, and `--dry-run`.

Start with:

```bash
podman exec superapps-kampus php artisan core:module:scaffoldv4 Akademik \
  --table=example_table --folder=Feature --route=feature/examples \
  --mode=incremental --action=index,show --bulk=0 --dry-run
```

Remove `--dry-run` only after reviewing planned paths. Do not default to `--force`.

## Read-model options

`core:module:readmodel {module}` requires:

- `--table`: table, view, or materialized view source.
- `--route`: complete feature route.
- `--folder`: namespace/path for shared artifacts.
- `--file`: shared controller/route file class stem.
- `--mode=auto|incremental|create-new`.
- optional `--connection`, `--force`, `--replace`, and `--dry-run`.

Use `--replace` only after proving the matching generated read-model block is safe to replace.

## Legacy prohibition

Do not select these commands when V4 covers the task:

- `core:module:scaffold`
- `core:module:scaffold-v2`
- `core:module:scaffoldv3`

Legacy files may remain in the repository. Their presence is not permission to regenerate with a legacy command. Report a migration requirement when V4 incremental generation is incompatible.

## Generator sources

- CRUD: `app/Core/Application/Commands/GenerateModuleCrudScaffoldV4Command.php`
- CRUD renderer: `app/Core/Application/Support/Scaffolding/ModuleCrudScaffoldV4Generator.php`
- Read model: `app/Core/Application/Commands/GenerateModuleReadModelCommand.php`
- Read-model renderer: `app/Core/Application/Support/Scaffolding/ModuleReadModelScaffoldGenerator.php`
- Status action: `app/Core/Application/Commands/GenerateModuleStatusActionScaffoldCommand.php`
- Migration: `app/Core/Application/Commands/GenerateModuleMigrationV4Command.php`
