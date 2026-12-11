<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Display platform ecosystem metrics and recent pending business applications.
     */
    public function index(): View
    {
        $totalBusinesses = Business::count();
        $pendingBusinesses = Business::where('verification_status', 'pending')->count();
        $approvedBusinesses = Business::where('verification_status', 'approved')->count();
        $revisionOrRejectedBusinesses = Business::whereIn('verification_status', ['revision_required', 'rejected'])->count();

        $totalUsers = User::count();
        $userCountsByRole = [
            'umkm_owner' => User::where('role', 'umkm_owner')->count(),
            'creative_partner' => User::where('role', 'creative_partner')->count(),
            'customer' => User::where('role', 'customer')->count(),
            'admin' => User::where('role', 'admin')->count(),
        ];

        $recentPending = Business::query()
            ->with(['user', 'category'])
            ->where('verification_status', 'pending')
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalBusinesses',
            'pendingBusinesses',
            'approvedBusinesses',
            'revisionOrRejectedBusinesses',
            'totalUsers',
            'userCountsByRole',
            'recentPending'
        ));
    }
}
