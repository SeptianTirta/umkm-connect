<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CustomerOrderIndexRequest;
use App\Http\Requests\Order\SubmitPaymentProofRequest;
use App\Models\Order;
use App\Services\Order\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(CustomerOrderIndexRequest $request): View
    {
        $filters = $request->validated();
        $orders = Order::query()
            ->where('customer_id', $request->user()->id)
            ->with(['business', 'items', 'payment'])
            ->when($filters['group'] ?? null, fn ($query, $group) => $query->where('order_group_code', $group))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('public.orders.index', compact('filters', 'orders'));
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);
        $order->load(['business', 'items', 'payment']);

        return view('public.orders.show', compact('order'));
    }

    public function cancel(Order $order): RedirectResponse
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            Gate::authorize('cancel', $lockedOrder);
            $lockedOrder->update(['status' => 'cancelled']);
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Pesanan berhasil dibatalkan.');
    }

    public function storePayment(
        SubmitPaymentProofRequest $request,
        Order $order,
        PaymentService $paymentService
    ): RedirectResponse {
        $paymentService->submitProof(
            $request->user(),
            $order,
            $request->file('proof_image')
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Bukti pembayaran berhasil dikirim dan menunggu verifikasi usaha.');
    }
}
