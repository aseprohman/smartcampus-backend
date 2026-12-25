<?php

namespace App\Modules\IAM\Presentation\Http\Controllers\Web;

use App\Modules\IAM\Application\Services\MonitoringDashboardService;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class MonitoringDashboardController extends Controller
{
    public const DESCRIPTION = 'Endpoint IAM untuk Web Monitoring Dashboard.';

    public function index(MonitoringDashboardService $dashboard): View
    {
        return view('iam.web.monitoring.dashboard', [
            'dashboard' => $dashboard->build(),
        ]);
    }
}
