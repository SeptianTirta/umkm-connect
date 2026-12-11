<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyBusinessRequest;
use App\Models\Business;
use App\Services\Business\BusinessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminBusinessVerificationController extends Controller
{
    public function __construct(
        private readonly BusinessService $businessService
    ) {
    }

    /**
     * List business applications with status and search filters.
     */
    public function index(Request $request): View
    {
        $allowedStatuses = ['pending', 'approved', 'revision_required', 'rejected'];
        $statusFilter = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = null;
        }

        $businesses = Business::query()
            ->with(['user', 'category'])
            ->when($statusFilter, fn ($query) => $query->where('verification_status', $statusFilter))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('district', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $statusCounts = [
            'all' => Business::count(),
            'pending' => Business::where('verification_status', 'pending')->count(),
            'approved' => Business::where('verification_status', 'approved')->count(),
            'revision_required' => Business::where('verification_status', 'revision_required')->count(),
            'rejected' => Business::where('verification_status', 'rejected')->count(),
        ];

        return view('admin.businesses.index', compact(
            'businesses',
            'statusFilter',
            'search',
            'statusCounts'
        ));
    }

    /**
     * Verify, request revision, or reject a business application.
     */
    public function verify(VerifyBusinessRequest $request, Business $business): RedirectResponse
    {
        $updated = $this->businessService->verifyBusiness(
            $business,
            $request->validated('verification_status'),
            $request->validated('verification_note')
        );

        return redirect()
            ->route('admin.businesses.index', array_filter(['status' => $request->query('status')]))
            ->with('success', "Status usaha \"{$updated->name}\" berhasil diperbarui menjadi {$updated->verification_status}.");
    }
}
