<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, AnalyticsService $analyticsService): View
    {
        $business = $request->user()->currentBusiness();
        abort_if($business === null, 403);
        Gate::authorize('viewDashboard', $business);

        $metrics = $analyticsService->getBusinessDashboardMetrics($business);

        return view('business.dashboard', compact('business', 'metrics'));
    }
}
