<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\User;
use App\Services\Finance\FinanceService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderFulfillmentService
{
    /**
     * @var array<string, string>
     */
    private const NEXT_STATUSES = [
        'paid' => 'processing',
        'processing' => 'ready',
        'ready' => 'completed',
    ];

    public function __construct(
        private readonly FinanceService $financeService
    ) {
    }

    public function updateStatus(User $actor, Order $order, string $nextStatus): Order
    {
        return DB::transaction(function () use ($actor, $order, $nextStatus): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->business_id !== $actor->currentBusiness()?->id) {
                throw new AuthorizationException('Pesanan ini bukan milik usaha Anda.');
            }

            if ((self::NEXT_STATUSES[$lockedOrder->status] ?? null) !== $nextStatus) {
                throw ValidationException::withMessages([
                    'status' => 'Status pesanan hanya dapat dilanjutkan ke tahap berikutnya.',
                ]);
            }

            $lockedOrder->update(['status' => $nextStatus]);

            if ($nextStatus === 'completed') {
                $this->financeService->recordIncomeFromOrder($lockedOrder, $actor);
            }

            return $lockedOrder->refresh();
        });
    }
}
