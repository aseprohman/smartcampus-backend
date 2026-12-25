# Usage Examples

## IAM

```bash
php artisan core:module:docsapi IAM --format=json --update
```

`--update` tetap didukung, tetapi generate biasa juga akan me-refresh file spec existing secara otomatis.

## Academic

```bash
php artisan core:module:docsapi Academic --format=json
```

## Semua modul

```bash
php artisan core:module:docsapi --all --update
```

## Merged Smartkampus spec

```bash
php artisan core:module:docsapi --merge
```

## CI check

Gunakan mode fail untuk memastikan endpoint mutasi punya FormRequest dan response resource.

```bash
php artisan core:module:docsapi IAM --dry-run --fail-on-missing-request --fail-on-missing-resource
```
