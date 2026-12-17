<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\AddToCartRequest;
use App\Http\Requests\Order\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Order\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $isBusinessMonitor = in_array($user->role, ['umkm_owner', 'creative_partner'], true);

        if (! $isBusinessMonitor) {
            $summary = $this->cartService->getGroupedSummary($user);

            return view('public.cart.index', [
                'isBusinessMonitor' => false,
                'summary' => $summary,
            ]);
        }

        $business = $user->currentBusiness();
        $monitorItems = $business
            ? CartItem::query()
                ->with(['cart.customer', 'product.category', 'product.inventory'])
                ->whereHas('product', fn ($query) => $query->where('business_id', $business->id))
                ->latest('updated_at')
                ->get()
            : collect();
        $monitorMetrics = [
            'total_units' => (int) $monitorItems->sum('qty'),
            'interested_customers' => $monitorItems
                ->pluck('cart.customer_id')
                ->filter()
                ->unique()
                ->count(),
            'potential_value' => (float) $monitorItems->sum(
                fn (CartItem $item): float => $item->qty * (float) ($item->product?->price ?? 0)
            ),
        ];

        return view('public.cart.index', compact(
            'business',
            'isBusinessMonitor',
            'monitorItems',
            'monitorMetrics'
        ));
    }

    public function store(AddToCartRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $product = Product::query()->findOrFail($data['product_id']);
        $this->cartService->addItem($request->user(), $product, (int) $data['qty']);

        return redirect()
            ->back()
            ->with('success', 'Item berhasil ditambahkan ke keranjang.');
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem): RedirectResponse
    {
        $this->cartService->updateItemQty($request->user(), $cartItem, (int) $request->validated('qty'));

        return redirect()
            ->route('cart.index')
            ->with('success', 'Jumlah item berhasil diperbarui.');
    }

    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->cartService->removeItem($request->user(), $cartItem);

        return redirect()
            ->route('cart.index')
            ->with('success', 'Item berhasil dihapus dari keranjang.');
    }
}
