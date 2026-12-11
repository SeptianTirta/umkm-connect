<?php

namespace App\Services\Inventory;

use App\Models\Business;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Business $business, array $data): Supplier
    {
        return DB::transaction(fn () => $business->suppliers()->create($data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Business $business, Supplier $supplier, array $data): Supplier
    {
        $this->assertSupplierBelongsToBusiness($business, $supplier);

        return DB::transaction(function () use ($business, $supplier, $data) {
            $storedSupplier = Supplier::query()
                ->where('business_id', $business->id)
                ->whereKey($supplier->id)
                ->lockForUpdate()
                ->firstOrFail();
            $storedSupplier->update($data);

            return $storedSupplier->fresh();
        });
    }

    public function delete(Business $business, Supplier $supplier): void
    {
        $this->assertSupplierBelongsToBusiness($business, $supplier);

        DB::transaction(function () use ($business, $supplier) {
            $storedSupplier = Supplier::query()
                ->where('business_id', $business->id)
                ->whereKey($supplier->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                PurchaseOrder::query()
                    ->where('business_id', $business->id)
                    ->where('supplier_id', $storedSupplier->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'supplier' => 'Pemasok tidak dapat dihapus karena masih terhubung dengan Purchase Order.',
                ]);
            }

            $storedSupplier->delete();
        });
    }

    private function assertSupplierBelongsToBusiness(Business $business, Supplier $supplier): void
    {
        if ($supplier->business_id !== $business->id) {
            throw ValidationException::withMessages([
                'supplier' => 'Pemasok tidak dimiliki oleh usaha yang sedang aktif.',
            ]);
        }
    }
}
