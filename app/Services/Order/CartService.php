<?php

namespace App\Services\Order;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function getOrCreateCart(User $customer): Cart
    {
        return Cart::query()->firstOrCreate([
            'customer_id' => $customer->id,
        ]);
    }

    public function addItem(User $customer, Product $product, int $qty = 1): CartItem
    {
        if ($qty < 1) {
            throw ValidationException::withMessages([
                'qty' => 'Jumlah item minimal 1.',
            ]);
        }

        return DB::transaction(function () use ($customer, $product, $qty): CartItem {
            $cart = $this->getOrCreateCart($customer);
            $cart = Cart::query()->lockForUpdate()->findOrFail($cart->id);
            $product = Product::query()
                ->with('business')
                ->lockForUpdate()
                ->findOrFail($product->id);
            $this->ensureProductIsAvailable($product);
            $this->ensureProductIsNotOwnedByCustomer($customer, $product);

            $existingItem = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();
            $newQty = ($existingItem?->qty ?? 0) + $qty;

            $this->ensureStockAvailable($product, $newQty);

            if ($existingItem) {
                $existingItem->update(['qty' => $newQty]);
                $cartItem = $existingItem->refresh();
            } else {
                $cartItem = $cart->items()->create([
                    'product_id' => $product->id,
                    'qty' => $newQty,
                ]);
            }

            $cart->touch();

            return $cartItem->load(['product.business', 'product.category', 'product.inventory']);
        });
    }

    public function updateItemQty(User $customer, CartItem $cartItem, int $qty): CartItem
    {
        if ($qty < 1) {
            throw ValidationException::withMessages([
                'qty' => 'Jumlah item minimal 1.',
            ]);
        }

        return DB::transaction(function () use ($customer, $cartItem, $qty): CartItem {
            $cart = Cart::query()
                ->lockForUpdate()
                ->findOrFail($cartItem->cart_id);

            if ($cart->customer_id !== $customer->id) {
                throw new AuthorizationException('Item keranjang ini bukan milik Anda.');
            }

            $item = CartItem::query()
                ->where('cart_id', $cart->id)
                ->lockForUpdate()
                ->findOrFail($cartItem->id);

            $product = Product::query()
                ->with('business')
                ->lockForUpdate()
                ->findOrFail($item->product_id);
            $this->ensureProductIsAvailable($product, 'qty');
            $this->ensureStockAvailable($product, $qty);

            $item->update(['qty' => $qty]);
            $cart->touch();

            return $item->refresh()->load(['product.business', 'product.category', 'product.inventory']);
        });
    }

    public function removeItem(User $customer, CartItem $cartItem): void
    {
        DB::transaction(function () use ($customer, $cartItem): void {
            $cart = Cart::query()
                ->lockForUpdate()
                ->findOrFail($cartItem->cart_id);

            if ($cart->customer_id !== $customer->id) {
                throw new AuthorizationException('Item keranjang ini bukan milik Anda.');
            }

            $item = CartItem::query()
                ->where('cart_id', $cart->id)
                ->lockForUpdate()
                ->findOrFail($cartItem->id);
            $item->delete();
            $cart->touch();
        });
    }

    /**
     * @return array{
     *     groups: array<int|string, array{
     *         business: \App\Models\Business,
     *         items: Collection<int, CartItem>,
     *         subtotal: float,
     *         total_items: int
     *     }>,
     *     total_items: int,
     *     grand_total: float
     * }
     */
    public function getGroupedSummary(User $customer): array
    {
        $cart = $customer->cart;
        if (! $cart) {
            return [
                'groups' => [],
                'total_items' => 0,
                'grand_total' => 0.0,
            ];
        }

        $items = $cart->items()
            ->with(['product.business', 'product.category', 'product.inventory'])
            ->orderBy('id')
            ->get();
        $groups = $items->groupBy(fn (CartItem $item) => $item->product->business_id);
        $grandTotalCents = 0;
        $totalItems = 0;

        $groupSummaries = $groups->map(function (Collection $businessItems) use (&$grandTotalCents, &$totalItems): array {
            $subtotalCents = $businessItems->sum(
                fn (CartItem $item): int => (int) round((float) $item->product->price * 100) * $item->qty
            );
            $itemCount = (int) $businessItems->sum('qty');
            $grandTotalCents += $subtotalCents;
            $totalItems += $itemCount;

            return [
                'business' => $businessItems->first()->product->business,
                'items' => $businessItems,
                'subtotal' => $subtotalCents / 100,
                'total_items' => $itemCount,
            ];
        })->all();

        return [
            'groups' => $groupSummaries,
            'total_items' => $totalItems,
            'grand_total' => $grandTotalCents / 100,
        ];
    }

    private function ensureProductIsAvailable(Product $product, string $field = 'product_id'): void
    {
        if (! $product->is_active || $product->business?->verification_status !== 'approved') {
            throw ValidationException::withMessages([
                $field => 'Produk tidak tersedia karena tidak aktif atau usaha belum terverifikasi.',
            ]);
        }
    }

    private function ensureStockAvailable(Product $product, int $qty): void
    {
        if ($product->item_type !== 'physical') {
            return;
        }

        $availableStock = Inventory::query()
            ->where('product_id', $product->id)
            ->lockForUpdate()
            ->value('current_stock') ?? 0;

        if ($availableStock < 1 || $qty > $availableStock) {
            throw ValidationException::withMessages([
                'qty' => "Stok tersedia hanya {$availableStock} unit.",
            ]);
        }
    }

    private function ensureProductIsNotOwnedByCustomer(User $customer, Product $product): void
    {
        if ($customer->currentBusiness()?->id === $product->business_id) {
            throw ValidationException::withMessages([
                'product_id' => 'Anda tidak dapat menambahkan atau membeli produk dari usaha Anda sendiri.',
            ]);
        }
    }
}
