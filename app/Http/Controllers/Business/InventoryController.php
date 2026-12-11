<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Http\Requests\Business\InventoryIndexRequest;
use App\Http\Requests\Business\StoreStockAdjustmentRequest;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {
    }

    public function index(InventoryIndexRequest $request): View
    {
        Gate::authorize('viewAny', Inventory::class);
        $business = $request->user()->currentBusiness();
        $businessId = $business->id;
        $filters = $request->validated();
        $search = trim((string) ($filters['q'] ?? ''));
        $lowStockOnly = $request->boolean('low_stock');

        $totalSku = Product::query()
            ->where('business_id', $businessId)
            ->where('item_type', 'physical')
            ->count();

        $lowStockCount = Inventory::query()
            ->where('business_id', $businessId)
            ->whereColumn('current_stock', '<=', 'min_stock')
            ->whereHas('product', fn ($query) => $query
                ->where('business_id', $businessId)
                ->where('item_type', 'physical'))
            ->count();

        $inventoryValue = DB::table('inventories')
            ->join('products', 'products.id', '=', 'inventories.product_id')
            ->where('inventories.business_id', $businessId)
            ->where('products.business_id', $businessId)
            ->where('products.item_type', 'physical')
            ->sum(DB::raw('inventories.current_stock * products.cost_price'));

        $stockProducts = Product::query()
            ->where('business_id', $businessId)
            ->where('item_type', 'physical')
            ->with(['inventory' => fn ($query) => $query->where('business_id', $businessId)])
            ->when($lowStockOnly, fn ($query) => $query->whereHas('inventory', fn ($inventoryQuery) => $inventoryQuery
                ->where('business_id', $businessId)
                ->whereColumn('current_stock', '<=', 'min_stock')))
            ->when($search !== '', fn ($query) => $query->where(function ($searchQuery) use ($search) {
                $searchQuery
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate(12, ['*'], 'stock_page')
            ->withQueryString();

        $physicalProducts = Product::query()
            ->where('business_id', $businessId)
            ->where('item_type', 'physical')
            ->orderBy('name')
            ->get(['id', 'name', 'sku']);

        $movements = StockMovement::query()
            ->where('business_id', $businessId)
            ->whereHas('product', fn ($query) => $query
                ->where('business_id', $businessId)
                ->where('item_type', 'physical'))
            ->with([
                'product' => fn ($query) => $query->where('business_id', $businessId),
                'creator',
            ])
            ->when($filters['product_id'] ?? null, fn ($query, $productId) => $query->where('product_id', $productId))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'movement_page')
            ->withQueryString();

        $movementTypes = [
            'initial' => 'Saldo Awal',
            'purchase_in' => 'Pembelian Masuk',
            'sale_out' => 'Penjualan Keluar',
            'return_in' => 'Retur Masuk',
            'adjustment' => 'Penyesuaian',
        ];

        return view('business.inventories.index', compact(
            'business',
            'inventoryValue',
            'lowStockCount',
            'lowStockOnly',
            'movements',
            'movementTypes',
            'physicalProducts',
            'search',
            'stockProducts',
            'totalSku'
        ));
    }

    public function adjust(StoreStockAdjustmentRequest $request): RedirectResponse
    {
        $business = $request->user()->currentBusiness();
        $data = $request->validated();

        $product = Product::query()
            ->where('business_id', $business->id)
            ->where('item_type', 'physical')
            ->findOrFail($data['product_id']);
        $inventory = Inventory::query()
            ->where('business_id', $business->id)
            ->where('product_id', $product->id)
            ->firstOrFail();

        Gate::authorize('adjust', $inventory);

        $qtyChange = $data['direction'] === 'in'
            ? (int) $data['qty']
            : -((int) $data['qty']);

        $this->inventoryService->recordMovement(
            $business,
            $product,
            $request->user(),
            $qtyChange,
            'adjustment',
            $data['notes'],
            'manual'
        );

        return redirect()
            ->route('dashboard.inventories.index')
            ->with('success', 'Penyesuaian stok berhasil dicatat.');
    }
}
