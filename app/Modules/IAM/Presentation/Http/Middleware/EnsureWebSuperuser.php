<?php

namespace App\Modules\IAM\Presentation\Http\Middleware;

use App\Modules\IAM\Application\Services\WebMonitoringAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureWebSuperuser
{
    public function __construct(
        private WebMonitoringAccessService $access,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->access->enabled(), 404);
        abort_unless($this->access->userCanAccess($request->user()), 403);

        return $next($request);
    }
}
