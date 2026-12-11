<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductManagementTest extends TestCase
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

    public function test_physical_product_crud_creates_inventory_and_initial_movement_and_preserves_live_stock(): void
    {
        Storage::fake('public');
        [$owner, $business] = $this->createBusiness('umkm_owner', $this->productCategory, 'product');

        $this->actingAs($owner)
            ->get(route('dashboard.products.index'))
            ->assertOk()
            ->assertSee('Belum ada produk atau jasa');

        $this->actingAs($owner)
            ->get(route('dashboard.products.create'))
            ->assertOk()
            ->assertSee('Stok Awal');

        $this->actingAs($owner)
            ->post(route('dashboard.products.store'), $this->productPayload($this->productCategory->id, [
                'initial_stock' => 7,
                'min_stock' => 2,
                'lead_time_days' => 4,
                'image' => UploadedFile::fake()->image('produk.png', 100, 100),
            ]))
            ->assertRedirect(route('dashboard.products.index'))
            ->assertSessionHas('success');

        $product = Product::query()->where('business_id', $business->id)->firstOrFail();
        $this->assertSame('physical', $product->item_type);
        $this->assertSame('produk-uji', $product->slug);
        $this->assertStringStartsWith('products/', $product->image_path);
        Storage::disk('public')->assertExists($product->image_path);

        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'business_id' => $business->id,
            'current_stock' => 7,
            'min_stock' => 2,
            'lead_time_days' => 4,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'business_id' => $business->id,
            'product_id' => $product->id,
            'type' => 'initial',
            'qty_change' => 7,
            'balance_after' => 7,
            'reference_type' => 'product',
            'reference_id' => $product->id,
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->post(route('dashboard.products.store'), $this->productPayload($this->productCategory->id, [
                'name' => 'Produk Uji',
                'sku' => 'SKU-2',
                'initial_stock' => 0,
            ]))
            ->assertRedirect(route('dashboard.products.index'));

        $this->assertDatabaseHas('products', [
            'business_id' => $business->id,
            'name' => 'Produk Uji',
            'slug' => 'produk-uji-2',
        ]);
        $this->assertDatabaseCount('stock_movements', 1);

        $replacementImage = UploadedFile::fake()->image('produk-baru.png', 100, 100);
        $oldImagePath = $product->image_path;
        $this->actingAs($owner)
            ->put(route('dashboard.products.update', $product), $this->productPayload($this->productCategory->id, [
                'name' => 'Produk Baru',
                'initial_stock' => 999,
                'min_stock' => 5,
                'lead_time_days' => 8,
                'image' => $replacementImage,
            ]))
            ->assertRedirect(route('dashboard.products.index'))
            ->assertSessionHas('success');

        $product->refresh();
        $this->assertSame('produk-baru', $product->slug);
        $this->assertSame('Produk Baru', $product->name);
        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'current_stock' => 7,
            'min_stock' => 5,
            'lead_time_days' => 8,
        ]);
        Storage::disk('public')->assertMissing($oldImagePath);
        Storage::disk('public')->assertExists($product->image_path);

        $newImagePath = $product->image_path;
        $this->actingAs($owner)
            ->delete(route('dashboard.products.destroy', $product))
            ->assertRedirect(route('dashboard.products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('inventories', ['product_id' => $product->id]);
        $this->assertDatabaseMissing('stock_movements', ['product_id' => $product->id]);
        Storage::disk('public')->assertMissing($newImagePath);
    }

    public function test_creative_service_crud_never_creates_inventory_or_stock_movements(): void
    {
        Storage::fake('public');
        [$partner, $business] = $this->createBusiness('creative_partner', $this->creativeCategory, 'creative');

        $this->actingAs($partner)
            ->get(route('dashboard.products.create'))
            ->assertOk()
            ->assertDontSee('Stok Awal')
            ->assertDontSee('Batas Stok Minimum');

        $this->actingAs($partner)
            ->post(route('dashboard.products.store'), $this->productPayload($this->creativeCategory->id, [
                'initial_stock' => 50,
                'min_stock' => 10,
                'lead_time_days' => 2,
            ]))
            ->assertRedirect(route('dashboard.products.index'))
            ->assertSessionHas('success');

        $product = Product::query()->where('business_id', $business->id)->firstOrFail();
        $this->assertSame('creative_service', $product->item_type);
        $this->assertDatabaseCount('inventories', 0);
        $this->assertDatabaseCount('stock_movements', 0);

        $this->actingAs($partner)
            ->put(route('dashboard.products.update', $product), $this->productPayload($this->creativeCategory->id, [
                'name' => 'Paket Branding Baru',
            ]))
            ->assertRedirect(route('dashboard.products.index'));

        $this->assertSame('Paket Branding Baru', $product->fresh()->name);

        $this->actingAs($partner)
            ->delete(route('dashboard.products.destroy', $product))
            ->assertRedirect(route('dashboard.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseCount('inventories', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_product_category_must_match_business_type_and_physical_stock_fields_are_required(): void
    {
        [$owner] = $this->createBusiness('umkm_owner', $this->productCategory, 'product');

        $this->actingAs($owner)
            ->from(route('dashboard.products.create'))
            ->post(route('dashboard.products.store'), $this->productPayload($this->creativeCategory->id))
            ->assertRedirect(route('dashboard.products.create'))
            ->assertSessionHasErrors('category_id');

        $payload = $this->productPayload($this->productCategory->id);
        unset($payload['initial_stock'], $payload['min_stock'], $payload['lead_time_days']);

        $this->actingAs($owner)
            ->from(route('dashboard.products.create'))
            ->post(route('dashboard.products.store'), $payload)
            ->assertRedirect(route('dashboard.products.create'))
            ->assertSessionHasErrors(['initial_stock', 'min_stock', 'lead_time_days']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_user_cannot_view_update_or_delete_another_business_product(): void
    {
        [$ownerA] = $this->createBusiness('umkm_owner', $this->productCategory, 'product', 'Toko A');
        [, $businessB] = $this->createBusiness('umkm_owner', $this->productCategory, 'product', 'Toko B');
        $productB = Product::create([
            'business_id' => $businessB->id,
            'category_id' => $this->productCategory->id,
            'item_type' => 'physical',
            'name' => 'Produk Toko B',
            'slug' => 'produk-toko-b',
            'price' => 10000,
            'cost_price' => 5000,
            'unit' => 'pcs',
            'is_active' => true,
        ]);

        $this->actingAs($ownerA)
            ->get(route('dashboard.products.edit', $productB))
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->put(route('dashboard.products.update', $productB), $this->productPayload($this->productCategory->id))
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->delete(route('dashboard.products.destroy', $productB))
            ->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $productB->id, 'business_id' => $businessB->id]);
    }

    public function test_product_with_order_or_purchase_history_cannot_be_deleted(): void
    {
        [$owner, $business] = $this->createBusiness('umkm_owner', $this->productCategory, 'product');
        $product = Product::create([
            'business_id' => $business->id,
            'category_id' => $this->productCategory->id,
            'item_type' => 'physical',
            'name' => 'Produk Terpakai',
            'slug' => 'produk-terpakai',
            'price' => 10000,
            'cost_price' => 5000,
            'unit' => 'pcs',
            'is_active' => true,
        ]);
        $customer = User::factory()->create(['role' => 'customer']);
        $orderId = DB::table('orders')->insertGetId([
            'order_group_code' => 'GROUP-TEST',
            'order_number' => 'ORDER-TEST',
            'business_id' => $business->id,
            'customer_id' => $customer->id,
            'total_amount' => 10000,
            'status' => 'pending_payment',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('order_items')->insert([
            'order_id' => $orderId,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->name,
            'item_type_snapshot' => 'physical',
            'qty' => 1,
            'unit_price' => 10000,
            'unit_cost_snapshot' => 5000,
            'subtotal' => 10000,
        ]);

        $this->actingAs($owner)
            ->from(route('dashboard.products.index'))
            ->delete(route('dashboard.products.destroy', $product))
            ->assertRedirect(route('dashboard.products.index'))
            ->assertSessionHasErrors('product');

        $this->assertDatabaseHas('products', ['id' => $product->id]);

        DB::table('order_items')->where('product_id', $product->id)->delete();
        $purchaseOrderId = DB::table('purchase_orders')->insertGetId([
            'business_id' => $business->id,
            'po_number' => 'PO-TEST',
            'total_amount' => 5000,
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('purchase_items')->insert([
            'purchase_order_id' => $purchaseOrderId,
            'product_id' => $product->id,
            'qty' => 1,
            'unit_cost' => 5000,
            'subtotal' => 5000,
        ]);

        $this->actingAs($owner)
            ->from(route('dashboard.products.index'))
            ->delete(route('dashboard.products.destroy', $product))
            ->assertRedirect(route('dashboard.products.index'))
            ->assertSessionHasErrors('product');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function productPayload(int $categoryId, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Produk Uji',
            'category_id' => $categoryId,
            'sku' => 'SKU-1',
            'description' => 'Deskripsi item untuk pengujian.',
            'price' => 15000,
            'cost_price' => 8000,
            'unit' => 'pcs',
            'is_active' => 1,
            'initial_stock' => 0,
            'min_stock' => 2,
            'lead_time_days' => 4,
        ], $overrides);
    }
}
