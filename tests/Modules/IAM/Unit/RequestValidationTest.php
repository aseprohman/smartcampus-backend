<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\PasswordPolicyService;
use App\Modules\IAM\Presentation\Http\Requests\IndexAccessScopeTypeRequest;
use App\Modules\IAM\Presentation\Http\Requests\IndexAuditEventRequest;
use App\Modules\IAM\Presentation\Http\Requests\IndexIdentityProviderRequest;
use App\Modules\IAM\Presentation\Http\Requests\IndexOAuthClientRequest;
use App\Modules\IAM\Presentation\Http\Requests\IndexOAuthScopeRequest;
use App\Modules\IAM\Presentation\Http\Requests\IndexPasswordPolicyRequest;
use App\Modules\IAM\Presentation\Http\Requests\IndexPermissionRequest;
use App\Modules\IAM\Presentation\Http\Requests\IndexRoleRequest;
use App\Modules\IAM\Presentation\Http\Requests\IndexRoutePermissionRequest;
use App\Modules\IAM\Presentation\Http\Requests\IndexSecurityEventRequest;
use App\Modules\IAM\Presentation\Http\Requests\IndexSessionRequest;
use App\Modules\IAM\Presentation\Http\Requests\IndexUserRequest;
use App\Modules\IAM\Presentation\Http\Requests\LoginRequest;
use App\Modules\IAM\Presentation\Http\Requests\ManageIdentityProviderLifecycleRequest;
use App\Modules\IAM\Presentation\Http\Requests\ManageOAuthClientLifecycleRequest;
use App\Modules\IAM\Presentation\Http\Requests\RefreshTokenRequest;
use App\Modules\IAM\Presentation\Http\Requests\StoreAccessScopeTypeRequest;
use App\Modules\IAM\Presentation\Http\Requests\StoreIdentityProviderRequest;
use App\Modules\IAM\Presentation\Http\Requests\StoreOAuthScopeRequest;
use App\Modules\IAM\Presentation\Http\Requests\StorePasswordPolicyRequest;
use App\Modules\IAM\Presentation\Http\Requests\StorePermissionRequest;
use App\Modules\IAM\Presentation\Http\Requests\StoreRoleRequest;
use App\Modules\IAM\Presentation\Http\Requests\StoreUserRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdateAccessScopeTypeRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdateOAuthScopeRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdatePasswordPolicyRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdatePermissionRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdateRoleRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdateRoleAccessScopeRulesRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdateUserPermissionsRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdateUserProfileRequest;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\PresenceVerifierInterface;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;

final class RequestValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $container = new Container;
        $translator = new Translator(new ArrayLoader, 'en');
        $validatorFactory = new Factory($translator);
        $validatorFactory->setPresenceVerifier(new class implements PresenceVerifierInterface
        {
            public function getCount($collection, $column, $value, $excludeId = null, $idColumn = null, array $extra = []): int
            {
                if ($column === 'id' && in_array($collection, [
                    'iam_password_policies',
                    'iam_roles',
                    'iam_permissions',
                    'iam_access_scope_types',
                    'iam_identity_providers',
                ], true)) {
                    return 1;
                }

                return 0;
            }

            public function getMultiCount($collection, $column, array $values, array $extra = []): int
            {
                return 0;
            }
        });
        $container->instance('config', new class
        {
            public function get(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    'core.api.max_per_page' => 10000000,
                    'iam.password_min_length' => 8,
                    'iam.password_require_symbols' => false,
                    default => $default,
                };
            }
        });
        $container->instance('validator', $validatorFactory);
        $container->singleton(PasswordPolicyService::class, PasswordPolicyService::class);

        Container::setInstance($container);
        Facade::setFacadeApplication($container);
    }

    public function test_store_user_request_normalizes_and_converts_to_dto(): void
    {
        $request = $this->validateRequest(StoreUserRequest::class, [
            'username' => 'Admin.User',
            'email' => 'ADMIN@EXAMPLE.COM',
            'password' => 'Secret123',
            'status' => 'active',
        ]);

        $dto = $request->toData();

        self::assertSame('admin.user', $dto->username);
        self::assertSame('admin@example.com', $dto->email);
        self::assertSame('Secret123', $dto->password);
    }

    public function test_store_user_request_rejects_sensitive_fields(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(StoreUserRequest::class, [
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => 'Secret123',
            'is_system' => true,
        ]);
    }

    public function test_store_identity_provider_request_allows_plain_client_secret_and_blocks_encrypted_field(): void
    {
        $request = $this->validateRequest(StoreIdentityProviderRequest::class, [
            'code' => 'GOOGLE-OIDC',
            'name' => 'Google',
            'type' => 'OIDC',
            'client_id' => 'google-client-id',
            'client_secret' => 'plain-secret',
            'authorization_url' => 'https://accounts.example.com/auth',
            'token_url' => 'https://accounts.example.com/token',
        ]);

        $dto = $request->toData();

        self::assertSame('google-oidc', $dto->code);
        self::assertSame('plain-secret', $dto->clientSecret);

        $this->expectException(ValidationException::class);
        $this->validateRequest(StoreIdentityProviderRequest::class, [
            'code' => 'google',
            'name' => 'Google',
            'type' => 'oidc',
            'client_secret_encrypted' => 'should-not-pass',
        ]);
    }

    public function test_login_request_accepts_string_client_id_and_normalizes_identifier(): void
    {
        $request = $this->validateRequest(LoginRequest::class, [
            'identifier' => 'USER@EXAMPLE.COM',
            'identifier_type' => 'EMAIL',
            'password' => 'Secret123',
            'client_id' => 'public-client-app',
            'guard' => 'API',
        ]);

        $dto = $request->toData();

        self::assertSame('user@example.com', $dto->identifier);
        self::assertSame('email', $dto->identifierType);
        self::assertSame('public-client-app', $dto->clientId);
        self::assertSame('api', $dto->guard);
    }

    public function test_login_request_autodetects_email_identifier_type_when_missing(): void
    {
        $request = $this->validateRequest(LoginRequest::class, [
            'identifier' => 'USER@EXAMPLE.COM',
            'password' => 'Secret123',
        ]);

        $dto = $request->toData();

        self::assertSame('user@example.com', $dto->identifier);
        self::assertSame('email', $dto->identifierType);
    }

    public function test_login_request_defaults_to_username_identifier_type_when_missing(): void
    {
        $request = $this->validateRequest(LoginRequest::class, [
            'identifier' => 'Admin.User',
            'password' => 'Secret123',
        ]);

        $dto = $request->toData();

        self::assertSame('admin.user', $dto->identifier);
        self::assertSame('username', $dto->identifierType);
    }

    public function test_login_request_allows_missing_client_id_for_first_party_login(): void
    {
        $request = $this->validateRequest(LoginRequest::class, [
            'identifier' => 'first.party',
            'password' => 'Secret123',
            'device_name' => ' Mobile App ',
            'platform' => 'ANDROID',
        ]);

        $dto = $request->toData();

        self::assertNull($dto->clientId);
        self::assertSame('Mobile App', $dto->deviceName);
        self::assertSame('android', $request->validated('platform'));
    }

    public function test_login_request_rejects_client_secret_payload(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(LoginRequest::class, [
            'identifier' => 'first.party',
            'password' => 'Secret123',
            'client_secret' => 'must-not-pass',
        ]);
    }

    public function test_refresh_token_request_treats_refresh_token_as_opaque_string(): void
    {
        $request = $this->validateRequest(RefreshTokenRequest::class, [
            'refresh_token' => ' opaque-refresh-token-value ',
            'client_id' => 'public-client-app',
            'guard' => 'API',
            'device_name' => ' Mobile App ',
        ]);

        self::assertSame([
            'refresh_token' => 'opaque-refresh-token-value',
            'client_id' => 'public-client-app',
            'guard' => 'api',
            'device_name' => 'Mobile App',
        ], $request->toData());
    }

    public function test_refresh_token_request_rejects_client_secret_payload(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(RefreshTokenRequest::class, [
            'refresh_token' => 'opaque-refresh-token-value',
            'client_secret' => 'must-not-pass',
        ]);
    }

    public function test_update_user_permissions_request_builds_payload(): void
    {
        $request = $this->validateRequest(UpdateUserPermissionsRequest::class, [
            'permissions' => [
                [
                    'permission_id' => '11111111-1111-1111-1111-111111111111',
                    'is_allowed' => true,
                ],
                [
                    'permission_id' => '22222222-2222-2222-2222-222222222222',
                    'is_allowed' => false,
                ],
            ],
        ], 'PUT');

        self::assertSame([
            [
                'permission_id' => '11111111-1111-1111-1111-111111111111',
                'is_allowed' => true,
            ],
            [
                'permission_id' => '22222222-2222-2222-2222-222222222222',
                'is_allowed' => false,
            ],
        ], $request->permissionPayload());
    }

    public function test_update_user_permissions_request_rejects_duplicate_permission_ids(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(UpdateUserPermissionsRequest::class, [
            'permissions' => [
                [
                    'permission_id' => '11111111-1111-1111-1111-111111111111',
                    'is_allowed' => true,
                ],
                [
                    'permission_id' => '11111111-1111-1111-1111-111111111111',
                    'is_allowed' => false,
                ],
            ],
        ], 'PUT');
    }

    public function test_update_role_access_scope_rules_request_builds_payload(): void
    {
        $request = $this->validateRequest(UpdateRoleAccessScopeRulesRequest::class, [
            'access_scope_type_ids' => [
                '11111111-1111-1111-1111-111111111111',
                '22222222-2222-2222-2222-222222222222',
            ],
        ], 'PUT');

        self::assertSame([
            'access_scope_type_ids' => [
                '11111111-1111-1111-1111-111111111111',
                '22222222-2222-2222-2222-222222222222',
            ],
        ], $request->toData());
    }

    public function test_update_role_access_scope_rules_request_rejects_duplicate_ids(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(UpdateRoleAccessScopeRulesRequest::class, [
            'access_scope_type_ids' => [
                '11111111-1111-1111-1111-111111111111',
                '11111111-1111-1111-1111-111111111111',
            ],
        ], 'PUT');
    }

    public function test_update_user_profile_request_builds_payload_and_blocks_avatar_path(): void
    {
        $request = $this->validateRequest(UpdateUserProfileRequest::class, [
            'first_name' => ' Super ',
            'last_name' => ' Admin ',
            'phone' => ' 08123456789 ',
            'locale' => ' id ',
            'timezone' => ' Asia/Jakarta ',
            'bio' => ' Campus admin ',
            'metadata' => ['source' => 'web'],
        ], 'PUT');

        self::assertSame([
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'phone' => '08123456789',
            'bio' => 'Campus admin',
            'locale' => 'id',
            'timezone' => 'Asia/Jakarta',
            'metadata' => ['source' => 'web'],
        ], $request->profileData());

        $this->expectException(ValidationException::class);

        $this->validateRequest(UpdateUserProfileRequest::class, [
            'avatar_path' => '/storage/avatar.png',
        ], 'PUT');
    }

    public function test_manage_oauth_client_lifecycle_request_accepts_reason_and_blocks_secret_fields(): void
    {
        $request = $this->validateRequest(ManageOAuthClientLifecycleRequest::class, [
            'reason' => ' Rotating access surface ',
        ], 'POST');

        self::assertSame('Rotating access surface', $request->reason());

        $this->expectException(ValidationException::class);

        $this->validateRequest(ManageOAuthClientLifecycleRequest::class, [
            'client_secret' => 'should-not-pass',
        ], 'POST');
    }

    public function test_manage_identity_provider_lifecycle_request_accepts_reason_and_blocks_secret_fields(): void
    {
        $request = $this->validateRequest(ManageIdentityProviderLifecycleRequest::class, [
            'reason' => ' Sunset legacy provider ',
        ], 'POST');

        self::assertSame('Sunset legacy provider', $request->reason());

        $this->expectException(ValidationException::class);

        $this->validateRequest(ManageIdentityProviderLifecycleRequest::class, [
            'client_secret_encrypted' => 'should-not-pass',
        ], 'POST');
    }

    public function test_store_password_policy_request_normalizes_code_and_maps_to_dto(): void
    {
        $request = $this->validateRequest(StorePasswordPolicyRequest::class, [
            'code' => ' CAMPUS.DEFAULT ',
            'name' => 'Campus Default',
            'min_length' => 10,
            'max_length' => 32,
            'require_uppercase' => true,
            'require_numbers' => true,
            'status' => 'active',
            'is_default' => true,
            'metadata' => [
                'channel' => 'web',
            ],
        ]);

        $dto = $request->toData();

        self::assertSame('campus.default', $dto->code);
        self::assertSame('Campus Default', $dto->name);
        self::assertSame(10, $dto->minLength);
        self::assertSame(32, $dto->maxLength);
        self::assertTrue($dto->requireUppercase);
        self::assertTrue($dto->requireNumbers);
        self::assertSame('active', $dto->status);
        self::assertTrue($dto->isDefault);
        self::assertSame(['channel' => 'web'], $dto->metadata);
    }

    public function test_password_policy_requests_reject_prohibited_fields_and_invalid_status(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(StorePasswordPolicyRequest::class, [
            'code' => 'campus.default',
            'name' => 'Campus Default',
            'min_length' => 8,
            'created_by' => 'should-not-pass',
        ]);
    }

    public function test_update_password_policy_request_rejects_invalid_status(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(UpdatePasswordPolicyRequest::class, [
            'status' => 'archived',
        ], 'PUT');
    }

    public function test_store_access_scope_type_request_normalizes_code_and_maps_to_dto(): void
    {
        $request = $this->validateRequest(StoreAccessScopeTypeRequest::class, [
            'code' => ' CAMPUS_SCOPE ',
            'name' => 'Campus Scope',
            'description' => 'Campus scoped access.',
            'status' => 'disabled',
            'sort_order' => 20,
            'metadata' => ['level' => 'campus'],
        ]);

        $dto = $request->toData();

        self::assertSame('campus_scope', $dto->code);
        self::assertSame('Campus Scope', $dto->name);
        self::assertSame('disabled', $dto->status);
        self::assertSame(20, $dto->sortOrder);
        self::assertSame(['level' => 'campus'], $dto->metadata);
    }

    public function test_access_scope_type_requests_reject_prohibited_fields_and_invalid_status(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(StoreAccessScopeTypeRequest::class, [
            'code' => 'campus_scope',
            'name' => 'Campus Scope',
            'is_system' => true,
        ]);
    }

    public function test_update_access_scope_type_request_rejects_invalid_status(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(UpdateAccessScopeTypeRequest::class, [
            'status' => 'archived',
        ], 'PUT');
    }

    public function test_index_access_scope_type_request_builds_filter_dto(): void
    {
        $request = $this->validateRequest(IndexAccessScopeTypeRequest::class, [
            'search' => ' Campus ',
            'status' => 'ACTIVE',
            'is_system' => '1',
            'sort_by' => 'sort_order',
            'sort_direction' => 'desc',
            'page' => 2,
            'per_page' => 25,
        ], 'GET');

        $dto = $request->toData();

        self::assertSame('campus', $dto->search);
        self::assertSame('active', $dto->filters['status']);
        self::assertTrue($dto->filters['is_system']);
        self::assertSame('sort_order', $dto->sortBy);
        self::assertSame('desc', $dto->sortDirection);
        self::assertSame(2, $dto->page);
        self::assertSame(25, $dto->perPage);
    }

    public function test_index_password_policy_request_builds_filter_dto(): void
    {
        $request = $this->validateRequest(IndexPasswordPolicyRequest::class, [
            'search' => ' Campus ',
            'code' => ' CAMPUS.DEFAULT ',
            'status' => 'ACTIVE',
            'is_default' => '1',
            'active' => '1',
            'sort_by' => 'code',
            'sort_direction' => 'desc',
            'page' => 2,
            'per_page' => 25,
        ], 'GET');

        $dto = $request->toData();

        self::assertSame('campus', $dto->search);
        self::assertSame('campus.default', $dto->filters['code']);
        self::assertSame('active', $dto->filters['status']);
        self::assertTrue($dto->filters['is_default']);
        self::assertTrue($dto->filters['active']);
        self::assertSame('code', $dto->sortBy);
        self::assertSame('desc', $dto->sortDirection);
        self::assertSame(2, $dto->page);
        self::assertSame(25, $dto->perPage);
    }

    public function test_store_oauth_scope_request_normalizes_code_and_maps_to_dto(): void
    {
        $request = $this->validateRequest(StoreOAuthScopeRequest::class, [
            'code' => ' IAM.READ ',
            'name' => 'IAM Read',
            'description' => 'Read IAM resources.',
            'status' => 'disabled',
            'is_default' => true,
            'metadata' => ['type' => 'system'],
        ]);

        $dto = $request->toData();

        self::assertSame('iam.read', $dto->code);
        self::assertSame('IAM Read', $dto->name);
        self::assertSame('disabled', $dto->status);
        self::assertTrue($dto->isDefault);
        self::assertSame(['type' => 'system'], $dto->metadata);
    }

    public function test_oauth_scope_requests_reject_prohibited_fields_and_invalid_status(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(StoreOAuthScopeRequest::class, [
            'code' => 'iam.read',
            'name' => 'IAM Read',
            'is_system' => true,
        ]);
    }

    public function test_update_oauth_scope_request_rejects_invalid_status(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(UpdateOAuthScopeRequest::class, [
            'status' => 'archived',
        ], 'PUT');
    }

    public function test_index_oauth_scope_request_builds_filter_dto(): void
    {
        $request = $this->validateRequest(IndexOAuthScopeRequest::class, [
            'search' => ' IAM ',
            'status' => 'ACTIVE',
            'is_default' => '1',
            'sort_by' => 'code',
            'sort_direction' => 'desc',
            'page' => 3,
            'per_page' => 30,
        ], 'GET');

        $dto = $request->toData();

        self::assertSame('iam', $dto->search);
        self::assertSame('active', $dto->filters['status']);
        self::assertTrue($dto->filters['is_default']);
        self::assertSame('code', $dto->sortBy);
        self::assertSame('desc', $dto->sortDirection);
        self::assertSame(3, $dto->page);
        self::assertSame(30, $dto->perPage);
    }

    public function test_index_audit_event_request_builds_filter_dto_and_rejects_invalid_sort(): void
    {
        $request = $this->validateRequest(IndexAuditEventRequest::class, [
            'search' => ' login ',
            'filters' => [
                'status' => ' success ',
            ],
            'sort_by' => 'occurred_at',
            'sort_direction' => 'asc',
            'page' => 2,
            'per_page' => 20,
        ], 'GET');

        $dto = $request->toData();

        self::assertSame('login', $dto->search);
        self::assertSame('success', $dto->filters['status']);
        self::assertSame('occurred_at', $dto->sortBy);
        self::assertSame('asc', $dto->sortDirection);
        self::assertSame(2, $dto->page);
        self::assertSame(20, $dto->perPage);

        $this->expectException(ValidationException::class);
        $this->validateRequest(IndexAuditEventRequest::class, [
            'sort_by' => 'drop_table',
        ], 'GET');
    }

    public function test_index_security_event_request_builds_filter_dto_and_rejects_invalid_sort(): void
    {
        $request = $this->validateRequest(IndexSecurityEventRequest::class, [
            'search' => ' login ',
            'filters' => [
                'status' => ' success ',
                'ip_address' => ' 127.0.0.1 ',
            ],
            'sort_by' => 'occurred_at',
            'sort_direction' => 'asc',
            'page' => 2,
            'per_page' => 20,
        ], 'GET');

        $dto = $request->toData();

        self::assertSame('login', $dto->search);
        self::assertSame('success', $dto->filters['status']);
        self::assertSame('127.0.0.1', $dto->filters['ip_address']);
        self::assertSame('occurred_at', $dto->sortBy);
        self::assertSame('asc', $dto->sortDirection);
        self::assertSame(2, $dto->page);
        self::assertSame(20, $dto->perPage);

        $this->expectException(ValidationException::class);
        $this->validateRequest(IndexSecurityEventRequest::class, [
            'sort_by' => 'drop_table',
        ], 'GET');
    }

    public function test_index_user_request_builds_filter_payload(): void
    {
        $request = $this->validateRequest(IndexUserRequest::class, [
            'search' => ' Admin ',
            'status' => 'ACTIVE',
            'is_assignable' => '1',
            'human' => '1',
            'sort_by' => 'username',
            'sort_direction' => 'desc',
            'page' => 2,
            'per_page' => 30,
        ], 'GET');

        self::assertSame('admin', $request->toFilterData()['search']);
        self::assertSame('active', $request->toFilterData()['status']);
        self::assertTrue($request->toFilterData()['is_assignable']);
        self::assertTrue($request->toFilterData()['human']);
    }

    public function test_index_role_permission_and_session_requests_build_filter_payloads(): void
    {
        $roleRequest = $this->validateRequest(IndexRoleRequest::class, [
            'search' => ' Security ',
            'status' => 'ACTIVE',
            'is_system' => '0',
            'sort_by' => 'code',
            'sort_direction' => 'desc',
        ], 'GET');
        $permissionRequest = $this->validateRequest(IndexPermissionRequest::class, [
            'module' => ' IAM ',
            'category' => ' MANAGEMENT ',
            'status' => 'ACTIVE',
            'sort_by' => 'name',
            'sort_direction' => 'asc',
        ], 'GET');
        $sessionRequest = $this->validateRequest(IndexSessionRequest::class, [
            'guard' => ' API ',
            'active' => '1',
            'sort_by' => 'last_activity_at',
            'sort_direction' => 'desc',
        ], 'GET');

        self::assertSame('security', $roleRequest->toFilterData()['search']);
        self::assertSame('security', $roleRequest->toData()->search);
        self::assertSame('active', $roleRequest->toData()->filters['status']);
        self::assertFalse($roleRequest->toData()->filters['is_system']);
        self::assertSame('iam', $permissionRequest->toFilterData()['module']);
        self::assertSame('management', $permissionRequest->toFilterData()['category']);
        self::assertSame('iam', $permissionRequest->toData()->filters['module']);
        self::assertSame('management', $permissionRequest->toData()->filters['category']);
        self::assertSame('active', $permissionRequest->toData()->filters['status']);
        self::assertSame('api', $sessionRequest->toFilterData()['guard']);
        self::assertTrue($sessionRequest->toFilterData()['active']);
    }

    public function test_index_permission_request_accepts_nested_sort_alias(): void
    {
        $request = $this->validateRequest(IndexPermissionRequest::class, [
            'sort_by' => 'SYSTEM_MODULE.MODULE',
            'sort_direction' => 'DESC',
        ], 'GET');

        self::assertSame('system_module.module', $request->toData()->sortBy);
        self::assertSame('desc', $request->toData()->sortDirection);
    }

    public function test_store_permission_request_normalizes_filterable_fields_and_maps_to_dto(): void
    {
        $request = $this->validateRequest(StorePermissionRequest::class, [
            'name' => 'Campus Permission Group',
            'description' => ' Permission group for campus routes ',
            'module' => ' IAM ',
            'category' => ' MANAGEMENT ',
            'status' => 'ACTIVE',
            'is_assignable' => true,
            'metadata' => ['kind' => 'custom'],
        ]);

        $dto = $request->toData();

        self::assertSame('Campus Permission Group', $dto->name);
        self::assertSame(' Permission group for campus routes ', $dto->description);
        self::assertSame('iam', $dto->module);
        self::assertSame('management', $dto->category);
        self::assertSame('active', $dto->status);
        self::assertTrue($dto->isAssignable);
        self::assertSame(['kind' => 'custom'], $dto->metadata);
    }

    public function test_store_permission_request_rejects_sensitive_fields(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(StorePermissionRequest::class, [
            'name' => 'Campus Permission Group',
            'is_system' => true,
        ]);
    }

    public function test_update_permission_request_normalizes_filterable_fields_and_maps_to_dto(): void
    {
        $request = $this->validateRequest(UpdatePermissionRequest::class, [
            'module' => ' IAM ',
            'category' => ' MANAGEMENT ',
            'status' => 'INACTIVE',
            'is_assignable' => false,
        ], 'PUT');

        $dto = $request->toData();

        self::assertSame('iam', $dto->module);
        self::assertSame('management', $dto->category);
        self::assertSame('inactive', $dto->status);
        self::assertFalse($dto->isAssignable);
    }

    public function test_update_permission_request_rejects_invalid_status(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(UpdatePermissionRequest::class, [
            'status' => 'archived',
        ], 'PUT');
    }

    public function test_store_role_request_normalizes_code_and_maps_to_dto(): void
    {
        $request = $this->validateRequest(StoreRoleRequest::class, [
            'code' => ' CAMPUS.ADMIN ',
            'name' => 'Campus Admin',
            'description' => '  Role admin kampus  ',
            'status' => 'active',
            'is_assignable' => true,
            'metadata' => ['scope' => 'campus'],
        ]);

        $dto = $request->toData();

        self::assertSame('campus.admin', $dto->code);
        self::assertSame('Campus Admin', $dto->name);
        self::assertSame('  Role admin kampus  ', $dto->description);
        self::assertSame('active', $dto->status);
        self::assertTrue($dto->isAssignable);
        self::assertSame(['scope' => 'campus'], $dto->metadata);
    }

    public function test_role_requests_reject_prohibited_fields_and_invalid_status(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(StoreRoleRequest::class, [
            'code' => 'campus.admin',
            'name' => 'Campus Admin',
            'created_by' => 'should-not-pass',
        ]);
    }

    public function test_update_role_request_rejects_invalid_status(): void
    {
        $this->expectException(ValidationException::class);

        $this->validateRequest(UpdateRoleRequest::class, [
            'status' => 'archived',
        ], 'PUT');
    }

    public function test_update_role_request_maps_is_system_to_dto(): void
    {
        $request = $this->validateRequest(UpdateRoleRequest::class, [
            'is_system' => true,
            'is_assignable' => false,
        ], 'PUT');

        $dto = $request->toData();

        self::assertTrue($dto->isSystem);
        self::assertFalse($dto->isAssignable);
    }

    public function test_index_oauth_identity_and_route_permission_requests_build_filter_payloads(): void
    {
        $oauthClientRequest = $this->validateRequest(IndexOAuthClientRequest::class, [
            'search' => ' Mobile ',
            'status' => 'ACTIVE',
            'pkce_required' => '1',
            'sort_by' => 'name',
            'sort_direction' => 'desc',
        ], 'GET');
        $identityProviderRequest = $this->validateRequest(IndexIdentityProviderRequest::class, [
            'code' => ' GOOGLE ',
            'status' => 'ACTIVE',
            'type' => 'OIDC',
            'active' => '1',
            'sort_by' => 'code',
            'sort_direction' => 'asc',
        ], 'GET');
        $routePermissionRequest = $this->validateRequest(IndexRoutePermissionRequest::class, [
            'method' => ' get ',
            'permission_code' => ' IAM.USER.INDEX ',
            'sort_by' => 'method',
            'sort_direction' => 'asc',
        ], 'GET');

        self::assertSame('mobile', $oauthClientRequest->toFilterData()['search']);
        self::assertTrue($oauthClientRequest->toFilterData()['pkce_required']);
        self::assertSame('google', $identityProviderRequest->toFilterData()['code']);
        self::assertSame('oidc', $identityProviderRequest->toFilterData()['type']);
        self::assertSame('get', $routePermissionRequest->toFilterData()['method']);
        self::assertSame('iam.user.index', $routePermissionRequest->toFilterData()['permission_code']);
    }

    public function test_start_sso_login_request_validates_redirect_uri_and_platform_when_available(): void
    {
        $requestClass = 'App\\Modules\\IAM\\Presentation\\Http\\Requests\\StartSsoLoginRequest';

        if (! class_exists($requestClass)) {
            $this->markTestSkipped('Start SSO login request is not registered yet.');
        }

        $request = $this->validateRequest($requestClass, [
            'redirect_uri' => 'https://spa.example.test/auth/callback',
            'client_id' => 'frontend-web',
            'device_name' => ' Atlas Tablet ',
            'platform' => 'MOBILE',
            'return_url' => 'https://spa.example.test/return',
        ], 'POST');

        self::assertSame('https://spa.example.test/auth/callback', $request->validated('redirect_uri'));
        self::assertSame('frontend-web', $request->validated('client_id'));
        self::assertSame('Atlas Tablet', $request->validated('device_name'));
        self::assertSame('mobile', $request->validated('platform'));
        self::assertSame('https://spa.example.test/return', $request->validated('return_url'));
    }

    public function test_start_sso_login_request_rejects_invalid_redirect_uri_when_available(): void
    {
        $requestClass = 'App\\Modules\\IAM\\Presentation\\Http\\Requests\\StartSsoLoginRequest';

        if (! class_exists($requestClass)) {
            $this->markTestSkipped('Start SSO login request is not registered yet.');
        }

        $this->expectException(ValidationException::class);

        $this->validateRequest($requestClass, [
            'redirect_uri' => 'not-a-valid-url',
            'platform' => 'spa',
        ], 'POST');
    }

    public function test_sso_callback_request_requires_state_and_accepts_code_when_available(): void
    {
        $requestClass = 'App\\Modules\\IAM\\Presentation\\Http\\Requests\\SsoCallbackRequest';

        if (! class_exists($requestClass)) {
            $this->markTestSkipped('SSO callback request is not registered yet.');
        }

        $request = $this->validateRequest($requestClass, [
            'state' => ' sso-state ',
            'code' => ' auth-code ',
            'client_id' => ' web ',
            'device_name' => ' Pixel ',
            'platform' => 'ANDROID',
        ], 'GET');

        self::assertSame('sso-state', $request->validated('state'));
        self::assertSame('auth-code', $request->validated('code'));
        self::assertSame('web', $request->validated('client_id'));
        self::assertSame('Pixel', $request->validated('device_name'));
        self::assertSame('android', $request->validated('platform'));
    }

    public function test_sso_callback_request_rejects_missing_state_when_available(): void
    {
        $requestClass = 'App\\Modules\\IAM\\Presentation\\Http\\Requests\\SsoCallbackRequest';

        if (! class_exists($requestClass)) {
            $this->markTestSkipped('SSO callback request is not registered yet.');
        }

        $this->expectException(ValidationException::class);

        $this->validateRequest($requestClass, [
            'code' => 'auth-code',
        ], 'GET');
    }

    /**
     * @param  class-string<object>  $requestClass
     */
    private function validateRequest(string $requestClass, array $input, string $method = 'POST'): object
    {
        $request = $requestClass::create('/', $method, $input);

        $prepare = \Closure::bind(function (): void {
            $this->prepareForValidation();
        }, $request, $request);
        $prepare();

        /** @var Factory $factory */
        $factory = Container::getInstance()->make('validator');
        $validator = $factory->make($request->all(), $request->rules());

        if (method_exists($request, 'withValidator')) {
            $request->withValidator($validator);
        }

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $request->setValidator($validator);

        return $request;
    }
}
