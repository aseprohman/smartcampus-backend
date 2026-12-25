<?php

namespace Tests\Modules\IAM\Feature;

use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Passport\Client as PassportClient;
use Laravel\Passport\ClientRepository;

final class IamResponseShapeTest extends IamFeatureTestCase
{
    public function test_oauth_client_show_uses_standard_envelope_and_hides_secret_fields(): void
    {
        $actor = $this->createUser([
            'username' => 'response-shape-oauth',
            'email' => 'response-shape-oauth@example.test',
        ]);
        $managed = $this->createManagedOAuthClient();
        $this->grantRoutePermission($actor, 'iam.oauth_client.show', 'GET', 'api/iam/oauth-clients/{id}');

        $response = $this->actingAs($actor, 'api')->getJson("/api/iam/oauth-clients/{$managed['client']->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
                'meta',
            ])
            ->assertJsonMissingPath('data.client_secret')
            ->assertJsonMissingPath('data.client_secret_hash')
            ->assertJsonMissingPath('data.client_secret_encrypted');
    }

    public function test_identity_provider_show_uses_standard_envelope_and_hides_secret_fields(): void
    {
        $actor = $this->createUser([
            'username' => 'response-shape-idp',
            'email' => 'response-shape-idp@example.test',
        ]);
        $provider = $this->createIdentityProvider();
        $this->grantRoutePermission($actor, 'iam.identity_provider.show', 'GET', 'api/iam/identity-providers/{id}');

        $response = $this->actingAs($actor, 'api')->getJson("/api/iam/identity-providers/{$provider->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
                'meta',
            ])
            ->assertJsonMissingPath('data.client_secret')
            ->assertJsonMissingPath('data.client_secret_hash')
            ->assertJsonMissingPath('data.client_secret_encrypted');
    }

    public function test_session_show_uses_standard_envelope_and_hides_token_fields(): void
    {
        $actor = $this->createUser([
            'username' => 'response-shape-session',
            'email' => 'response-shape-session@example.test',
        ]);
        $sessionOwner = $this->createUser([
            'username' => 'response-shape-session-owner',
            'email' => 'response-shape-session-owner@example.test',
        ]);
        $client = $this->createClient([
            'client_id' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
            'name' => 'Response Shape Session Client',
        ]);

        $session = $this->createSession([
            'user_id' => (string) $sessionOwner->id,
            'client_id' => (string) $client->id,
            'metadata' => ['channel' => 'web'],
        ]);
        $session->load(['user', 'client']);

        $this->grantRoutePermission($actor, 'iam.session.show', 'GET', 'api/iam/sessions/{session}');

        $response = $this->actingAs($actor, 'api')->getJson("/api/iam/sessions/{$session->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
                'meta',
            ])
            ->assertJsonPath('data.id', (string) $session->id)
            ->assertJsonPath('data.client_id', (string) $client->id)
            ->assertJsonPath('data.user_id', (string) $sessionOwner->id)
            ->assertJsonPath('data.metadata.channel', 'web')
            ->assertJsonMissingPath('data.token')
            ->assertJsonMissingPath('data.token_hash')
            ->assertJsonMissingPath('data.user.password_hash')
            ->assertJsonMissingPath('data.client.client_secret_hash')
            ->assertJsonMissingPath('data.client.client_secret_encrypted');
    }

    /**
     * @return array{client: OAuthClient, passport_client: PassportClient}
     */
    private function createManagedOAuthClient(): array
    {
        $passportClient = app(ClientRepository::class)->createAuthorizationCodeGrantClient(
            'Response Shape OAuth Client',
            ['https://example.test/callback'],
            true
        );

        $client = new OAuthClient;
        $client->id = (string) $passportClient->getKey();
        $client->client_id = (string) $passportClient->getKey();
        $client->name = 'Response Shape OAuth Client';
        $client->type = 'confidential';
        $client->status = 'active';
        $client->client_secret_hash = Hash::make('super-secret');
        $client->grant_types = ['authorization_code'];
        $client->redirect_uris = ['https://example.test/callback'];
        $client->allowed_origins = ['https://example.test'];
        $client->save();

        return [
            'client' => $client,
            'passport_client' => $passportClient,
        ];
    }

    private function createIdentityProvider(): IamIdentityProviders
    {
        $provider = new IamIdentityProviders;
        $provider->id = (string) Str::uuid();
        $provider->code = 'response-shape-idp';
        $provider->name = 'Response Shape IdP';
        $provider->type = 'oidc';
        $provider->status = 'disabled';
        $provider->authorization_url = 'https://example.test/auth';
        $provider->token_url = 'https://example.test/token';
        $provider->client_id = 'response-shape-client';
        $provider->client_secret_encrypted = Crypt::encryptString('super-secret');
        $provider->save();

        return $provider;
    }

    private function grantRoutePermission(IamUsers $actor, string $permissionCode, string $method, string $uriPattern): void
    {
        $permission = IamPermissions::query()->where('code', $permissionCode)->first();

        if (! $permission instanceof IamPermissions) {
            $permission = new IamPermissions;
            $permission->id = (string) Str::uuid();
            $permission->code = $permissionCode;
            $permission->name = Str::headline(str_replace('.', ' ', $permissionCode));
            $permission->module = 'iam';
            $permission->category = 'management';
            $permission->status = 'active';
            $permission->is_system = false;
            $permission->is_assignable = true;
            $permission->save();
        }

        $routePermission = IamRoutesPermissions::query()
            ->where('method', strtoupper($method))
            ->where('uri_pattern', $uriPattern)
            ->first() ?? new IamRoutesPermissions;
        $routePermission->method = strtoupper($method);
        $routePermission->uri_pattern = $uriPattern;
        $routePermission->permission_id = (string) $permission->id;
        $routePermission->save();

        $role = new IamRoles;
        $role->id = (string) Str::uuid();
        $role->code = 'response-shape-role-'.Str::lower(Str::random(6));
        $role->name = 'Response Shape Role';
        $role->status = 'active';
        $role->is_system = false;
        $role->is_assignable = true;
        $role->save();

        $rolePermission = new IamRolePermissions;
        $rolePermission->role_id = (string) $role->id;
        $rolePermission->permission_id = (string) $permission->id;
        $rolePermission->save();

        $userRole = new IamUserRoles;
        $userRole->user_id = (string) $actor->id;
        $userRole->role_id = (string) $role->id;
        $userRole->save();
    }
}
