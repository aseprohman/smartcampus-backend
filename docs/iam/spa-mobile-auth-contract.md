# IAM SPA and Mobile Auth Contract

This note defines how Superapps Kampus IAM token delivery should be consumed by SPA and mobile clients.

## Response Contract

Successful local login, SSO login, MFA completion, and refresh return the standard API envelope with token fields only inside `data`.

The authenticated payload shape is:

- `status`
- `token_type`
- `access_token`
- `refresh_token`
- `expires_in`
- `user`
- `permissions`
- `roles`
- `scopes`
- `session`

SSO callback responses may include additional non-secret fields such as `provider` and `return_url`.

## Delivery Rules

- Access and refresh tokens must never be placed in URL query parameters.
- SSO callback responses must not redirect with `access_token` or `refresh_token` in the `Location` header.
- Refresh token cookie mode is not enabled by default in this project.
- Client secrets must never be embedded in SPA bundles or mobile apps.
- `PASSPORT_PASSWORD_CLIENT_ID` and `PASSPORT_PASSWORD_CLIENT_SECRET` stay server-side only.
- Protected IAM API requests must use `Authorization: Bearer <access_token>`.
- `X-Session-Token` is not the canonical header for `auth:api` protected IAM routes in the current Passport guard setup.

## Storage Guidance

- React SPA should keep the access token in memory where feasible.
- React SPA should not store refresh tokens in `localStorage` unless the project explicitly accepts the XSS risk.
- Mobile apps should store tokens in secure storage only:
  - Android Keystore
  - iOS Keychain

## SSO Guidance

- SSO should use browser or custom-tab based authorization.
- Callback handling must exchange the provider code server-side.
- If a future mobile deep-link handoff is needed, use a short-lived handoff code stored in Redis rather than raw tokens in the URL.

## Logging and Persistence Rules

- Session tokens in `iam_sessions` are hashed at rest.
- Raw access tokens, refresh tokens, provider tokens, and secrets must not be persisted in IAM audit or security metadata.
- Any metadata key that looks like `token`, `secret`, `password`, or `otp` must remain redacted.

## Regression Commands

Use the containerized PHP runtime for IAM regression checks in this repository.

- `podman exec superapps-kampus php vendor/bin/phpunit tests/Modules/IAM/Feature/Auth/LoginTest.php tests/Modules/IAM/Feature/Auth/PassportRuntimeTest.php tests/Modules/IAM/Feature/Auth/SsoAuthorizeTest.php tests/Modules/IAM/Feature/Auth/SsoCallbackTest.php tests/Modules/IAM/Feature/Auth/AuthGuardTest.php tests/Modules/IAM/Feature/Auth/TokenDeliveryTest.php tests/Modules/IAM/Feature/Auth/AuthEventLoggingTest.php tests/Modules/IAM/Feature/Auth/SsoEventLoggingTest.php`
- `podman exec superapps-kampus php artisan route:list --path=api/iam`

If the repository later adds Pint or PHPStan to the standard backend workflow, keep the same containerized pattern:

- `podman exec superapps-kampus php artisan pint --test`
- `podman exec superapps-kampus php vendor/bin/phpstan analyse`
