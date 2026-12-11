<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Http\Requests\Business\StorePurchaseOrderRequest;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\Inventory\PurchaseOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function __construct(
        private readonly PurchaseOrderService $purchaseOrderService
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', PurchaseOrder::class);
        $business = $request->user()->currentBusiness();
        $purchaseOrders = PurchaseOrder::query()
            ->where('business_id', $business->id)
            ->with(['supplier' => fn ($query) => $query->where('business_id', $business->id)])
            ->withCount('items')
            ->orderByDesc('created_at')
            ->paginate(12);

        return view('business.purchase-orders.index', compact('business', 'purchaseOrders'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', PurchaseOrder::class);
        $business = $request->user()->currentBusiness();
        $suppliers = Supplier::query()
            ->where('business_id', $business->id)
            ->orderBy('name')
            ->get();
        $products = Product::query()
            ->where('business_id', $business->id)
            ->where('item_type', 'physical')
            ->with(['inventory' => fn ($query) => $query->where('business_id', $business->id)])
            ->orderBy('name')
            ->get();

        return view('business.purchase-orders.create', compact('business', 'products', 'suppliers'));
    }

    public function store(StorePurchaseOrderRequest $request): RedirectResponse
    {
        Gate::authorize('create', PurchaseOrder::class);
        $purchaseOrder = $this->purchaseOrderService->createPurchaseOrder(
            $request->user()->currentBusiness(),
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('dashboard.purchase-orders.show', $purchaseOrder)
            ->with('success', 'Purchase Order berhasil dibuat sebagai draf.');
    }

    public function show(Request $request, int $purchaseOrder): View
    {
        $business = $request->user()->currentBusiness();
        $purchaseOrder = $this->findAuthorizedPurchaseOrder($business->id, $purchaseOrder, 'view');
        $purchaseOrder->load([
            'supplier' => fn ($query) => $query->where('business_id', $business->id),
            'items.product' => fn ($query) => $query->where('business_id', $business->id),
        ]);

        return view('business.purchase-orders.show', compact('business', 'purchaseOrder'));
    }

    public function receive(Request $request, int $purchaseOrder): RedirectResponse
    {
        $business = $request->user()->currentBusiness();
        $purchaseOrder = $this->findAuthorizedPurchaseOrder($business->id, $purchaseOrder, 'receive');
        $purchaseOrder = $this->purchaseOrderService->receivePurchaseOrder($purchaseOrder, $request->user());

        return redirect()
            ->route('dashboard.purchase-orders.show', $purchaseOrder)
            ->with('success', 'Purchase Order berhasil diterima; stok dan pengeluaran telah dicatat.');
    }

    public function cancel(Request $request, int $purchaseOrder): RedirectResponse
    {
        $business = $request->user()->currentBusiness();
        $purchaseOrder = $this->findAuthorizedPurchaseOrder($business->id, $purchaseOrder, 'cancel');
        $purchaseOrder = $this->purchaseOrderService->cancelPurchaseOrder($purchaseOrder);

        return redirect()
            ->route('dashboard.purchase-orders.show', $purchaseOrder)
            ->with('success', 'Purchase Order berhasil dibatalkan.');
    }

    private function findAuthorizedPurchaseOrder(int $businessId, int $purchaseOrderId, string $ability): PurchaseOrder
    {
        $purchaseOrder = PurchaseOrder::query()
            ->where('business_id', $businessId)
            ->whereKey($purchaseOrderId)
            ->first();

        if ($purchaseOrder === null) {
            Gate::authorize($ability, new PurchaseOrder);
        }

        Gate::authorize($ability, $purchaseOrder);

        return $purchaseOrder;
    }
}
