<?php

namespace App\Modules\IAM\Presentation\Http\Controllers\Web;

use App\Modules\IAM\Application\Services\SentryStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class SentryStatusController extends Controller
{
    public const DESCRIPTION = 'Endpoint IAM untuk Web Sentry Status.';

    public function show(SentryStatusService $sentry): View
    {
        return view('iam.web.monitoring.sentry', [
            'status' => $sentry->status(),
        ]);
    }

    public function testEvent(Request $request, SentryStatusService $sentry): RedirectResponse
    {
        $sentry->sendTestEvent();

        return redirect()
            ->route('iam.web.admin.sentry')
            ->with('status', 'Sentry test event dispatched.');
    }
}
