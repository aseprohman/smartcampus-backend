<?php

namespace App\Modules\IAM\Application\Services;

use Illuminate\Http\Request;
use Laravel\Passport\Token as PassportToken;

final class IamRequestContextFactory
{
    /**
     * @return array{ip_address:?string,user_agent:?string,guard:?string,device_name:?string,remember_me:bool,correlation_id:?string,client_id:?string}
     */
    public function auth(Request $request): array
    {
        return [
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'guard' => 'api',
            'device_name' => $request->input('device_name'),
            'remember_me' => $request->boolean('remember_me', false),
            'correlation_id' => $this->correlationId($request),
            'client_id' => $request->input('client_id'),
        ];
    }

    /**
     * @return array{ip_address:?string,user_agent:?string,guard:?string,device_name:?string,remember_me:bool,correlation_id:?string,client_id:?string,session_token:?string,session_id:?string,refresh_token:?string,access_token:?string,current_access_token:?PassportToken,current_session:mixed,current_user:mixed}
     */
    public function logout(Request $request): array
    {
        return array_merge($this->auth($request), [
            'session_token' => $request->input('session_token'),
            'session_id' => $request->input('session_id')
                ?? $request->attributes->get('iam.session')?->id,
            'refresh_token' => $request->input('refresh_token'),
            'access_token' => $request->input('access_token')
                ?? $request->bearerToken(),
            'current_access_token' => $this->currentAccessToken($request),
            'current_session' => $request->attributes->get('iam.session'),
            'current_user' => $request->user(),
        ]);
    }

    /**
     * @return array{ip_address:?string,user_agent:?string,guard:?string,device_name:?string,remember_me:bool,correlation_id:?string,client_id:?string,current_access_token:?PassportToken}
     */
    public function token(Request $request): array
    {
        return array_merge($this->auth($request), [
            'current_access_token' => $this->currentAccessToken($request),
        ]);
    }

    /**
     * @return array{ip_address:?string,user_agent:?string,correlation_id:?string}
     */
    public function sso(Request $request): array
    {
        return [
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'correlation_id' => $this->correlationId($request),
        ];
    }

    private function correlationId(Request $request): ?string
    {
        foreach ([
            $request->attributes->get('iam.correlation_id'),
            $request->attributes->get('correlation_id'),
            $request->header('X-Request-Id'),
            $request->header('X-Correlation-Id'),
        ] as $candidate) {
            $candidate = trim((string) $candidate);

            if ($candidate !== '') {
                return $candidate;
            }
        }

        return null;
    }

    private function currentAccessToken(Request $request): ?PassportToken
    {
        $currentAccessToken = $request->user()?->token();

        if ($currentAccessToken instanceof PassportToken) {
            return $currentAccessToken;
        }

        $fallback = $request->attributes->get('iam.access_token');

        return $fallback instanceof PassportToken ? $fallback : null;
    }
}
