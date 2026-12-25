<?php

namespace App\Modules\IAM\Presentation\Http\Controllers\Web;

use App\Modules\IAM\Application\Services\UptimeKumaStatusService;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class UptimeKumaStatusController extends Controller
{
    public const DESCRIPTION = 'Endpoint IAM untuk Web Uptime Kuma Status.';

    public function show(UptimeKumaStatusService $uptime): View
    {
        return view('iam.web.monitoring.uptime', [
            'status' => $uptime->summary(),
        ]);
    }
}
