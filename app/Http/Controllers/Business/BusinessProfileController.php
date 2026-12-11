<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Http\Requests\Business\UpsertBusinessRequest;
use App\Models\Category;
use App\Services\Business\BusinessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessProfileController extends Controller
{
    public function __construct(
        private readonly BusinessService $businessService
    ) {
    }

    /**
     * Show the business onboarding / profile edit form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $business = $user->currentBusiness();
        $expectedType = $this->businessService->resolveBusinessType($user);
        $categories = Category::query()
            ->where('type', $expectedType)
            ->orderBy('name')
            ->get();

        return view('business.profile.edit', [
            'business' => $business,
            'categories' => $categories,
            'expectedType' => $expectedType,
        ]);
    }

    /**
     * Create or update the authenticated user's business profile.
     */
    public function update(UpsertBusinessRequest $request): RedirectResponse
    {
        $business = $this->businessService->upsertForUser(
            $request->user(),
            $request->validated(),
            $request->file('logo')
        );

        $message = $business->verification_status === 'approved'
            ? 'Profil usaha berhasil diperbarui.'
            : 'Profil usaha berhasil disimpan dan menunggu verifikasi Admin.';

        return redirect()
            ->route('dashboard.business.edit')
            ->with('success', $message);
    }
}
