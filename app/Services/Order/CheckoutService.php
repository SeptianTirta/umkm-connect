<?php

namespace App\Services\Order;

use App\Models\Business;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, Order>
     */
    public function checkout(User $customer, array $data): Collection
    {
        return DB::transaction(function () use ($customer, $data): Collection {
            $cart = Cart::query()
                ->where('customer_id', $customer->id)
                ->lockForUpdate()
                ->first();

            if (! $cart) {
                throw ValidationException::withMessages([
                    'cart' => 'Keranjang Anda masih kosong.',
                ]);
            }

            $cartItems = $cart->items()
                ->with(['product.business', 'product.inventory'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Keranjang Anda masih kosong.',
                ]);
            }

            $quantityByProduct = $cartItems
                ->groupBy('product_id')
                ->map(fn (Collection $items): int => (int) $items->sum('qty'));
            $businesses = [];
            $products = [];
            $itemsByBusiness = [];
            $hasPhysicalProduct = false;

            foreach ($cartItems as $cartItem) {
                $productId = (int) $cartItem->product_id;

                if (! isset($products[$productId])) {
                    $product = Product::query()
                        ->lockForUpdate()
                        ->findOrFail($productId);
                    $businessId = (int) $product->business_id;

                    if (! isset($businesses[$businessId])) {
                        $businesses[$businessId] = Business::query()
                            ->lockForUpdate()
                            ->findOrFail($businessId);
                    }

                    $product->setRelation('business', $businesses[$businessId]);

                    if (! $product->is_active || $businesses[$businessId]->verification_status !== 'approved') {
                        throw ValidationException::withMessages([
                            'cart' => "Produk {$product->name} sudah tidak tersedia karena produk atau usahanya tidak aktif/terverifikasi.",
                        ]);
                    }

                    if ($customer->currentBusiness()?->id === $businessId) {
                        throw ValidationException::withMessages([
                            'cart' => 'Anda tidak dapat menambahkan atau membeli produk dari usaha Anda sendiri.',
                        ]);
                    }

                    if ($product->item_type === 'physical') {
                        $hasPhysicalProduct = true;
                        $inventory = Inventory::query()
                            ->where('product_id', $product->id)
                            ->lockForUpdate()
                            ->first();
                        $availableStock = (int) ($inventory?->current_stock ?? 0);
                        $requestedQty = (int) $quantityByProduct->get($productId, 0);

                        if ($requestedQty > $availableStock) {
                            throw ValidationException::withMessages([
                                'cart' => "Stok {$product->name} berubah. Tersedia {$availableStock} unit, sedangkan keranjang berisi {$requestedQty} unit.",
                            ]);
                        }

                        $product->setRelation('inventory', $inventory);
                    }

                    $products[$productId] = $product;
                }

                $product = $products[$productId];
                $cartItem->setRelation('product', $product);
                $businessId = (int) $product->business_id;
                $lineSubtotalCents = (int) round((float) $product->price * 100) * (int) $cartItem->qty;

                $itemsByBusiness[$businessId][] = [
                    'cart_item' => $cartItem,
                    'product' => $product,
                    'subtotal_cents' => $lineSubtotalCents,
                ];
            }

            if ($hasPhysicalProduct && blank($data['shipping_address'] ?? null)) {
                throw ValidationException::withMessages([
                    'shipping_address' => 'Alamat pengiriman wajib diisi untuk produk fisik.',
                ]);
            }

            $groupCode = $this->uniqueCode('GRP', 'order_group_code');
            $orders = new Collection;
            $generalNotes = $data['customer_notes'] ?? null;
            $notesByBusiness = $data['customer_notes_by_business'] ?? [];

            foreach ($itemsByBusiness as $businessId => $businessItems) {
                $totalCents = array_sum(array_column($businessItems, 'subtotal_cents'));
                $order = Order::query()->create([
                    'order_group_code' => $groupCode,
                    'order_number' => $this->uniqueCode('ORD', 'order_number'),
                    'business_id' => $businessId,
                    'customer_id' => $customer->id,
                    'source_channel' => 'marketplace',
                    'total_amount' => $this->formatMoney($totalCents),
                    'status' => 'pending_payment',
                    'shipping_address' => $data['shipping_address'] ?? null,
                    'customer_notes' => $notesByBusiness[$businessId] ?? $generalNotes,
                ]);

                foreach ($businessItems as $line) {
                    /** @var Product $product */
                    $product = $line['product'];
                    /** @var CartItem $cartItem */
                    $cartItem = $line['cart_item'];

                    $order->items()->create([
                        'product_id' => $product->id,
                        'product_name_snapshot' => $product->name,
                        'item_type_snapshot' => $product->item_type,
                        'qty' => $cartItem->qty,
                        'unit_price' => $product->price,
                        'unit_cost_snapshot' => $product->cost_price,
                        'subtotal' => $this->formatMoney($line['subtotal_cents']),
                    ]);
                }

                $order->payment()->create([
                    'payment_method' => 'manual_transfer',
                    'amount' => $order->total_amount,
                    'status' => 'unpaid',
                ]);

                $orders->push($order);
            }

            $cart->items()->delete();
            $cart->touch();

            return $orders->load(['business', 'items', 'payment']);
        });
    }

    private function uniqueCode(string $prefix, string $column): string
    {
        do {
            $code = $prefix.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::query()->where($column, $code)->exists());

        return $code;
    }

    private function formatMoney(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
