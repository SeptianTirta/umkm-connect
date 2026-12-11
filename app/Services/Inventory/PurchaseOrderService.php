<?php

namespace App\Services\Inventory;

use App\Models\Business;
use App\Models\FinancialTransaction;
use App\Models\Product;
use App\Models\PurchaseItem;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPurchaseOrder(Business $business, User $actor, array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($business, $actor, $data) {
            $this->ensureActorOwnsBusiness($actor, $business->id);

            $supplierId = $data['supplier_id'] ?? null;
            if (
                $supplierId !== null
                && ! Supplier::query()
                    ->where('business_id', $business->id)
                    ->whereKey($supplierId)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'Pemasok yang dipilih bukan milik usaha Anda.',
                ]);
            }

            $items = $data['items'] ?? null;
            if (! is_array($items) || $items === []) {
                throw ValidationException::withMessages([
                    'items' => 'Purchase Order harus memiliki minimal satu item.',
                ]);
            }

            foreach ($items as $index => $item) {
                if (! is_array($item)) {
                    throw ValidationException::withMessages([
                        "items.{$index}" => 'Format item Purchase Order tidak valid.',
                    ]);
                }
            }

            $productIds = array_values(array_unique(array_map(
                fn (array $item) => (int) ($item['product_id'] ?? 0),
                $items
            )));
            $products = Product::query()
                ->where('business_id', $business->id)
                ->where('item_type', 'physical')
                ->whereIn('id', $productIds)
                ->get()
                ->keyBy('id');

            $lineItems = [];
            $totalAmount = 0.0;

            foreach ($items as $index => $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                $qty = (int) ($item['qty'] ?? 0);
                $unitCost = (float) ($item['unit_cost'] ?? -1);

                if (! $products->has($productId)) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => 'Setiap item harus berupa produk fisik milik usaha Anda.',
                    ]);
                }

                if ($qty < 1 || $unitCost < 0) {
                    throw ValidationException::withMessages([
                        "items.{$index}.qty" => 'Jumlah harus minimal 1 dan biaya per unit tidak boleh negatif.',
                    ]);
                }

                $subtotal = round($qty * $unitCost, 2);
                $lineItems[] = [
                    'product_id' => $productId,
                    'qty' => $qty,
                    'unit_cost' => $unitCost,
                    'subtotal' => $subtotal,
                ];
                $totalAmount += $subtotal;
            }

            $purchaseOrder = PurchaseOrder::create([
                'business_id' => $business->id,
                'supplier_id' => $supplierId,
                'po_number' => $this->generatePoNumber(),
                'total_amount' => round($totalAmount, 2),
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($lineItems as $lineItem) {
                PurchaseItem::create([
                    'purchase_order_id' => $purchaseOrder->id,
                    ...$lineItem,
                ]);
            }

            return $purchaseOrder;
        });
    }

    public function receivePurchaseOrder(PurchaseOrder $purchaseOrder, User $actor): PurchaseOrder
    {
        return DB::transaction(function () use ($purchaseOrder, $actor) {
            $lockedPurchaseOrder = PurchaseOrder::query()
                ->where('business_id', $purchaseOrder->business_id)
                ->whereKey($purchaseOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            $business = Business::query()->findOrFail($lockedPurchaseOrder->business_id);
            $this->ensureActorOwnsBusiness($actor, $business->id);

            if ($lockedPurchaseOrder->status !== 'draft') {
                throw ValidationException::withMessages([
                    'purchase_order' => 'Hanya Purchase Order berstatus draf yang dapat diterima.',
                ]);
            }

            $items = PurchaseItem::query()
                ->where('purchase_order_id', $lockedPurchaseOrder->id)
                ->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'purchase_order' => 'Purchase Order tidak memiliki item untuk diterima.',
                ]);
            }

            foreach ($items as $item) {
                $product = Product::query()
                    ->where('business_id', $business->id)
                    ->where('item_type', 'physical')
                    ->whereKey($item->product_id)
                    ->first();

                if ($product === null) {
                    throw ValidationException::withMessages([
                        'purchase_order' => 'Purchase Order berisi produk yang bukan milik usaha atau bukan produk fisik.',
                    ]);
                }

                $this->inventoryService->recordMovement(
                    $business,
                    $product,
                    $actor,
                    $item->qty,
                    'purchase_in',
                    "Penerimaan PO {$lockedPurchaseOrder->po_number}",
                    'purchase_order',
                    $lockedPurchaseOrder->id
                );

                if ((float) $item->unit_cost > 0) {
                    Product::query()
                        ->where('business_id', $business->id)
                        ->whereKey($product->id)
                        ->update(['cost_price' => $item->unit_cost]);
                }
            }

            $receivedAt = now();
            $lockedPurchaseOrder->update([
                'status' => 'received',
                'received_at' => $receivedAt,
            ]);

            FinancialTransaction::create([
                'business_id' => $business->id,
                'type' => 'expense',
                'category' => 'Pembelian Stok',
                'amount' => $lockedPurchaseOrder->total_amount,
                'transaction_date' => $receivedAt->toDateString(),
                'reference_type' => 'purchase_order',
                'reference_id' => $lockedPurchaseOrder->id,
                'description' => "Pembelian stok via {$lockedPurchaseOrder->po_number}",
                'created_by' => $actor->id,
            ]);

            return $lockedPurchaseOrder;
        });
    }

    public function cancelPurchaseOrder(PurchaseOrder $purchaseOrder): PurchaseOrder
    {
        return DB::transaction(function () use ($purchaseOrder) {
            $lockedPurchaseOrder = PurchaseOrder::query()
                ->where('business_id', $purchaseOrder->business_id)
                ->whereKey($purchaseOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPurchaseOrder->status !== 'draft') {
                throw ValidationException::withMessages([
                    'purchase_order' => 'Hanya Purchase Order berstatus draf yang dapat dibatalkan.',
                ]);
            }

            $lockedPurchaseOrder->update(['status' => 'cancelled']);

            return $lockedPurchaseOrder;
        });
    }

    private function ensureActorOwnsBusiness(User $actor, int $businessId): void
    {
        if ($actor->currentBusiness()?->id !== $businessId) {
            throw ValidationException::withMessages([
                'business_id' => 'Pengguna tidak berwenang mengelola Purchase Order usaha ini.',
            ]);
        }
    }

    private function generatePoNumber(): string
    {
        do {
            $number = 'PO-' . now()->format('Ymd') . '-' . Str::upper(Str::random(4));
        } while (PurchaseOrder::query()->where('po_number', $number)->exists());

        return $number;
    }
}
