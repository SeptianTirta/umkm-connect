<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private Category $productCategory;

    private Category $creativeCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->productCategory = Category::create([
            'name' => 'Kuliner',
            'slug' => 'kuliner',
            'type' => 'product',
        ]);
        $this->creativeCategory = Category::create([
            'name' => 'Desain Grafis',
            'slug' => 'desain-grafis',
            'type' => 'creative',
        ]);
    }

    public function test_manual_stock_in_and_out_updates_balance_and_records_movements(): void
    {
        [$owner, $business] = $this->createBusiness('umkm_owner', $this->productCategory, 'product');
        $product = $this->createProduct($business, $this->productCategory, 'Teh Herbal', 5, 2, 1000);

        $this->actingAs($owner)
            ->from(route('dashboard.inventories.index'))
            ->post(route('dashboard.inventories.adjust'), [
                'product_id' => $product->id,
                'direction' => 'in',
                'qty' => 3,
                'notes' => 'Stok hasil produksi tambahan',
            ])
            ->assertRedirect(route('dashboard.inventories.index'))
            ->assertSessionHas('success');

        $this->assertSame(8, $product->inventory()->firstOrFail()->current_stock);
        $this->assertDatabaseHas('stock_movements', [
            'business_id' => $business->id,
            'product_id' => $product->id,
            'type' => 'adjustment',
            'qty_change' => 3,
            'balance_after' => 8,
            'reference_type' => 'manual',
            'reference_id' => null,
            'notes' => 'Stok hasil produksi tambahan',
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->from(route('dashboard.inventories.index'))
            ->post(route('dashboard.inventories.adjust'), [
                'product_id' => $product->id,
                'direction' => 'out',
                'qty' => 2,
                'notes' => 'Barang rusak saat pemeriksaan',
            ])
            ->assertRedirect(route('dashboard.inventories.index'))
            ->assertSessionHas('success');

        $this->assertSame(6, $product->inventory()->firstOrFail()->current_stock);
        $this->assertDatabaseHas('stock_movements', [
            'business_id' => $business->id,
            'product_id' => $product->id,
            'type' => 'adjustment',
            'qty_change' => -2,
            'balance_after' => 6,
            'notes' => 'Barang rusak saat pemeriksaan',
            'created_by' => $owner->id,
        ]);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_stock_adjustment_that_would_make_balance_negative_is_rejected(): void
    {
        [$owner] = $this->createBusiness('umkm_owner', $this->productCategory, 'product');
        $business = $owner->currentBusiness();
        $product = $this->createProduct($business, $this->productCategory, 'Kue Kering', 2, 1, 2000);

        $this->actingAs($owner)
            ->from(route('dashboard.inventories.index'))
            ->post(route('dashboard.inventories.adjust'), [
                'product_id' => $product->id,
                'direction' => 'out',
                'qty' => 3,
                'notes' => 'Penjualan manual',
            ])
            ->assertRedirect(route('dashboard.inventories.index'))
            ->assertSessionHasErrors('qty');

        $this->assertSame(2, $product->inventory()->firstOrFail()->current_stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_other_business_products_are_rejected_by_request_and_service(): void
    {
        [$ownerA] = $this->createBusiness('umkm_owner', $this->productCategory, 'product', 'Toko A');
        [, $businessB] = $this->createBusiness('umkm_owner', $this->productCategory, 'product', 'Toko B');
        $productB = $this->createProduct($businessB, $this->productCategory, 'Produk Toko B', 4, 1, 1000);

        $this->actingAs($ownerA)
            ->from(route('dashboard.inventories.index'))
            ->post(route('dashboard.inventories.adjust'), [
                'product_id' => $productB->id,
                'direction' => 'in',
                'qty' => 1,
                'notes' => 'Tidak boleh lintas usaha',
            ])
            ->assertRedirect(route('dashboard.inventories.index'))
            ->assertSessionHasErrors('product_id');

        try {
            app(InventoryService::class)->recordMovement(
                $ownerA->currentBusiness(),
                $productB,
                $ownerA,
                1
            );
            $this->fail('The inventory service must reject products owned by another business.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('product_id', $exception->errors());
        }

        $this->assertSame(4, $productB->inventory()->firstOrFail()->current_stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_creative_services_cannot_be_adjusted(): void
    {
        [$partner, $business] = $this->createBusiness('creative_partner', $this->creativeCategory, 'creative');
        $service = Product::create([
            'business_id' => $business->id,
            'category_id' => $this->creativeCategory->id,
            'item_type' => 'creative_service',
            'name' => 'Paket Desain Logo',
            'slug' => 'paket-desain-logo',
            'price' => 250000,
            'cost_price' => 50000,
            'unit' => 'paket',
            'is_active' => true,
        ]);

        $this->actingAs($partner)
            ->from(route('dashboard.inventories.index'))
            ->post(route('dashboard.inventories.adjust'), [
                'product_id' => $service->id,
                'direction' => 'in',
                'qty' => 1,
                'notes' => 'Jasa tidak memiliki stok fisik',
            ])
            ->assertRedirect(route('dashboard.inventories.index'))
            ->assertSessionHasErrors('product_id');

        try {
            app(InventoryService::class)->recordMovement($business, $service, $partner, 1);
            $this->fail('The inventory service must reject creative services.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('product_id', $exception->errors());
        }

        $this->assertDatabaseCount('inventories', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_low_stock_filter_and_inventory_summary_are_business_scoped(): void
    {
        [$owner, $business] = $this->createBusiness('umkm_owner', $this->productCategory, 'product');
        $lowStockProduct = $this->createProduct($business, $this->productCategory, 'Sambal Menipis', 3, 3, 1000);
        $safeProduct = $this->createProduct($business, $this->productCategory, 'Sambal Aman', 10, 2, 2000);
        [, $otherBusiness] = $this->createBusiness('umkm_owner', $this->productCategory, 'product', 'Usaha Lain');
        $this->createProduct($otherBusiness, $this->productCategory, 'Produk Tenant Lain', 90, 1, 5000);

        $this->actingAs($owner)
            ->get(route('dashboard.inventories.index', ['low_stock' => 1]))
            ->assertOk()
            ->assertSee('Total SKU Fisik')
            ->assertSee('<td>Sambal Menipis</td>', false)
            ->assertDontSee('<td>Sambal Aman</td>', false)
            ->assertDontSee('Produk Tenant Lain')
            ->assertSee('Rp 23.000');

        $this->assertDatabaseHas('inventories', [
            'product_id' => $lowStockProduct->id,
            'business_id' => $business->id,
        ]);
        $this->assertDatabaseHas('inventories', [
            'product_id' => $safeProduct->id,
            'business_id' => $business->id,
        ]);
    }

    public function test_movement_history_can_be_filtered_by_product_and_type(): void
    {
        [$owner, $business] = $this->createBusiness('umkm_owner', $this->productCategory, 'product');
        $productA = $this->createProduct($business, $this->productCategory, 'Produk Mutasi A', 5, 1, 1000);
        $productB = $this->createProduct($business, $this->productCategory, 'Produk Mutasi B', 5, 1, 1000);

        $service = app(InventoryService::class);
        $service->recordMovement($business, $productA, $owner, 1, 'adjustment', 'Catatan untuk produk A');
        $service->recordMovement($business, $productB, $owner, -1, 'sale_out', 'Catatan untuk produk B');

        $this->actingAs($owner)
            ->get(route('dashboard.inventories.index', [
                'product_id' => $productA->id,
                'type' => 'adjustment',
            ]))
            ->assertOk()
            ->assertSee('Catatan untuk produk A')
            ->assertDontSee('Catatan untuk produk B');
    }

    /**
     * @return array{0: User, 1: Business}
     */
    private function createBusiness(
        string $role,
        Category $category,
        string $type,
        string $name = 'Usaha Uji'
    ): array {
        $owner = User::factory()->create(['role' => $role]);
        $business = Business::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)) . '-' . $owner->id,
            'business_type' => $type,
            'address' => 'Jl. Pengujian No. 1',
            'district' => 'Coblong',
            'city' => 'Kota Bandung',
            'verification_status' => 'approved',
        ]);

        return [$owner, $business];
    }

    private function createProduct(
        Business $business,
        Category $category,
        string $name,
        int $currentStock,
        int $minStock,
        int $costPrice
    ): Product {
        $product = Product::create([
            'business_id' => $business->id,
            'category_id' => $category->id,
            'item_type' => 'physical',
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)),
            'price' => $costPrice * 2,
            'cost_price' => $costPrice,
            'unit' => 'pcs',
            'is_active' => true,
        ]);

        Inventory::create([
            'product_id' => $product->id,
            'business_id' => $business->id,
            'current_stock' => $currentStock,
            'min_stock' => $minStock,
            'lead_time_days' => 3,
        ]);

        return $product;
    }
}
