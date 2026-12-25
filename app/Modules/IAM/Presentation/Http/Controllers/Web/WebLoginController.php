<?php

namespace App\Modules\IAM\Presentation\Http\Controllers\Web;

use App\Modules\IAM\Application\Services\WebAuthService;
use App\Modules\IAM\Presentation\Http\Requests\Web\WebLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class WebLoginController extends Controller
{
    public const DESCRIPTION = 'Endpoint IAM untuk Web Web Login.';

    public function showLoginForm(): View
    {
        return view('iam.web.auth.login');
    }

    public function login(WebLoginRequest $request, WebAuthService $auth): RedirectResponse
    {
        $auth->login(
            $request,
            (string) $request->validated('identifier'),
            (string) $request->validated('password'),
            (bool) $request->validated('remember', false),
        );

        return redirect()->route('iam.web.admin.dashboard');
    }

    public function logout(Request $request, WebAuthService $auth): RedirectResponse
    {
        $auth->logout($request);

        return redirect()->route('iam.web.login');
    }
}
