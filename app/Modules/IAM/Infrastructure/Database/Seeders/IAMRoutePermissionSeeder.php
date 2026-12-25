<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class IAMRoutePermissionSeeder extends Seeder
{
    /**
     * Fixed route-permission bindings required before runtime route sync is available.
     */
    private const ROUTE_PERMISSION_CATALOG = [
        ['method' => 'GET', 'uri_pattern' => 'api/survey/instrument-versions/question-bank', 'permission_code' => 'survey.instrument_versions.show'],
        ['method' => 'POST', 'uri_pattern' => 'api/akademik/krs/register/{krsMahasiswaId}/submit-workflow', 'permission_code' => 'akademik.krs.register.submit'],
        ['method' => 'GET', 'uri_pattern' => 'api/system/workflows/catalog', 'permission_code' => 'system.workflows.templates.view'],
        ['method' => 'GET', 'uri_pattern' => 'api/system/workflows/templates', 'permission_code' => 'system.workflows.templates.view'],
        ['method' => 'POST', 'uri_pattern' => 'api/system/workflows/templates', 'permission_code' => 'system.workflows.templates.create'],
        ['method' => 'GET', 'uri_pattern' => 'api/system/workflows/templates/{templateId}', 'permission_code' => 'system.workflows.templates.view'],
        ['method' => 'GET', 'uri_pattern' => 'api/system/workflows/versions/{versionId}/graph', 'permission_code' => 'system.workflows.templates.view'],
        ['method' => 'PUT', 'uri_pattern' => 'api/system/workflows/versions/{versionId}/graph', 'permission_code' => 'system.workflows.templates.update'],
        ['method' => 'POST', 'uri_pattern' => 'api/system/workflows/versions/{versionId}/validate', 'permission_code' => 'system.workflows.templates.update'],
        ['method' => 'POST', 'uri_pattern' => 'api/system/workflows/versions/{versionId}/publish', 'permission_code' => 'system.workflows.templates.publish'],
        ['method' => 'POST', 'uri_pattern' => 'api/system/workflows/versions/{versionId}/clone', 'permission_code' => 'system.workflows.templates.create'],
        ['method' => 'POST', 'uri_pattern' => 'api/system/workflows/versions/{versionId}/retire', 'permission_code' => 'system.workflows.templates.publish'],
        ['method' => 'GET', 'uri_pattern' => 'api/system/workflows/actor-resolvers', 'permission_code' => 'system.workflows.resolvers.view'],
        ['method' => 'POST', 'uri_pattern' => 'api/system/workflows/actor-resolvers', 'permission_code' => 'system.workflows.resolvers.manage'],
        ['method' => 'PUT', 'uri_pattern' => 'api/system/workflows/actor-resolvers/{resolverId}', 'permission_code' => 'system.workflows.resolvers.manage'],
        ['method' => 'POST', 'uri_pattern' => 'api/system/workflows/actor-resolvers/{resolverId}/preview', 'permission_code' => 'system.workflows.resolvers.manage'],
        ['method' => 'POST', 'uri_pattern' => 'api/system/workflows/actor-resolvers/{resolverId}/publish', 'permission_code' => 'system.workflows.resolvers.manage'],
        ['method' => 'POST', 'uri_pattern' => 'api/system/workflows/actor-resolvers/{resolverId}/retire', 'permission_code' => 'system.workflows.resolvers.manage'],
        ['method' => 'GET', 'uri_pattern' => 'api/system/workflows/instances', 'permission_code' => 'system.workflows.instances.view'],
        ['method' => 'POST', 'uri_pattern' => 'api/system/workflows/instances', 'permission_code' => 'system.workflows.instances.create'],
        ['method' => 'GET', 'uri_pattern' => 'api/system/workflows/instances/{instanceId}', 'permission_code' => 'system.workflows.instances.view'],
        ['method' => 'POST', 'uri_pattern' => 'api/system/workflows/instances/{instanceId}/submit', 'permission_code' => 'system.workflows.instances.submit'],
        ['method' => 'POST', 'uri_pattern' => 'api/system/workflows/instances/{instanceId}/cancel', 'permission_code' => 'system.workflows.instances.cancel'],
        ['method' => 'POST', 'uri_pattern' => 'api/system/workflows/instances/{instanceId}/retry', 'permission_code' => 'system.workflows.instances.retry'],
        ['method' => 'GET', 'uri_pattern' => 'api/system/workflows/inbox', 'permission_code' => 'system.workflows.inbox.view'],
        ['method' => 'POST', 'uri_pattern' => 'api/system/workflows/assignments/{assignmentId}/decision', 'permission_code' => 'system.workflows.inbox.decide'],
        ['method' => 'GET', 'uri_pattern' => 'api/dms/file-categories', 'permission_code' => 'dms.workspace.view'],
        ['method' => 'POST', 'uri_pattern' => 'api/dms/documents', 'permission_code' => 'dms.documents.store'],
        ['method' => 'GET', 'uri_pattern' => 'api/dms/jobs', 'permission_code' => 'dms.documents.status'],
        ['method' => 'GET', 'uri_pattern' => 'api/dms/documents/{fileId}/parse-status', 'permission_code' => 'dms.documents.status'],
        ['method' => 'POST', 'uri_pattern' => 'api/dms/similarity-search', 'permission_code' => 'dms.similarity.search'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/auth/logout', 'permission_code' => 'iam.auth.logout'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/oauth/tokens/revoke', 'permission_code' => 'iam.oauth.tokens.revoke'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/iam/oauth/tokens', 'permission_code' => 'iam.oauth.tokens.revoke'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/access-scope-types', 'permission_code' => 'iam.access_scope_type.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/access-scope-types/{accessScopeTypeId}', 'permission_code' => 'iam.access_scope_type.show'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/access-scope-types', 'permission_code' => 'iam.access_scope_type.store'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/access-scope-types/{accessScopeTypeId}', 'permission_code' => 'iam.access_scope_type.update'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/iam/access-scope-types/{accessScopeTypeId}', 'permission_code' => 'iam.access_scope_type.destroy'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/access-scope-types/{accessScopeTypeId}/activate', 'permission_code' => 'iam.access_scope_type.activate'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/access-scope-types/{accessScopeTypeId}/deactivate', 'permission_code' => 'iam.access_scope_type.deactivate'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/password-policies', 'permission_code' => 'iam.password_policy.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/password-policies/default', 'permission_code' => 'iam.password_policy.default'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/password-policies/default/active', 'permission_code' => 'iam.password_policy.active_default'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/password-policies/{passwordPolicyId}', 'permission_code' => 'iam.password_policy.show'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/password-policies', 'permission_code' => 'iam.password_policy.store'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/password-policies/{passwordPolicyId}', 'permission_code' => 'iam.password_policy.update'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/iam/password-policies/{passwordPolicyId}', 'permission_code' => 'iam.password_policy.destroy'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/password-policies/{passwordPolicyId}/set-default', 'permission_code' => 'iam.password_policy.set_default'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/password-policies/{passwordPolicyId}/activate', 'permission_code' => 'iam.password_policy.activate'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/password-policies/{passwordPolicyId}/deactivate', 'permission_code' => 'iam.password_policy.deactivate'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/oauth-scopes', 'permission_code' => 'iam.oauth_scope.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/oauth-scopes/{oauthScopeId}', 'permission_code' => 'iam.oauth_scope.show'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/oauth-scopes', 'permission_code' => 'iam.oauth_scope.store'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/oauth-scopes/{oauthScopeId}', 'permission_code' => 'iam.oauth_scope.update'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/iam/oauth-scopes/{oauthScopeId}', 'permission_code' => 'iam.oauth_scope.destroy'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/oauth-scopes/{oauthScopeId}/activate', 'permission_code' => 'iam.oauth_scope.activate'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/oauth-scopes/{oauthScopeId}/deactivate', 'permission_code' => 'iam.oauth_scope.deactivate'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/roles', 'permission_code' => 'iam.role.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/roles/{roleId}', 'permission_code' => 'iam.role.show'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/roles', 'permission_code' => 'iam.role.store'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/roles/{roleId}', 'permission_code' => 'iam.role.update'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/iam/roles/{roleId}', 'permission_code' => 'iam.role.destroy'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/roles/{roleId}/permissions', 'permission_code' => 'iam.role.permissions.replace'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/roles/{roleId}/permissions', 'permission_code' => 'iam.role.permissions.replace'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/role-permissions', 'permission_code' => 'iam.role_permission.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/role-permissions/{rolePermissionId}', 'permission_code' => 'iam.role_permission.show'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/role-permissions/bulk', 'permission_code' => 'iam.role_permission.bulk'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/role-permissions', 'permission_code' => 'iam.role_permission.store'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/role-permissions/{rolePermissionId}', 'permission_code' => 'iam.role_permission.update'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/iam/role-permissions/{rolePermissionId}', 'permission_code' => 'iam.role_permission.destroy'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/roles/{roleId}/access-scope-rules', 'permission_code' => 'iam.role.access_scope_rules.view'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/roles/{roleId}/access-scope-rules', 'permission_code' => 'iam.role.access_scope_rules.replace'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/permissions', 'permission_code' => 'iam.permission.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/permissions/{permissionId}', 'permission_code' => 'iam.permission.show'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/permissions', 'permission_code' => 'iam.permission.store'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/permissions/{permissionId}', 'permission_code' => 'iam.permission.update'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/iam/permissions/{permissionId}', 'permission_code' => 'iam.permission.destroy'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/routes-on-permissions', 'permission_code' => 'iam.routes_on_permissions.index'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/routes-on-permissions', 'permission_code' => 'iam.routes_on_permissions.store'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/iam/routes-on-permissions/{routesPermissionId}', 'permission_code' => 'iam.routes_on_permissions.delete'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/route-permissions', 'permission_code' => 'iam.route_permission.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/route-permissions/{routePermissionId}', 'permission_code' => 'iam.route_permission.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/route-permissions/lookup/{method}/{uriPattern}', 'permission_code' => 'iam.route_permission.lookup'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/route-permissions/sync', 'permission_code' => 'iam.route_permission.sync'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/sessions', 'permission_code' => 'iam.session.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/sessions/{session}', 'permission_code' => 'iam.session.show'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/iam/sessions/{session}', 'permission_code' => 'iam.session.destroy'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/users', 'permission_code' => 'iam.user.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/users/{userId}', 'permission_code' => 'iam.user.show'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/users', 'permission_code' => 'iam.user.store'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/users/{userId}', 'permission_code' => 'iam.user.update'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/iam/users/{userId}', 'permission_code' => 'iam.user.destroy'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/users/{userId}/activate', 'permission_code' => 'iam.user.activate'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/users/{userId}/deactivate', 'permission_code' => 'iam.user.deactivate'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/users/{userId}/lock', 'permission_code' => 'iam.user.lock'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/users/{userId}/unlock', 'permission_code' => 'iam.user.unlock'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/users/{userId}/roles', 'permission_code' => 'iam.user.roles.assign'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/users/{userId}/roles', 'permission_code' => 'iam.user.roles.replace'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/iam/users/{userId}/roles/{roleId}', 'permission_code' => 'iam.user.roles.revoke'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/users/{userId}/permissions', 'permission_code' => 'iam.user.permissions.view'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/users/{userId}/permissions', 'permission_code' => 'iam.user.permissions.replace'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/users/{userId}/profile', 'permission_code' => 'iam.user.profile.view'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/users/{userId}/profile', 'permission_code' => 'iam.user.profile.update'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/users/{userId}/scopes', 'permission_code' => 'iam.user.scopes.replace'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/users/{userId}/scopes', 'permission_code' => 'iam.user.scopes.replace'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/identity-providers', 'permission_code' => 'iam.identity_provider.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/identity-providers/{id}', 'permission_code' => 'iam.identity_provider.show'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/identity-providers', 'permission_code' => 'iam.identity_provider.store'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/identity-providers/{id}', 'permission_code' => 'iam.identity_provider.update'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/iam/identity-providers/{id}', 'permission_code' => 'iam.identity_provider.destroy'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/identity-providers/{id}/enable', 'permission_code' => 'iam.identity_provider.enable'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/identity-providers/{id}/disable', 'permission_code' => 'iam.identity_provider.disable'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/identity-providers/{id}/restore', 'permission_code' => 'iam.identity_provider.restore'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/identity-providers/test', 'permission_code' => 'iam.identity_provider.test'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/oauth-clients', 'permission_code' => 'iam.oauth_client.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/oauth-clients/{id}', 'permission_code' => 'iam.oauth_client.show'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/oauth-clients', 'permission_code' => 'iam.oauth_client.store'],
        ['method' => 'PUT', 'uri_pattern' => 'api/iam/oauth-clients/{id}', 'permission_code' => 'iam.oauth_client.update'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/oauth-clients/{id}/activate', 'permission_code' => 'iam.oauth_client.activate'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/oauth-clients/{id}/deactivate', 'permission_code' => 'iam.oauth_client.deactivate'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/oauth-clients/{id}/revoke', 'permission_code' => 'iam.oauth_client.revoke'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/oauth-clients/{id}/rotate-secret', 'permission_code' => 'iam.oauth_client.rotate_secret'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/iam/oauth-clients/{id}', 'permission_code' => 'iam.oauth_client.destroy'],
        ['method' => 'POST', 'uri_pattern' => 'api/iam/oauth-clients/{id}/restore', 'permission_code' => 'iam.oauth_client.restore'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/audit-events', 'permission_code' => 'iam.audit_event.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/iam/security-events', 'permission_code' => 'iam.security_event.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/dashboard', 'permission_code' => 'mahasiswa.me.dashboard.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/schedule', 'permission_code' => 'mahasiswa.me.schedule.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/schedule/widget', 'permission_code' => 'mahasiswa.me.schedule.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/schedule/classes', 'permission_code' => 'mahasiswa.me.schedule.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/study-plan', 'permission_code' => 'mahasiswa.me.schedule.index'],
        ['method' => 'POST', 'uri_pattern' => 'api/mahasiswa/me/study-plan', 'permission_code' => 'mahasiswa.me.schedule.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/study-plan/classes', 'permission_code' => 'mahasiswa.me.schedule.index'],
        ['method' => 'POST', 'uri_pattern' => 'api/mahasiswa/me/study-plan/courses', 'permission_code' => 'mahasiswa.me.schedule.index'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/mahasiswa/me/study-plan/courses/{studyPlanCourseId}', 'permission_code' => 'mahasiswa.me.schedule.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/calendar', 'permission_code' => 'mahasiswa.me.calendar.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/calendar/records', 'permission_code' => 'mahasiswa.me.calendar.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/profile', 'permission_code' => 'mahasiswa.me.profile.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/profile/detail', 'permission_code' => 'mahasiswa.me.profile.show'],
        ['method' => 'PUT', 'uri_pattern' => 'api/mahasiswa/me/profile', 'permission_code' => 'mahasiswa.me.profile.update'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/context', 'permission_code' => 'mahasiswa.me.context.show'],
        ['method' => 'POST', 'uri_pattern' => 'api/hr/profil/biodata-ortu', 'permission_code' => 'hr.profil.biodata.store'],
        ['method' => 'GET', 'uri_pattern' => 'api/lecturer/me/context', 'permission_code' => 'lecturer.me.context.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/lecturer/me/profile', 'permission_code' => 'lecturer.me.profile.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/lecturer/me/calendar/records', 'permission_code' => 'lecturer.me.calendar.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/lecturer/me/teaching-history', 'permission_code' => 'lecturer.me.teaching_history.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/lecturer/me/academic/workload', 'permission_code' => 'lecturer.me.academic_workload.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/lecturer/me/academic/courses', 'permission_code' => 'lecturer.me.academic_courses.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/lecturer/me/academic/rps', 'permission_code' => 'lecturer.me.academic_rps.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/lecturer/me/academic/rps/{rpsId}', 'permission_code' => 'lecturer.me.academic_rps.index'],
        ['method' => 'POST', 'uri_pattern' => 'api/lecturer/me/academic/rps', 'permission_code' => 'lecturer.me.academic_rps.manage'],
        ['method' => 'PUT', 'uri_pattern' => 'api/lecturer/me/academic/rps/{rpsId}', 'permission_code' => 'lecturer.me.academic_rps.manage'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/lecturer/me/academic/rps/{rpsId}', 'permission_code' => 'lecturer.me.academic_rps.manage'],
        ['method' => 'POST', 'uri_pattern' => 'api/lecturer/me/academic/rps/{rpsId}/submit', 'permission_code' => 'lecturer.me.academic_rps.submit'],
        ['method' => 'POST', 'uri_pattern' => 'api/lecturer/me/academic/rps/{rpsId}/meetings', 'permission_code' => 'lecturer.me.academic_rps.manage'],
        ['method' => 'PUT', 'uri_pattern' => 'api/lecturer/me/academic/rps/{rpsId}/meetings/{meetingId}', 'permission_code' => 'lecturer.me.academic_rps.manage'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/lecturer/me/academic/rps/{rpsId}/meetings/{meetingId}', 'permission_code' => 'lecturer.me.academic_rps.manage'],
        ['method' => 'POST', 'uri_pattern' => 'api/lecturer/me/academic/rps/{rpsId}/assessments', 'permission_code' => 'lecturer.me.academic_rps.manage'],
        ['method' => 'PUT', 'uri_pattern' => 'api/lecturer/me/academic/rps/{rpsId}/assessments/{assessmentId}', 'permission_code' => 'lecturer.me.academic_rps.manage'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/lecturer/me/academic/rps/{rpsId}/assessments/{assessmentId}', 'permission_code' => 'lecturer.me.academic_rps.manage'],
        ['method' => 'GET', 'uri_pattern' => 'api/lecturer/me/academic/history', 'permission_code' => 'lecturer.me.academic_history.index'],
        ['method' => 'POST', 'uri_pattern' => 'api/lecturer/me/advisory-chat/resolve', 'permission_code' => 'lecturer.me.advisory_chat.resolve'],
        ['method' => 'GET', 'uri_pattern' => 'api/lecturer/me/class-forums', 'permission_code' => 'lecturer.me.class_forums.index'],
        ['method' => 'POST', 'uri_pattern' => 'api/lecturer/me/class-forums', 'permission_code' => 'lecturer.me.class_forums.create'],
        ['method' => 'GET', 'uri_pattern' => 'api/lecturer/me/advisory-study-plans', 'permission_code' => 'lecturer.me.advisory_study_plans.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/lecturer/me/advisory-study-plans/{studyPlanId}', 'permission_code' => 'lecturer.me.advisory_study_plans.index'],
        ['method' => 'PATCH', 'uri_pattern' => 'api/lecturer/me/advisory-study-plans/{studyPlanId}', 'permission_code' => 'lecturer.me.advisory_study_plans.review'],
        ['method' => 'PATCH', 'uri_pattern' => 'api/lecturer/me/advisory-study-plans/{studyPlanId}/courses/{courseId}', 'permission_code' => 'lecturer.me.advisory_study_plans.review'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/family', 'permission_code' => 'mahasiswa.me.family.show'],
        ['method' => 'PUT', 'uri_pattern' => 'api/mahasiswa/me/family', 'permission_code' => 'mahasiswa.me.family.update'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/schools', 'permission_code' => 'mahasiswa.me.schools.index'],
        ['method' => 'POST', 'uri_pattern' => 'api/mahasiswa/me/schools', 'permission_code' => 'mahasiswa.me.schools.store'],
        ['method' => 'PUT', 'uri_pattern' => 'api/mahasiswa/me/schools/{schoolRef}', 'permission_code' => 'mahasiswa.me.schools.update'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/mahasiswa/me/schools/{schoolRef}', 'permission_code' => 'mahasiswa.me.schools.delete'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/documents', 'permission_code' => 'mahasiswa.me.documents.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/documents/categories', 'permission_code' => 'mahasiswa.me.documents.index'],
        ['method' => 'POST', 'uri_pattern' => 'api/mahasiswa/me/documents', 'permission_code' => 'mahasiswa.me.documents.store'],
        ['method' => 'POST', 'uri_pattern' => 'api/mahasiswa/me/documents/{documentRef}/replace', 'permission_code' => 'mahasiswa.me.documents.update'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/mahasiswa/me/documents/{documentRef}', 'permission_code' => 'mahasiswa.me.documents.delete'],
        ['method' => 'PUT', 'uri_pattern' => 'api/mahasiswa/me/password', 'permission_code' => 'mahasiswa.me.password.update'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/finance', 'permission_code' => 'mahasiswa.me.finance.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/finance/payments', 'permission_code' => 'mahasiswa.me.finance.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/finance/payments/{paymentId}/components', 'permission_code' => 'mahasiswa.me.finance.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/finance/bills', 'permission_code' => 'mahasiswa.me.finance.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/finance/bills/{academicPeriodId}/components', 'permission_code' => 'mahasiswa.me.finance.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/finance/card-flags', 'permission_code' => 'mahasiswa.me.finance.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/finance/payment-requirements', 'permission_code' => 'mahasiswa.me.finance.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/finance/payment/context', 'permission_code' => 'mahasiswa.me.finance.show'],
        ['method' => 'POST', 'uri_pattern' => 'api/mahasiswa/me/finance/payment/quote', 'permission_code' => 'mahasiswa.me.finance.payment.create'],
        ['method' => 'POST', 'uri_pattern' => 'api/mahasiswa/me/finance/payment/orders', 'permission_code' => 'mahasiswa.me.finance.payment.create'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/finance/payment/orders/{transactionId}', 'permission_code' => 'mahasiswa.me.finance.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/schedule/midterms', 'permission_code' => 'mahasiswa.me.schedule.midterms'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/schedule/finals', 'permission_code' => 'mahasiswa.me.schedule.finals'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/study-results', 'permission_code' => 'mahasiswa.me.study_results.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/study-results/summary', 'permission_code' => 'mahasiswa.me.study_results.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/study-results/courses', 'permission_code' => 'mahasiswa.me.study_results.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/transfer-credits', 'permission_code' => 'mahasiswa.me.transfer_credits.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/transcript', 'permission_code' => 'mahasiswa.me.transcript.show'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/notifications', 'permission_code' => 'mahasiswa.me.notifications.index'],
        ['method' => 'PATCH', 'uri_pattern' => 'api/mahasiswa/me/notifications/read-all', 'permission_code' => 'mahasiswa.me.notifications.update'],
        ['method' => 'PATCH', 'uri_pattern' => 'api/mahasiswa/me/notifications/{notificationRef}/read', 'permission_code' => 'mahasiswa.me.notifications.update'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/activities', 'permission_code' => 'mahasiswa.me.activities.index'],
        ['method' => 'POST', 'uri_pattern' => 'api/mahasiswa/me/activities', 'permission_code' => 'mahasiswa.me.activities.create'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}', 'permission_code' => 'mahasiswa.me.activities.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/personnel', 'permission_code' => 'mahasiswa.me.activities.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/advisors', 'permission_code' => 'mahasiswa.me.activities.index'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/logbooks', 'permission_code' => 'mahasiswa.me.activities.manage'],
        ['method' => 'POST', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/logbooks', 'permission_code' => 'mahasiswa.me.activities.manage'],
        ['method' => 'PUT', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/logbooks/{logbookId}', 'permission_code' => 'mahasiswa.me.activities.manage'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/logbooks/{logbookId}', 'permission_code' => 'mahasiswa.me.activities.manage'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/logbooks/{logbookId}/documents', 'permission_code' => 'mahasiswa.me.activities.manage'],
        ['method' => 'POST', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/logbooks/{logbookId}/documents', 'permission_code' => 'mahasiswa.me.activities.manage'],
        ['method' => 'PUT', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/logbooks/{logbookId}/documents/{documentId}', 'permission_code' => 'mahasiswa.me.activities.manage'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/logbooks/{logbookId}/documents/{documentId}', 'permission_code' => 'mahasiswa.me.activities.manage'],
        ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/reports', 'permission_code' => 'mahasiswa.me.activities.manage'],
        ['method' => 'POST', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/reports', 'permission_code' => 'mahasiswa.me.activities.manage'],
        ['method' => 'PUT', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/reports/{reportId}', 'permission_code' => 'mahasiswa.me.activities.manage'],
        ['method' => 'DELETE', 'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/reports/{reportId}', 'permission_code' => 'mahasiswa.me.activities.manage'],
        ['method' => 'GET', 'uri_pattern' => 'api/survey/me/campaigns', 'permission_code' => 'survey.my_surveys.index'],
        ['method' => 'POST', 'uri_pattern' => 'api/survey/me/participants/{participantUid}/responses', 'permission_code' => 'survey.my_surveys.start'],
    ];

    public function run(): void
    {
        if (
            ! Schema::hasTable('iam_routes')
            || ! Schema::hasTable('iam_routes_permissions')
            || ! Schema::hasTable('iam_permissions')
        ) {
            return;
        }

        DB::transaction(function (): void {
            foreach ($this->catalog() as $routePermission) {
                $permission = $this->resolveOrCreatePermissionGroup($routePermission['permission_code']);
                $route = IamRoutes::query()->updateOrCreate(
                    [
                        'method' => strtoupper($routePermission['method']),
                        'uri_pattern' => $routePermission['uri_pattern'],
                    ],
                    $this->routeAttributes($routePermission['permission_code'])
                );

                $binding = IamRoutesPermissions::query()
                    ->where('id_iam_routes', $route->getKey())
                    ->first() ?? new IamRoutesPermissions;

                $binding->id_iam_routes = $route->getKey();
                $binding->id_iam_permissions = $permission->getKey();
                $binding->save();
            }
        });
    }

    /**
     * @return array<int, array{method: string, uri_pattern: string, permission_code: string}>
     */
    private function catalog(): array
    {
        $catalog = [
            ...self::ROUTE_PERMISSION_CATALOG,
            ...$this->surveyRoutePermissionCatalog(),
            ...$this->lmsRoutePermissionCatalog(),
        ];

        return array_values(array_filter(
            $catalog,
            fn (array $item): bool => $this->featureEnabledForPermissionCode($item['permission_code'])
        ));
    }

    /** @return array<int, array{method: string, uri_pattern: string, permission_code: string}> */
    private function surveyRoutePermissionCatalog(): array
    {
        $catalog = [];

        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/survey/')) {
                continue;
            }

            $permission = collect($route->gatherMiddleware())
                ->first(fn (mixed $middleware): bool => is_string($middleware) && str_starts_with($middleware, 'permission:'));
            if (! is_string($permission)) {
                continue;
            }

            $method = collect($route->methods())->first(fn (string $method): bool => $method !== 'HEAD');
            if (! is_string($method)) {
                continue;
            }

            $catalog[] = [
                'method' => $method,
                'uri_pattern' => $route->uri(),
                'permission_code' => substr($permission, strlen('permission:')),
            ];
        }

        return $catalog;
    }

    /** @return array<int, array{method: string, uri_pattern: string, permission_code: string}> */
    private function lmsRoutePermissionCatalog(): array
    {
        $catalog = [];

        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/lms/')) {
                continue;
            }

            $permission = collect($route->gatherMiddleware())
                ->first(fn (mixed $middleware): bool => is_string($middleware) && str_starts_with($middleware, 'permission:lms.'));
            if (! is_string($permission)) {
                continue;
            }

            $method = collect($route->methods())->first(fn (string $method): bool => $method !== 'HEAD');
            if (! is_string($method)) {
                continue;
            }

            $catalog[] = [
                'method' => $method,
                'uri_pattern' => $route->uri(),
                'permission_code' => substr($permission, strlen('permission:')),
            ];
        }

        return $catalog;
    }

    private function featureEnabledForPermissionCode(string $permissionCode): bool
    {
        if (str_starts_with($permissionCode, 'iam.oauth_scope.')) {
            return (bool) config('iam.oauth_scope_management_enabled', false);
        }

        return true;
    }

    private function resolveOrCreatePermissionGroup(string $permissionCode): IamPermissions
    {
        $groupCode = $this->groupCodeFromPermissionCode($permissionCode);
        $module = $this->moduleFromGroupCode($groupCode);
        $category = $this->categoryFromGroupCode($groupCode);

        $permissionQuery = IamPermissions::query();
        if (Schema::hasColumn('iam_permissions', 'module') && Schema::hasColumn('iam_permissions', 'category')) {
            $permissionQuery->where('module', $module)->where('category', $category);
        } else {
            $permissionQuery->where('metadata->legacy_code', $groupCode);
        }
        $permission = $permissionQuery->first();

        if ($permission instanceof IamPermissions) {
            return $permission;
        }

        $permission = new IamPermissions;
        $permission->name = Str::headline(str_replace('.', ' ', $groupCode));
        $permission->description = sprintf('Permission group for [%s].', $groupCode);
        if (Schema::hasColumn('iam_permissions', 'module')) {
            $permission->module = $module;
        }
        if (Schema::hasColumn('iam_permissions', 'category')) {
            $permission->category = $category;
        }
        $permission->status = 'active';
        $permission->is_system = false;
        $permission->is_assignable = true;
        $permission->metadata = [
            'kind' => 'group',
            'created_via' => 'iam_route_permission_seeder',
            'legacy_code' => $groupCode,
        ];
        $permission->save();

        return $permission->refresh();
    }

    /** @return array<string, mixed> */
    private function routeAttributes(string $permissionCode): array
    {
        $attributes = ['permission_code' => $permissionCode];

        foreach ([
            'module' => $this->moduleFromGroupCode($this->groupCodeFromPermissionCode($permissionCode)),
            'route_name' => null,
            'is_protected' => true,
            'metadata' => [
                'kind' => 'route',
                'created_via' => 'iam_route_permission_seeder',
            ],
        ] as $column => $value) {
            if (Schema::hasColumn('iam_routes', $column)) {
                $attributes[$column] = $value;
            }
        }

        return $attributes;
    }

    private function groupCodeFromPermissionCode(string $permissionCode): string
    {
        $segments = array_values(array_filter(explode('.', Str::lower(trim($permissionCode))), static fn (string $segment): bool => $segment !== ''));

        if (count($segments) <= 1) {
            return Str::lower(trim($permissionCode));
        }

        array_pop($segments);

        return implode('.', $segments);
    }

    private function moduleFromGroupCode(string $groupCode): string
    {
        $segments = explode('.', Str::lower(trim($groupCode)));

        return $segments[0] ?? 'iam';
    }

    private function categoryFromGroupCode(string $groupCode): string
    {
        $segments = array_values(array_filter(explode('.', Str::lower(trim($groupCode))), static fn (string $segment): bool => $segment !== ''));

        if (count($segments) <= 1) {
            return 'general';
        }

        return implode('-', array_slice($segments, 1));
    }
}
