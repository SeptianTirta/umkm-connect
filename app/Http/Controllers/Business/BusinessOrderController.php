<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\BusinessOrderIndexRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Http\Requests\Order\VerifyPaymentRequest;
use App\Models\Order;
use App\Services\Order\OrderFulfillmentService;
use App\Services\Order\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BusinessOrderController extends Controller
{
    public function index(BusinessOrderIndexRequest $request): View
    {
        $business = $request->user()->currentBusiness();
        abort_if($business === null, 403);
        $filters = $request->validated();

        $orders = Order::query()
            ->where('business_id', $business->id)
            ->with(['customer', 'items', 'payment'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['payment_status'] ?? null, fn ($query, $status) => $query->whereHas(
                'payment',
                fn ($paymentQuery) => $paymentQuery->where('status', $status)
            ))
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where('order_number', 'like', "%{$search}%"))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('business.orders.index', compact('business', 'filters', 'orders'));
    }

    public function show(Order $order): View
    {
        Gate::authorize('viewForBusiness', $order);
        $order->load(['customer', 'business', 'items', 'payment']);

        return view('business.orders.show', compact('order'));
    }

    public function verifyPayment(
        VerifyPaymentRequest $request,
        Order $order,
        PaymentService $paymentService
    ): RedirectResponse {
        Gate::authorize('verifyPayment', $order);
        $paymentService->verifyPayment(
            $request->user(),
            $order,
            $request->validated('decision'),
            $request->validated('rejection_reason')
        );

        return redirect()
            ->route('dashboard.orders.show', $order)
            ->with(
                'success',
                $request->validated('decision') === 'verified'
                    ? 'Pembayaran berhasil diverifikasi.'
                    : 'Bukti pembayaran ditolak. Konsumen dapat mengunggah bukti baru.'
            );
    }

    public function updateStatus(
        UpdateOrderStatusRequest $request,
        Order $order,
        OrderFulfillmentService $fulfillmentService
    ): RedirectResponse {
        Gate::authorize('updateStatus', $order);
        $updatedOrder = $fulfillmentService->updateStatus(
            $request->user(),
            $order,
            $request->validated('status')
        );

        return redirect()
            ->route('dashboard.orders.show', $updatedOrder)
            ->with('success', 'Status pesanan berhasil diperbarui.');
    }
}
