<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Queries\WorkspaceMenuQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class WorkspaceNavigationController extends ApiController
{
    public function index(Request $request, WorkspaceMenuQueryService $menus): JsonResponse
    {
        $validated = $request->validate([
            'workspace' => ['required', 'string', 'max:32', 'regex:/^[a-z0-9][a-z0-9_-]*$/'],
        ]);

        return $this->success(
            $menus->navigation($request->user(), $validated['workspace']),
            'Workspace navigation retrieved successfully.'
        );
    }
}
