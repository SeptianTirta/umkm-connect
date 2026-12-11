<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CheckoutRequest;
use App\Services\Order\CartService;
use App\Services\Order\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CheckoutService $checkoutService
    ) {
    }

    public function index(Request $request): View|RedirectResponse
    {
        $summary = $this->cartService->getGroupedSummary($request->user());

        if (empty($summary['groups'])) {
            return redirect()
                ->route('cart.index')
                ->with('warning', 'Keranjang Anda masih kosong.');
        }

        $requiresShippingAddress = collect($summary['groups'])
            ->flatMap(fn (array $group) => $group['items'])
            ->contains(fn ($item) => $item->product->item_type === 'physical');

        return view('public.checkout.index', compact('requiresShippingAddress', 'summary'));
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $orders = $this->checkoutService->checkout($request->user(), $request->validated());
        $groupCode = $orders->first()->order_group_code;

        return redirect()
            ->route('orders.index', ['group' => $groupCode])
            ->with('success', 'Checkout berhasil. Pesanan Anda menunggu pembayaran.');
    }
}
