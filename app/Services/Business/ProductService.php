<?php

namespace App\Services\Business;

use App\Models\Business;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ProductService
{
    public function resolveItemType(Business $business): string
    {
        return match ($business->business_type) {
            'product' => 'physical',
            'creative' => 'creative_service',
            default => throw new InvalidArgumentException('Jenis usaha tidak valid.'),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Business $business, User $actor, array $data, ?UploadedFile $image = null): Product
    {
        $category = Category::query()->find($data['category_id']);
        if (! $category || $category->type !== $business->business_type) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori yang dipilih tidak sesuai dengan jenis usaha Anda.',
            ]);
        }

        $imagePath = null;

        try {
            return DB::transaction(function () use ($business, $actor, $data, $image, &$imagePath) {
                if ($image !== null) {
                    $imagePath = $image->store('products', 'public');
                    if ($imagePath === false) {
                        throw new RuntimeException('Foto produk gagal disimpan.');
                    }
                }

                $itemType = $this->resolveItemType($business);
                $product = Product::create([
                    'business_id' => $business->id,
                    'category_id' => $data['category_id'],
                    'item_type' => $itemType,
                    'name' => $data['name'],
                    'slug' => $this->generateUniqueSlug($data['name'], $business->id),
                    'sku' => $data['sku'] ?? null,
                    'description' => $data['description'] ?? null,
                    'price' => $data['price'],
                    'cost_price' => $data['cost_price'] ?? 0,
                    'unit' => $data['unit'],
                    'image_path' => $imagePath,
                    'is_active' => $data['is_active'] ?? true,
                ]);

                if ($itemType === 'physical') {
                    $initialStock = (int) $data['initial_stock'];

                    Inventory::create([
                        'product_id' => $product->id,
                        'business_id' => $business->id,
                        'current_stock' => $initialStock,
                        'min_stock' => $data['min_stock'],
                        'lead_time_days' => $data['lead_time_days'],
                    ]);

                    if ($initialStock > 0) {
                        StockMovement::create([
                            'business_id' => $business->id,
                            'product_id' => $product->id,
                            'type' => 'initial',
                            'qty_change' => $initialStock,
                            'balance_after' => $initialStock,
                            'reference_type' => 'product',
                            'reference_id' => $product->id,
                            'created_by' => $actor->id,
                        ]);
                    }
                }

                return $product;
            });
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data, ?UploadedFile $image = null): Product
    {
        $business = Business::query()->findOrFail($product->business_id);
        $category = Category::query()->find($data['category_id']);
        if (! $category || $category->type !== $business->business_type) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori yang dipilih tidak sesuai dengan jenis usaha Anda.',
            ]);
        }

        $newImagePath = null;
        $oldImagePath = $product->image_path;

        try {
            $updatedProduct = DB::transaction(function () use ($product, $business, $data, $image, &$newImagePath) {
                $storedProduct = Product::query()
                    ->where('business_id', $business->id)
                    ->whereKey($product->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($image !== null) {
                    $newImagePath = $image->store('products', 'public');
                    if ($newImagePath === false) {
                        throw new RuntimeException('Foto produk gagal disimpan.');
                    }
                }

                $nameChanged = $storedProduct->name !== $data['name'];
                $attributes = [
                    'category_id' => $data['category_id'],
                    'name' => $data['name'],
                    'sku' => $data['sku'] ?? null,
                    'description' => $data['description'] ?? null,
                    'price' => $data['price'],
                    'cost_price' => $data['cost_price'] ?? 0,
                    'unit' => $data['unit'],
                    'is_active' => $data['is_active'] ?? $storedProduct->is_active,
                ];

                if ($nameChanged) {
                    $attributes['slug'] = $this->generateUniqueSlug($data['name'], $business->id, $storedProduct->id);
                }

                if ($newImagePath !== null) {
                    $attributes['image_path'] = $newImagePath;
                }

                $storedProduct->update($attributes);

                if (
                    $storedProduct->item_type === 'physical'
                    && Inventory::query()
                        ->where('business_id', $business->id)
                        ->where('product_id', $storedProduct->id)
                        ->exists()
                ) {
                    $inventoryAttributes = [];
                    foreach (['min_stock', 'lead_time_days'] as $field) {
                        if (array_key_exists($field, $data) && $data[$field] !== null) {
                            $inventoryAttributes[$field] = $data[$field];
                        }
                    }

                    if ($inventoryAttributes !== []) {
                        Inventory::query()
                            ->where('business_id', $business->id)
                            ->where('product_id', $storedProduct->id)
                            ->update($inventoryAttributes);
                    }
                }

                return $storedProduct->fresh();
            });
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        if ($newImagePath !== null && $oldImagePath !== null && ! Storage::disk('public')->delete($oldImagePath)) {
            throw new RuntimeException('Foto produk lama gagal dihapus.');
        }

        return $updatedProduct;
    }

    public function delete(Product $product): void
    {
        $imagePath = $product->image_path;

        DB::transaction(function () use ($product) {
            $storedProduct = Product::query()
                ->where('business_id', $product->business_id)
                ->whereKey($product->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($storedProduct->orderItems()->exists() || $storedProduct->purchaseItems()->exists()) {
                throw ValidationException::withMessages([
                    'product' => 'Produk yang sudah digunakan dalam pesanan atau pembelian tidak dapat dihapus.',
                ]);
            }

            $storedProduct->delete();
        });

        if ($imagePath !== null && ! Storage::disk('public')->delete($imagePath)) {
            throw new RuntimeException('Foto produk gagal dihapus.');
        }
    }

    private function generateUniqueSlug(string $name, int $businessId, ?int $ignoreProductId = null): string
    {
        $baseSlug = Str::slug($name) ?: 'produk';
        $slug = $baseSlug;
        $counter = 2;

        while (
            Product::query()
                ->where('business_id', $businessId)
                ->when($ignoreProductId, fn ($query) => $query->where('id', '!=', $ignoreProductId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
