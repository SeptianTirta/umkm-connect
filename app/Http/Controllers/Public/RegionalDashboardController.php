<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Analytics\RegionalDashboardRequest;
use App\Services\Analytics\AnalyticsService;
use Illuminate\View\View;

class RegionalDashboardController extends Controller
{
    public function index(
        RegionalDashboardRequest $request,
        AnalyticsService $analyticsService
    ): View {
        $filters = $request->validated();
        $analytics = $analyticsService->getRegionalAnalytics(
            $filters['city'] ?? null,
            $filters['category'] ?? null
        );

        return view('public.regional', compact('analytics', 'filters'));
    }
}
