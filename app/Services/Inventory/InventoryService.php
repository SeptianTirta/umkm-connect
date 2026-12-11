<?php

namespace App\Services\Inventory;

use App\Models\Business;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /**
     * Record a stock change and its audit movement atomically.
     */
    public function recordMovement(
        Business $business,
        Product $product,
        User $actor,
        int $qtyChange,
        string $type = 'adjustment',
        ?string $notes = null,
        ?string $referenceType = null,
        ?int $referenceId = null
    ): StockMovement {
        return DB::transaction(function () use ($business, $product, $actor, $qtyChange, $type, $notes, $referenceType, $referenceId) {
            if ($product->business_id !== $business->id) {
                throw ValidationException::withMessages([
                    'product_id' => 'Produk tidak dimiliki oleh usaha yang sedang aktif.',
                ]);
            }

            if ($product->item_type !== 'physical') {
                throw ValidationException::withMessages([
                    'product_id' => 'Persediaan hanya dapat disesuaikan untuk produk fisik.',
                ]);
            }

            if ($qtyChange === 0) {
                throw ValidationException::withMessages([
                    'qty' => 'Jumlah perubahan stok tidak boleh nol.',
                ]);
            }

            if (! in_array($type, ['initial', 'purchase_in', 'sale_out', 'return_in', 'adjustment'], true)) {
                throw ValidationException::withMessages([
                    'type' => 'Jenis mutasi stok tidak valid.',
                ]);
            }

            $inventory = Inventory::query()
                ->where('business_id', $business->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            if ($inventory === null) {
                throw ValidationException::withMessages([
                    'product_id' => 'Catatan persediaan untuk produk ini tidak ditemukan.',
                ]);
            }

            $balanceAfter = $inventory->current_stock + $qtyChange;
            if ($balanceAfter < 0) {
                throw ValidationException::withMessages([
                    'qty' => 'Stok tidak mencukupi. Saldo persediaan tidak boleh menjadi negatif.',
                ]);
            }

            $inventory->current_stock = $balanceAfter;
            $inventory->save();

            return StockMovement::create([
                'business_id' => $business->id,
                'product_id' => $product->id,
                'type' => $type,
                'qty_change' => $qtyChange,
                'balance_after' => $balanceAfter,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'created_by' => $actor->id,
            ]);
        });
    }
}
