# Superapps Module OpenAPI Generator

Laravel package untuk generate dan update dokumentasi OpenAPI + Swagger UI per modul Superapps Kampus.

## Tujuan

Generator ini membaca implementasi real dari aplikasi:

- registered Laravel routes;
- controller action signature;
- FormRequest rules;
- Resource / Collection yang dipakai controller;
- middleware `permission:*`;
- route name dan URI.

Output dokumentasi mengikuti coding real, bukan daftar endpoint manual.

## Install ke repo lokal

Copy folder package ini ke repo, misalnya:

```bash
packages/superapps-openapi-generator
```

Tambahkan ke `composer.json` root project:

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "packages/superapps-openapi-generator",
      "options": { "symlink": true }
    }
  ],
  "require": {
    "superapps/openapi-generator": "*"
  }
}
```

Lalu jalankan:

```bash
composer update superapps/openapi-generator
php artisan vendor:publish --tag=superapps-openapi-config
```

Jika ingin output YAML:

```bash
composer require symfony/yaml
```

## Command

Generate modul tertentu:

```bash
php artisan core:module:docsapi IAM
```

Generate semua modul:

```bash
php artisan core:module:docsapi --all
```

Generate satu file gabungan semua modul:

```bash
php artisan core:module:docsapi --merge
```

Generate awal JSON:

```bash
php artisan core:module:docsapi IAM --format=json
```

Update ketika request/response/endpoint berubah:

```bash
php artisan core:module:docsapi IAM --update
```

Catatan: generate biasa sekarang juga akan me-refresh file spec yang sudah ada. Flag `--update` dipertahankan untuk kompatibilitas CLI lama.

Dry run endpoint yang terdeteksi:

```bash
php artisan core:module:docsapi IAM --dry-run
```

Custom output:

```bash
php artisan core:module:docsapi IAM --output=storage/api-docs --format=json
```

Fail bila mutating endpoint tidak punya FormRequest:

```bash
php artisan core:module:docsapi IAM --fail-on-missing-request
```

Fail bila response Resource tidak terdeteksi:

```bash
php artisan core:module:docsapi IAM --fail-on-missing-resource
```

Tampilkan informasi Swagger UI:

```bash
php artisan core:module:docsapi IAM --with-swagger-ui
```

## Output

Default output:

```text
storage/api-docs/IAM.openapi.json
```

Merged output:

```text
storage/api-docs/smartkampus.openapi.json
```

Swagger UI:

```text
/docs/IAM
```

Merged Swagger UI:

```text
/docs/smartkampus
```

Agar file `storage/api-docs` bisa diakses browser, jalankan:

```bash
php artisan storage:link
```

atau publish/copy file OpenAPI ke public path sesuai deployment.

## Mode Generate Awal vs Update

### Generate awal / refresh terbaru

```bash
php artisan core:module:docsapi IAM
```

Membuat file baru, atau menimpa file existing dengan spec terbaru dari route/request/resource real.

### Update

```bash
php artisan core:module:docsapi IAM --update
```

Flag ini sekarang bersifat kompatibilitas. Pada generate biasa pun file OpenAPI existing akan dibaca lebih dulu, lalu:

- mengganti route, requestBody, response schema, permission, security sesuai coding terbaru;
- mempertahankan field manual seperti `summary`, `description`, `externalDocs`, `deprecated` bila sudah diedit manual.

## Limitasi

Generator ini membaca schema request dari FormRequest rules secara otomatis.

Response schema dibaca dari Resource source dengan pola umum:

```php
return [
    'id' => $this->id,
    'name' => $this->name,
];
```

Jika Resource sangat dinamis, tambahkan penyesuaian manual setelah generate. Run berikutnya tetap akan menulis ulang spec terbaru sambil mempertahankan field manual yang diizinkan config.

## Guardrail

Generator tidak akan:

- membuat endpoint fiktif;
- membuat dokumentasi route yang tidak terdaftar di Laravel;
- mengekspos field sensitif seperti password hash, token hash, client secret hash, SSO secret;
- mengubah kode modul;
- mengubah route/controller/request/resource.
