<?php

namespace App\Services\Order;

use App\Models\Business;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\Finance\FinanceService;
use App\Services\Inventory\InventoryService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PosService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly FinanceService $financeService
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPosSale(Business $business, User $actor, array $data): Order
    {
        return DB::transaction(function () use ($business, $actor, $data): Order {
            if ($business->id !== $actor->currentBusiness()?->id) {
                throw new AuthorizationException('Usaha ini bukan usaha aktif Anda.');
            }

            $paymentMethod = $data['payment_method'] ?? null;
            if (! in_array($paymentMethod, ['cash', 'qris', 'manual_transfer'], true)) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Metode pembayaran POS tidak valid.',
                ]);
            }

            $items = $data['items'] ?? null;
            if (! is_array($items) || $items === []) {
                throw ValidationException::withMessages([
                    'items' => 'Tambahkan minimal satu produk atau jasa ke transaksi.',
                ]);
            }

            $customer = $actor;
            if (! empty($data['customer_id'])) {
                $customer = User::query()
                    ->where('role', 'customer')
                    ->find($data['customer_id']);

                if ($customer === null) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'Akun konsumen yang dipilih tidak valid.',
                    ]);
                }
            }

            $resolvedItems = [];
            $totalAmount = 0.0;

            foreach ($items as $index => $itemData) {
                if (! is_array($itemData)) {
                    throw ValidationException::withMessages([
                        "items.{$index}" => 'Format baris produk tidak valid.',
                    ]);
                }

                $productId = filter_var($itemData['product_id'] ?? null, FILTER_VALIDATE_INT);
                $qty = filter_var($itemData['qty'] ?? null, FILTER_VALIDATE_INT);

                if ($productId === false || $qty === false || $qty < 1) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => 'Produk dan kuantitas transaksi harus valid.',
                    ]);
                }

                $product = $business->products()
                    ->whereKey($productId)
                    ->lockForUpdate()
                    ->first();

                if ($product === null || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => 'Produk tidak aktif atau bukan milik usaha ini.',
                    ]);
                }

                $unitPrice = (float) $product->price;
                $subtotal = round($unitPrice * $qty, 2);
                $totalAmount += $subtotal;
                $resolvedItems[] = [
                    'product' => $product,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ];
            }

            $totalAmount = round($totalAmount, 2);
            $order = Order::create([
                'order_group_code' => $this->uniqueOrderGroupCode(),
                'order_number' => $this->uniqueOrderNumber(),
                'business_id' => $business->id,
                'customer_id' => $customer->id,
                'source_channel' => 'pos',
                'total_amount' => $totalAmount,
                'status' => 'completed',
                'customer_notes' => $data['customer_notes'] ?? null,
            ]);

            foreach ($resolvedItems as $resolvedItem) {
                /** @var Product $product */
                $product = $resolvedItem['product'];
                $qty = $resolvedItem['qty'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'item_type_snapshot' => $product->item_type,
                    'qty' => $qty,
                    'unit_price' => $resolvedItem['unit_price'],
                    'unit_cost_snapshot' => $product->cost_price,
                    'subtotal' => $resolvedItem['subtotal'],
                ]);

                if ($product->item_type === 'physical') {
                    $this->inventoryService->recordMovement(
                        $business,
                        $product,
                        $actor,
                        -$qty,
                        'sale_out',
                        "Penjualan POS {$order->order_number}",
                        'order',
                        $order->id
                    );
                }
            }

            Payment::create([
                'order_id' => $order->id,
                'payment_method' => $paymentMethod,
                'amount' => $order->total_amount,
                'status' => 'verified',
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            $this->financeService->recordIncomeFromOrder($order, $actor);

            return $order->load(['items', 'payment']);
        });
    }

    private function uniqueOrderGroupCode(): string
    {
        do {
            $code = 'POS-GRP-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::query()->where('order_group_code', $code)->exists());

        return $code;
    }

    private function uniqueOrderNumber(): string
    {
        do {
            $number = 'POS-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
