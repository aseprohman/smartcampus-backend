# IAM Route Controller Baseline Map

## Scope

- Baseline source: `podman exec superapps-kampus php artisan route:list --path=api/iam --json`
- Module route source: `app/Modules/IAM/Presentation/Routes/*.php`
- Baseline captured for the route/controller presentation refactor in `ai-context/iam/refactor-ctrl-routes`

## Baseline Summary

- Runtime routes under `api/iam`: `108`
- Module-owned IAM presentation routes: `98`
- Shared-prefix Passport routes discovered in the same runtime prefix: `10`
- Public module routes:
  - `iam.auth.login`
  - `iam.auth.verify-mfa`
  - `iam.auth.refresh`
  - `iam.oauth.tokens.refresh-legacy`
  - `iam.sso.providers`
  - `iam.sso.authorize`
  - `iam.sso.redirect`
  - `iam.sso.provider-callback`
  - `iam.sso.provider-callback.mobile`
  - `iam.sso.callback`
- Protected module routes: every other `iam.*` route in this document

## Shared Middleware Baseline

- Public envelope middleware on module-owned routes:
  - `api`
  - `force.json`
  - `iam.correlation`
  - `request.id`
  - `security.headers`
- Additional public middleware:
  - `iam.oauth-client:optional` on `iam.auth.login`, `iam.auth.verify-mfa`, `iam.auth.refresh`, `iam.oauth.tokens.refresh-legacy`
- Protected envelope middleware on protected module-owned routes:
  - `api`
  - `force.json`
  - `iam.correlation`
  - `request.id`
  - `security.headers`
  - `auth:api`
  - `iam.active`
  - `iam.api-log`
- Protected mutation routes also preserve one explicit `permission:iam.*` middleware each.

## Route Files After Split

- `public.php`: public auth, refresh aliases, public SSO routes
- `auth.php`: protected `auth/me` and `auth/logout`
- `oauth-tokens.php`: protected token revoke and destroy
- `access-scope-types.php`
- `oauth-scopes.php`
- `password-policies.php`
- `roles.php`
- `role-permissions.php`
- `role-access-scope-rules.php`
- `permissions.php`
- `route-permissions.php`
- `sessions.php`
- `users.php`
- `user-roles.php`
- `user-permissions.php`
- `user-profile.php`
- `user-scopes.php`
- `identity-providers.php`
- `oauth-clients.php`
- `audit-events.php`
- `security-events.php`

## Public Module Routes

| Method | URI | Route Name | Controller Action | Extra Middleware | Notes |
| --- | --- | --- | --- | --- | --- |
| `POST` | `api/iam/auth/login` | `iam.auth.login` | `AuthController@login` | `iam.oauth-client:optional` | public |
| `POST` | `api/iam/auth/verify-mfa` | `iam.auth.verify-mfa` | `AuthController@verifyMfa` | `iam.oauth-client:optional` | public |
| `POST` | `api/iam/auth/refresh` | `iam.auth.refresh` | `OAuthTokenController@refresh` | `iam.oauth-client:optional` | public canonical refresh |
| `POST` | `api/iam/oauth/tokens/refresh` | `iam.oauth.tokens.refresh-legacy` | `OAuthTokenController@refresh` | `iam.oauth-client:optional` | `legacy-preserve` |
| `GET` | `api/iam/sso/providers` | `iam.sso.providers` | `SsoAuthController@providers` | none | public |
| `POST` | `api/iam/sso/{providerCode}/authorize` | `iam.sso.authorize` | `SsoAuthController@authorize` | none | constraint: `providerCode` regex `[A-Za-z0-9._-]+` |
| `POST` | `api/iam/sso/redirect` | `iam.sso.redirect` | `SsoAuthController@redirect` | none | `legacy-preserve` |
| `GET` | `api/iam/sso/{providerCode}/callback` | `iam.sso.provider-callback` | `SsoAuthController@callback` | none | constraint: `providerCode` regex `[A-Za-z0-9._-]+` |
| `POST` | `api/iam/sso/{providerCode}/callback/mobile` | `iam.sso.provider-callback.mobile` | `SsoAuthController@mobileCallback` | none | constraint: `providerCode` regex `[A-Za-z0-9._-]+` |
| `GET\|POST` | `api/iam/sso/callback` | `iam.sso.callback` | `SsoAuthController@legacyCallback` | none | `legacy-preserve` |

## Protected Module Routes

### Auth

| Method | URI | Route Name | Controller Action | Permission Middleware |
| --- | --- | --- | --- | --- |
| `GET` | `api/iam/auth/me` | `iam.auth.me` | `AuthController@me` | none |
| `POST` | `api/iam/auth/logout` | `iam.auth.logout` | `AuthController@logout` | `permission:iam.auth.logout` |

### OAuth Tokens

| Method | URI | Route Name | Controller Action | Permission Middleware |
| --- | --- | --- | --- | --- |
| `POST` | `api/iam/oauth/tokens/revoke` | `iam.oauth.tokens.revoke` | `OAuthTokenController@revoke` | `permission:iam.oauth.tokens.revoke` |
| `DELETE` | `api/iam/oauth/tokens` | `iam.oauth.tokens.destroy` | `OAuthTokenController@destroy` | `permission:iam.oauth.tokens.revoke` |

### Access Scope Types

| Method | URI | Route Name | Controller Action | Permission Middleware |
| --- | --- | --- | --- | --- |
| `GET` | `api/iam/access-scope-types` | `iam.access-scope-types.index` | `AccessScopeTypeController@index` | `permission:iam.access_scope_type.index` |
| `GET` | `api/iam/access-scope-types/{accessScopeTypeId}` | `iam.access-scope-types.show` | `AccessScopeTypeController@show` | `permission:iam.access_scope_type.show` |
| `POST` | `api/iam/access-scope-types` | `iam.access-scope-types.store` | `AccessScopeTypeController@store` | `permission:iam.access_scope_type.store` |
| `PUT` | `api/iam/access-scope-types/{accessScopeTypeId}` | `iam.access-scope-types.update` | `AccessScopeTypeController@update` | `permission:iam.access_scope_type.update` |
| `DELETE` | `api/iam/access-scope-types/{accessScopeTypeId}` | `iam.access-scope-types.destroy` | `AccessScopeTypeController@destroy` | `permission:iam.access_scope_type.destroy` |
| `POST` | `api/iam/access-scope-types/{accessScopeTypeId}/activate` | `iam.access-scope-types.activate` | `AccessScopeTypeController@activate` | `permission:iam.access_scope_type.activate` |
| `POST` | `api/iam/access-scope-types/{accessScopeTypeId}/deactivate` | `iam.access-scope-types.deactivate` | `AccessScopeTypeController@deactivate` | `permission:iam.access_scope_type.deactivate` |

Constraint baseline:
- `accessScopeTypeId` uses `whereUuid`

### OAuth Scopes

| Method | URI | Route Name | Controller Action | Permission Middleware |
| --- | --- | --- | --- | --- |
| `GET` | `api/iam/oauth-scopes` | `iam.oauth-scopes.index` | `OAuthScopeController@index` | `permission:iam.oauth_scope.index` |
| `GET` | `api/iam/oauth-scopes/{oauthScopeId}` | `iam.oauth-scopes.show` | `OAuthScopeController@show` | `permission:iam.oauth_scope.show` |
| `POST` | `api/iam/oauth-scopes` | `iam.oauth-scopes.store` | `OAuthScopeController@store` | `permission:iam.oauth_scope.store` |
| `PUT` | `api/iam/oauth-scopes/{oauthScopeId}` | `iam.oauth-scopes.update` | `OAuthScopeController@update` | `permission:iam.oauth_scope.update` |
| `DELETE` | `api/iam/oauth-scopes/{oauthScopeId}` | `iam.oauth-scopes.destroy` | `OAuthScopeController@destroy` | `permission:iam.oauth_scope.destroy` |
| `POST` | `api/iam/oauth-scopes/{oauthScopeId}/activate` | `iam.oauth-scopes.activate` | `OAuthScopeController@activate` | `permission:iam.oauth_scope.activate` |
| `POST` | `api/iam/oauth-scopes/{oauthScopeId}/deactivate` | `iam.oauth-scopes.deactivate` | `OAuthScopeController@deactivate` | `permission:iam.oauth_scope.deactivate` |

Constraint baseline:
- `oauthScopeId` uses `whereUuid`

### Password Policies

| Method | URI | Route Name | Controller Action | Permission Middleware |
| --- | --- | --- | --- | --- |
| `GET` | `api/iam/password-policies` | `iam.password-policies.index` | `PasswordPolicyController@index` | `permission:iam.password_policy.index` |
| `GET` | `api/iam/password-policies/default` | `iam.password-policies.default` | `PasswordPolicyController@showDefaultPolicy` | `permission:iam.password_policy.default` |
| `GET` | `api/iam/password-policies/default/active` | `iam.password-policies.default.active` | `PasswordPolicyController@showActiveDefaultPolicy` | `permission:iam.password_policy.active_default` |
| `GET` | `api/iam/password-policies/{passwordPolicyId}` | `iam.password-policies.show` | `PasswordPolicyController@show` | `permission:iam.password_policy.show` |
| `POST` | `api/iam/password-policies` | `iam.password-policies.store` | `PasswordPolicyController@store` | `permission:iam.password_policy.store` |
| `PUT` | `api/iam/password-policies/{passwordPolicyId}` | `iam.password-policies.update` | `PasswordPolicyController@update` | `permission:iam.password_policy.update` |
| `DELETE` | `api/iam/password-policies/{passwordPolicyId}` | `iam.password-policies.destroy` | `PasswordPolicyController@destroy` | `permission:iam.password_policy.destroy` |
| `POST` | `api/iam/password-policies/{passwordPolicyId}/set-default` | `iam.password-policies.set-default` | `PasswordPolicyController@setDefault` | `permission:iam.password_policy.set_default` |
| `POST` | `api/iam/password-policies/{passwordPolicyId}/activate` | `iam.password-policies.activate` | `PasswordPolicyController@activate` | `permission:iam.password_policy.activate` |
| `POST` | `api/iam/password-policies/{passwordPolicyId}/deactivate` | `iam.password-policies.deactivate` | `PasswordPolicyController@deactivate` | `permission:iam.password_policy.deactivate` |

Constraint baseline:
- `passwordPolicyId` uses `whereUuid`

### Roles

| Method | URI | Route Name | Controller Action | Permission Middleware |
| --- | --- | --- | --- | --- |
| `GET` | `api/iam/roles` | `iam.roles.index` | `RoleController@index` | `permission:iam.role.index` |
| `GET` | `api/iam/roles/{roleId}` | `iam.roles.show` | `RoleController@show` | `permission:iam.role.show` |
| `POST` | `api/iam/roles` | `iam.roles.store` | `RoleController@store` | `permission:iam.role.store` |
| `PUT` | `api/iam/roles/{roleId}` | `iam.roles.update` | `RoleController@update` | `permission:iam.role.update` |
| `DELETE` | `api/iam/roles/{roleId}` | `iam.roles.destroy` | `RoleController@destroy` | `permission:iam.role.destroy` |
| `POST` | `api/iam/roles/{roleId}/permissions` | `iam.roles.permissions.store` | `RolePermissionController@store` | `permission:iam.role.permissions.replace` |
| `PUT` | `api/iam/roles/{roleId}/permissions` | `iam.roles.permissions.update` | `RolePermissionController@update` | `permission:iam.role.permissions.replace` |
| `GET` | `api/iam/roles/{roleId}/access-scope-rules` | `iam.roles.access-scope-rules.index` | `RoleAccessScopeRuleController@index` | `permission:iam.role.access_scope_rules.view` |
| `PUT` | `api/iam/roles/{roleId}/access-scope-rules` | `iam.roles.access-scope-rules.update` | `RoleAccessScopeRuleController@update` | `permission:iam.role.access_scope_rules.replace` |

Constraint baseline:
- `roleId` uses `whereUuid`

### Permissions

| Method | URI | Route Name | Controller Action | Permission Middleware |
| --- | --- | --- | --- | --- |
| `GET` | `api/iam/permissions` | `iam.permissions.index` | `PermissionController@index` | `permission:iam.permission.index` |
| `GET` | `api/iam/permissions/{permissionId}` | `iam.permissions.show` | `PermissionController@show` | `permission:iam.permission.show` |
| `POST` | `api/iam/permissions` | `iam.permissions.store` | `PermissionController@store` | `permission:iam.permission.store` |
| `PUT` | `api/iam/permissions/{permissionId}` | `iam.permissions.update` | `PermissionController@update` | `permission:iam.permission.update` |
| `DELETE` | `api/iam/permissions/{permissionId}` | `iam.permissions.destroy` | `PermissionController@destroy` | `permission:iam.permission.destroy` |

Constraint baseline:
- `permissionId` uses `whereUuid`

### Route Permissions

| Method | URI | Route Name | Controller Action | Permission Middleware |
| --- | --- | --- | --- | --- |
| `GET` | `api/iam/route-permissions` | `iam.route-permissions.index` | `RoutePermissionController@index` | `permission:iam.route_permission.index` |
| `GET` | `api/iam/route-permissions/{routePermissionId}` | `iam.route-permissions.show` | `RoutePermissionController@show` | `permission:iam.route_permission.show` |
| `GET` | `api/iam/route-permissions/lookup/{method}/{uriPattern}` | `iam.route-permissions.lookup` | `RoutePermissionController@lookup` | `permission:iam.route_permission.lookup` |
| `POST` | `api/iam/route-permissions/sync` | `iam.route-permissions.sync` | `RoutePermissionController@sync` | `permission:iam.route_permission.sync` |

Constraint baseline:
- `routePermissionId` uses `whereUuid`
- `uriPattern` uses `where('uriPattern', '.*')`

### Sessions

| Method | URI | Route Name | Controller Action | Permission Middleware |
| --- | --- | --- | --- | --- |
| `GET` | `api/iam/sessions` | `iam.sessions.index` | `SessionController@index` | `permission:iam.session.index` |
| `GET` | `api/iam/sessions/{session}` | `iam.sessions.show` | `SessionController@show` | `permission:iam.session.show` |
| `DELETE` | `api/iam/sessions/{session}` | `iam.sessions.destroy` | `SessionController@destroy` | `permission:iam.session.destroy` |

### Users

| Method | URI | Route Name | Controller Action | Permission Middleware |
| --- | --- | --- | --- | --- |
| `GET` | `api/iam/users` | `iam.users.index` | `UserController@index` | `permission:iam.user.index` |
| `GET` | `api/iam/users/{userId}` | `iam.users.show` | `UserController@show` | `permission:iam.user.show` |
| `POST` | `api/iam/users` | `iam.users.store` | `UserController@store` | `permission:iam.user.store` |
| `PUT` | `api/iam/users/{userId}` | `iam.users.update` | `UserController@update` | `permission:iam.user.update` |
| `DELETE` | `api/iam/users/{userId}` | `iam.users.destroy` | `UserController@destroy` | `permission:iam.user.destroy` |
| `POST` | `api/iam/users/{userId}/activate` | `iam.users.activate` | `UserController@activate` | `permission:iam.user.activate` |
| `POST` | `api/iam/users/{userId}/deactivate` | `iam.users.deactivate` | `UserController@deactivate` | `permission:iam.user.deactivate` |
| `POST` | `api/iam/users/{userId}/lock` | `iam.users.lock` | `UserController@lock` | `permission:iam.user.lock` |
| `POST` | `api/iam/users/{userId}/unlock` | `iam.users.unlock` | `UserController@unlock` | `permission:iam.user.unlock` |
| `POST` | `api/iam/users/{userId}/roles` | `iam.users.roles.store` | `UserRoleController@store` | `permission:iam.user.roles.assign` |
| `PUT` | `api/iam/users/{userId}/roles` | `iam.users.roles.update` | `UserRoleController@update` | `permission:iam.user.roles.replace` |
| `DELETE` | `api/iam/users/{userId}/roles/{roleId}` | `iam.users.roles.destroy` | `UserRoleController@destroy` | `permission:iam.user.roles.revoke` |
| `GET` | `api/iam/users/{userId}/permissions` | `iam.users.permissions.index` | `UserPermissionController@index` | `permission:iam.user.permissions.view` |
| `PUT` | `api/iam/users/{userId}/permissions` | `iam.users.permissions.update` | `UserPermissionController@update` | `permission:iam.user.permissions.replace` |
| `GET` | `api/iam/users/{userId}/profile` | `iam.users.profile.show` | `UserProfileController@show` | `permission:iam.user.profile.view` |
| `PUT` | `api/iam/users/{userId}/profile` | `iam.users.profile.update` | `UserProfileController@update` | `permission:iam.user.profile.update` |
| `POST` | `api/iam/users/{userId}/scopes` | `iam.users.scopes.store` | `UserScopeController@store` | `permission:iam.user.scopes.replace` |
| `PUT` | `api/iam/users/{userId}/scopes` | `iam.users.scopes.update` | `UserScopeController@update` | `permission:iam.user.scopes.replace` |

Constraint baseline:
- `userId` uses `whereNumber`
- `roleId` under `users/{userId}/roles/{roleId}` uses `whereUuid`

### Identity Providers

| Method | URI | Route Name | Controller Action | Permission Middleware |
| --- | --- | --- | --- | --- |
| `GET` | `api/iam/identity-providers` | `iam.identity-providers.index` | `IdentityProviderController@index` | `permission:iam.identity_provider.index` |
| `GET` | `api/iam/identity-providers/{id}` | `iam.identity-providers.show` | `IdentityProviderController@show` | `permission:iam.identity_provider.show` |
| `POST` | `api/iam/identity-providers` | `iam.identity-providers.store` | `IdentityProviderController@store` | `permission:iam.identity_provider.store` |
| `PUT` | `api/iam/identity-providers/{id}` | `iam.identity-providers.update` | `IdentityProviderController@update` | `permission:iam.identity_provider.update` |
| `DELETE` | `api/iam/identity-providers/{id}` | `iam.identity-providers.destroy` | `IdentityProviderController@destroy` | `permission:iam.identity_provider.destroy` |
| `POST` | `api/iam/identity-providers/{id}/enable` | `iam.identity-providers.enable` | `IdentityProviderController@enable` | `permission:iam.identity_provider.enable` |
| `POST` | `api/iam/identity-providers/{id}/disable` | `iam.identity-providers.disable` | `IdentityProviderController@disable` | `permission:iam.identity_provider.disable` |
| `POST` | `api/iam/identity-providers/{id}/restore` | `iam.identity-providers.restore` | `IdentityProviderController@restore` | `permission:iam.identity_provider.restore` |
| `POST` | `api/iam/identity-providers/test` | `iam.identity-providers.test` | `IdentityProviderController@test` | `permission:iam.identity_provider.test` |

Constraint baseline:
- `id` uses `whereUuid` except `identity-providers/test`

### OAuth Clients

| Method | URI | Route Name | Controller Action | Permission Middleware |
| --- | --- | --- | --- | --- |
| `GET` | `api/iam/oauth-clients` | `iam.oauth-clients.index` | `OAuthClientController@index` | `permission:iam.oauth_client.index` |
| `GET` | `api/iam/oauth-clients/{id}` | `iam.oauth-clients.show` | `OAuthClientController@show` | `permission:iam.oauth_client.show` |
| `POST` | `api/iam/oauth-clients` | `iam.oauth-clients.store` | `OAuthClientController@store` | `permission:iam.oauth_client.store` |
| `PUT` | `api/iam/oauth-clients/{id}` | `iam.oauth-clients.update` | `OAuthClientController@update` | `permission:iam.oauth_client.update` |
| `POST` | `api/iam/oauth-clients/{id}/activate` | `iam.oauth-clients.activate` | `OAuthClientController@activate` | `permission:iam.oauth_client.activate` |
| `POST` | `api/iam/oauth-clients/{id}/deactivate` | `iam.oauth-clients.deactivate` | `OAuthClientController@deactivate` | `permission:iam.oauth_client.deactivate` |
| `POST` | `api/iam/oauth-clients/{id}/revoke` | `iam.oauth-clients.revoke` | `OAuthClientController@revoke` | `permission:iam.oauth_client.revoke` |
| `POST` | `api/iam/oauth-clients/{id}/rotate-secret` | `iam.oauth-clients.rotate-secret` | `OAuthClientController@rotateSecret` | `permission:iam.oauth_client.rotate_secret` |
| `DELETE` | `api/iam/oauth-clients/{id}` | `iam.oauth-clients.destroy` | `OAuthClientController@destroy` | `permission:iam.oauth_client.destroy` |
| `POST` | `api/iam/oauth-clients/{id}/restore` | `iam.oauth-clients.restore` | `OAuthClientController@restore` | `permission:iam.oauth_client.restore` |

Constraint baseline:
- `id` uses `whereUuid`

### Audit and Security Events

| Method | URI | Route Name | Controller Action | Permission Middleware |
| --- | --- | --- | --- | --- |
| `GET` | `api/iam/audit-events` | `iam.audit-events.index` | `AuditEventController@index` | `permission:iam.audit_event.index` |
| `GET` | `api/iam/security-events` | `iam.security-events.index` | `SecurityEventController@index` | `permission:iam.security_event.index` |

## Shared-Prefix Passport Routes

These routes appear in `route:list --path=api/iam` because Passport is configured under the same runtime prefix. They are not owned by IAM presentation route files, but they are part of the live baseline for route equivalence checks.

| Method | URI | Route Name | Controller Action |
| --- | --- | --- | --- |
| `GET` | `api/iam/oauth/authorize` | `passport.authorizations.authorize` | `Laravel\Passport\Http\Controllers\AuthorizationController@authorize` |
| `POST` | `api/iam/oauth/authorize` | `passport.authorizations.approve` | `Laravel\Passport\Http\Controllers\ApproveAuthorizationController@approve` |
| `DELETE` | `api/iam/oauth/authorize` | `passport.authorizations.deny` | `Laravel\Passport\Http\Controllers\DenyAuthorizationController@deny` |
| `GET` | `api/iam/oauth/device` | `passport.device` | `Laravel\Passport\Http\Controllers\DeviceUserCodeController` |
| `GET` | `api/iam/oauth/device/authorize` | `passport.device.authorizations.authorize` | `Laravel\Passport\Http\Controllers\DeviceAuthorizationController` |
| `POST` | `api/iam/oauth/device/authorize` | `passport.device.authorizations.approve` | `Laravel\Passport\Http\Controllers\ApproveDeviceAuthorizationController` |
| `DELETE` | `api/iam/oauth/device/authorize` | `passport.device.authorizations.deny` | `Laravel\Passport\Http\Controllers\DenyDeviceAuthorizationController` |
| `POST` | `api/iam/oauth/device/code` | `passport.device.code` | `Laravel\Passport\Http\Controllers\DeviceCodeController` |
| `POST` | `api/iam/oauth/token` | `passport.token` | `Laravel\Passport\Http\Controllers\AccessTokenController@issueToken` |
| `POST` | `api/iam/oauth/token/refresh` | `passport.token.refresh` | `Laravel\Passport\Http\Controllers\TransientTokenController@refresh` |

## Controller Method Review Baseline

- Every public IAM controller endpoint method is backed by at least one registered IAM route.
- No extra public non-route endpoint method was found beyond framework constructors.
- Legacy aliases are preserved and explicitly documented in route files:
  - `iam.oauth.tokens.refresh-legacy`
  - `iam.sso.redirect`
  - `iam.sso.callback`
