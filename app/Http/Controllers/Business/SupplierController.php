<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Http\Requests\Business\StoreSupplierRequest;
use App\Http\Requests\Business\UpdateSupplierRequest;
use App\Models\Supplier;
use App\Services\Inventory\SupplierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function __construct(
        private readonly SupplierService $supplierService
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Supplier::class);
        $business = $request->user()->currentBusiness();
        $suppliers = Supplier::query()
            ->where('business_id', $business->id)
            ->withCount(['purchaseOrders' => fn ($query) => $query->where('business_id', $business->id)])
            ->orderBy('name')
            ->paginate(12);

        return view('business.suppliers.index', compact('business', 'suppliers'));
    }

    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        Gate::authorize('create', Supplier::class);
        $business = $request->user()->currentBusiness();
        $this->supplierService->create($business, $request->validated());

        return redirect()
            ->route('dashboard.suppliers.index')
            ->with('success', 'Pemasok berhasil ditambahkan.');
    }

    public function edit(Request $request, int $supplier): View
    {
        $business = $request->user()->currentBusiness();
        $supplier = $this->findAuthorizedSupplier($business->id, $supplier, 'update');

        return view('business.suppliers.edit', compact('business', 'supplier'));
    }

    public function update(UpdateSupplierRequest $request, int $supplier): RedirectResponse
    {
        $business = $request->user()->currentBusiness();
        $supplier = $this->findAuthorizedSupplier($business->id, $supplier, 'update');
        $this->supplierService->update($business, $supplier, $request->validated());

        return redirect()
            ->route('dashboard.suppliers.index')
            ->with('success', 'Data pemasok berhasil diperbarui.');
    }

    public function destroy(Request $request, int $supplier): RedirectResponse
    {
        $business = $request->user()->currentBusiness();
        $supplier = $this->findAuthorizedSupplier($business->id, $supplier, 'delete');
        $this->supplierService->delete($business, $supplier);

        return redirect()
            ->route('dashboard.suppliers.index')
            ->with('success', 'Pemasok berhasil dihapus.');
    }

    private function findAuthorizedSupplier(int $businessId, int $supplierId, string $ability): Supplier
    {
        $supplier = Supplier::query()
            ->where('business_id', $businessId)
            ->whereKey($supplierId)
            ->first();

        if ($supplier === null) {
            Gate::authorize($ability, new Supplier);
        }

        Gate::authorize($ability, $supplier);

        return $supplier;
    }
}
