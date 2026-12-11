<?php

namespace App\Services\Finance;

use App\Models\Business;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinanceService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function recordManualTransaction(
        Business $business,
        User $actor,
        array $data
    ): FinancialTransaction {
        if ($business->id !== $actor->currentBusiness()?->id) {
            throw new AuthorizationException('Transaksi ini bukan milik usaha aktif Anda.');
        }

        if (! in_array($data['type'] ?? null, ['income', 'expense', 'capital'], true)) {
            throw ValidationException::withMessages([
                'type' => 'Jenis transaksi keuangan tidak valid.',
            ]);
        }

        return FinancialTransaction::create([
            'business_id' => $business->id,
            'type' => $data['type'],
            'category' => $data['category'],
            'amount' => $data['amount'],
            'transaction_date' => $data['transaction_date'],
            'reference_type' => 'manual',
            'reference_id' => null,
            'description' => $data['description'] ?? null,
            'created_by' => $actor->id,
        ]);
    }

    public function recordIncomeFromOrder(Order $order, User $actor): ?FinancialTransaction
    {
        return DB::transaction(function () use ($order, $actor): ?FinancialTransaction {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->business_id !== $actor->currentBusiness()?->id) {
                throw new AuthorizationException('Pesanan ini bukan milik usaha aktif Anda.');
            }

            $existingTransaction = FinancialTransaction::query()
                ->where('business_id', $lockedOrder->business_id)
                ->where('type', 'income')
                ->where('reference_type', 'order')
                ->where('reference_id', $lockedOrder->id)
                ->first();

            if ($existingTransaction !== null) {
                return $existingTransaction;
            }

            $category = match ($lockedOrder->source_channel) {
                'pos' => 'Penjualan POS',
                'marketplace' => 'Penjualan Marketplace',
                default => throw ValidationException::withMessages([
                    'source_channel' => 'Kanal pesanan tidak dikenali untuk pencatatan pemasukan.',
                ]),
            };

            return FinancialTransaction::create([
                'business_id' => $lockedOrder->business_id,
                'type' => 'income',
                'category' => $category,
                'amount' => $lockedOrder->total_amount,
                'transaction_date' => now()->toDateString(),
                'reference_type' => 'order',
                'reference_id' => $lockedOrder->id,
                'description' => "Pendapatan pesanan {$lockedOrder->order_number}",
                'created_by' => $actor->id,
            ]);
        });
    }

    /**
     * @return array{
     *     total_income: float,
     *     total_expense: float,
     *     total_capital: float,
     *     net_cash_flow: float,
     *     operating_profit: float,
     *     estimated_cogs: float,
     *     gross_profit: float
     * }
     */
    public function getSummary(
        Business $business,
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $transactions = FinancialTransaction::query()
            ->where('business_id', $business->id)
            ->when($startDate, fn ($query) => $query->whereDate('transaction_date', '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate('transaction_date', '<=', $endDate));

        $totalIncome = (float) (clone $transactions)->where('type', 'income')->sum('amount');
        $totalExpense = (float) (clone $transactions)->where('type', 'expense')->sum('amount');
        $totalCapital = (float) (clone $transactions)->where('type', 'capital')->sum('amount');

        // Orders have no completed_at column; fulfillment updates updated_at when the order reaches completed.
        $cogsQuery = DB::table('orders')
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.business_id', $business->id)
            ->where('orders.status', 'completed')
            ->when($startDate, fn ($query) => $query->whereDate('orders.updated_at', '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate('orders.updated_at', '<=', $endDate));
        $estimatedCogs = (float) $cogsQuery
            ->selectRaw('COALESCE(SUM(order_items.qty * order_items.unit_cost_snapshot), 0) as total_cogs')
            ->value('total_cogs');

        return [
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'total_capital' => $totalCapital,
            'net_cash_flow' => $totalIncome + $totalCapital - $totalExpense,
            'operating_profit' => $totalIncome - $totalExpense,
            'estimated_cogs' => $estimatedCogs,
            'gross_profit' => $totalIncome - $estimatedCogs,
        ];
    }
}
