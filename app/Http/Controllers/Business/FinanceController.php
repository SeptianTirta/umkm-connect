<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\FinanceIndexRequest;
use App\Http\Requests\Finance\StoreFinancialTransactionRequest;
use App\Models\FinancialTransaction;
use App\Services\Finance\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function index(FinanceIndexRequest $request, FinanceService $financeService): View
    {
        Gate::authorize('viewAny', FinancialTransaction::class);
        $business = $request->user()->currentBusiness();
        abort_if($business === null, 403);
        $filters = $request->validated();

        $summary = $financeService->getSummary(
            $business,
            $filters['start_date'] ?? null,
            $filters['end_date'] ?? null
        );

        $transactions = FinancialTransaction::query()
            ->where('business_id', $business->id)
            ->with('creator')
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['start_date'] ?? null, fn ($query, $date) => $query->whereDate('transaction_date', '>=', $date))
            ->when($filters['end_date'] ?? null, fn ($query, $date) => $query->whereDate('transaction_date', '<=', $date))
            ->when($filters['q'] ?? null, function ($query, $search): void {
                $query->where(function ($searchQuery) use ($search): void {
                    $searchQuery
                        ->where('category', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('reference_type', 'like', "%{$search}%");

                    if (ctype_digit($search)) {
                        $searchQuery->orWhere('reference_id', (int) $search);
                    }
                });
            })
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('business.finance.index', compact('business', 'filters', 'summary', 'transactions'));
    }

    public function store(
        StoreFinancialTransactionRequest $request,
        FinanceService $financeService
    ): RedirectResponse {
        Gate::authorize('create', FinancialTransaction::class);
        $business = $request->user()->currentBusiness();
        abort_if($business === null, 403);

        $financeService->recordManualTransaction(
            $business,
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('dashboard.finance.index')
            ->with('success', 'Transaksi keuangan berhasil dicatat.');
    }
}
