<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StorePosOrderRequest;
use App\Models\Product;
use App\Models\User;
use App\Services\Order\PosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    public function create(Request $request): View
    {
        $business = $request->user()->currentBusiness();
        abort_if($business === null, 403);

        $products = Product::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->with('inventory')
            ->orderBy('name')
            ->get();
        $customers = User::query()
            ->where('role', 'customer')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('business.pos.create', compact('business', 'customers', 'products'));
    }

    public function store(StorePosOrderRequest $request, PosService $posService): RedirectResponse
    {
        $business = $request->user()->currentBusiness();
        abort_if($business === null, 403);

        $order = $posService->createPosSale(
            $business,
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('dashboard.orders.show', $order)
            ->with('success', 'Transaksi POS berhasil disimpan.');
    }
}
