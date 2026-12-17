<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShoppingCartTest extends TestCase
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

    public function test_guest_and_admin_are_denied_but_business_accounts_can_access_cart(): void
    {
        $this->get(route('cart.index'))->assertRedirect(route('login'));

        $owner = User::factory()->create(['role' => 'umkm_owner']);
        $creativePartner = User::factory()->create(['role' => 'creative_partner']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($owner)->get(route('cart.index'))->assertOk();
        $this->actingAs($creativePartner)->get(route('cart.index'))->assertOk();
        $this->actingAs($admin)->get(route('cart.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('checkout.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('orders.index'))->assertForbidden();
        $this->actingAs($creativePartner)->get(route('checkout.index'))->assertForbidden();
        $this->actingAs($creativePartner)->get(route('orders.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('home'))->assertOk()->assertSee('href="'.route('cart.index').'"', false);
        $this->actingAs($creativePartner)->get(route('home'))->assertOk()->assertSee('href="'.route('cart.index').'"', false);
        $this->actingAs($admin)->get(route('home'))->assertOk()->assertDontSee('href="'.route('cart.index').'"', false);
    }

    public function test_customer_can_add_physical_and_creative_items_and_accumulate_quantity(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [, $productBusiness] = $this->createBusiness('Toko Produk');
        [, $creativeBusiness] = $this->createBusiness('Studio Kreatif', 'approved', true);
        $physical = $this->createProduct($productBusiness, 'Produk Fisik', 'physical', 15000, 5);
        $creative = $this->createProduct($creativeBusiness, 'Jasa Branding', 'creative_service', 30000);

        $this->actingAs($customer)
            ->from(route('marketplace.item.show', ['business' => $productBusiness->slug, 'productSlug' => $physical->slug]))
            ->post(route('cart.items.store'), ['product_id' => $physical->id, 'qty' => 2])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($customer)
            ->post(route('cart.items.store'), ['product_id' => $physical->id, 'qty' => 2])
            ->assertRedirect();

        $this->actingAs($customer)
            ->post(route('cart.items.store'), ['product_id' => $creative->id, 'qty' => 3])
            ->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $physical->id,
            'qty' => 4,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $creative->id,
            'qty' => 3,
        ]);

        $this->get(route('marketplace.item.show', ['business' => $productBusiness->slug, 'productSlug' => $physical->slug]))
            ->assertOk()
            ->assertSee('Tambah ke Keranjang');

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('href="'.route('cart.index').'"', false)
            ->assertSee('class="cart-count">7</span>', false);
    }

    public function test_business_accounts_monitor_only_their_own_products_in_customer_carts(): void
    {
        [$owner, $ownerBusiness] = $this->createBusiness('Toko Pemilik');
        [$creativePartner, $creativeBusiness] = $this->createBusiness('Studio Kreatif', 'approved', true);
        [, $otherBusiness] = $this->createBusiness('Toko Lain');
        $ownerProduct = $this->createProduct($ownerBusiness, 'Produk Pemilik', 'physical', 20000, 5);
        $creativeProduct = $this->createProduct($creativeBusiness, 'Paket Foto Mitra', 'creative_service', 50000);
        $otherProduct = $this->createProduct($otherBusiness, 'Produk Tenant Lain', 'physical', 100000, 10);
        $customerA = User::factory()->create(['role' => 'customer', 'name' => 'Pelanggan Satu']);
        $customerB = User::factory()->create(['role' => 'customer', 'name' => 'Pelanggan Dua']);

        $this->actingAs($customerA)->post(route('cart.items.store'), ['product_id' => $ownerProduct->id, 'qty' => 3])
            ->assertSessionHas('success');
        $this->post(route('cart.items.store'), ['product_id' => $creativeProduct->id, 'qty' => 2])
            ->assertSessionHas('success');
        $this->post(route('cart.items.store'), ['product_id' => $otherProduct->id, 'qty' => 4])
            ->assertSessionHas('success');
        $this->actingAs($customerB)->post(route('cart.items.store'), ['product_id' => $ownerProduct->id, 'qty' => 2])
            ->assertSessionHas('success');
        $ownerProduct->inventory()->update(['current_stock' => 1]);

        $this->actingAs($owner)->get(route('marketplace.item.show', [
            'business' => $ownerBusiness->slug,
            'productSlug' => $ownerProduct->slug,
        ]))
            ->assertOk()
            ->assertSee('Akun usaha tidak melakukan pembelian lewat keranjang.')
            ->assertDontSee('Tambah ke Keranjang');

        $this->actingAs($creativePartner)->get(route('marketplace.item.show', [
            'business' => $creativeBusiness->slug,
            'productSlug' => $creativeProduct->slug,
        ]))
            ->assertOk()
            ->assertSee('Akun usaha tidak melakukan pembelian lewat keranjang.')
            ->assertDontSee('Tambah ke Keranjang');

        $ownerResponse = $this->actingAs($owner)->get(route('cart.index'));
        $ownerResponse->assertOk()
            ->assertSee('Produk Usaha Anda di Keranjang Pelanggan')
            ->assertSee('Pelanggan Satu')
            ->assertSee('Pelanggan Dua')
            ->assertSee('Produk Pemilik')
            ->assertSee('Jumlah di Keranjang')
            ->assertSee('Stok kurang dari minat')
            ->assertSee('class="cart-count">5</span>', false)
            ->assertDontSee('Produk Tenant Lain')
            ->assertDontSee('Paket Foto Mitra');
        $ownerResponse->assertViewHas('monitorMetrics', fn (array $metrics): bool => $metrics['total_units'] === 5
            && $metrics['interested_customers'] === 2
            && $metrics['potential_value'] === 100000.0);
        $this->get(route('home'))->assertOk()->assertSee('class="cart-count">5</span>', false);

        $creativeResponse = $this->actingAs($creativePartner)->get(route('cart.index'));
        $creativeResponse->assertOk()
            ->assertSee('Paket Foto Mitra')
            ->assertSee('class="cart-count">2</span>', false)
            ->assertDontSee('Produk Tenant Lain')
            ->assertDontSee('Produk Pemilik');
        $creativeResponse->assertViewHas('monitorMetrics', fn (array $metrics): bool => $metrics['total_units'] === 2
            && $metrics['interested_customers'] === 1
            && $metrics['potential_value'] === 100000.0);
        $this->get(route('home'))->assertOk()->assertSee('class="cart-count">2</span>', false);

        $this->actingAs($owner)
            ->post(route('cart.items.store'), ['product_id' => $creativeProduct->id, 'qty' => 1])
            ->assertForbidden();
    }

    public function test_guest_sees_login_call_to_action_on_item_detail(): void
    {
        [, $business] = $this->createBusiness('Toko Publik');
        $product = $this->createProduct($business, 'Produk Publik', 'physical', 10000, 2);

        $this->get(route('marketplace.item.show', ['business' => $business->slug, 'productSlug' => $product->slug]))
            ->assertOk()
            ->assertSee('Masuk untuk Menambahkan ke Keranjang')
            ->assertSee(route('login'));
    }

    public function test_cart_rejects_quantity_above_stock_inactive_products_and_unapproved_businesses(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [, $approvedBusiness] = $this->createBusiness('Toko Stok');
        [, $pendingBusiness] = $this->createBusiness('Toko Pending', 'pending');
        $limitedProduct = $this->createProduct($approvedBusiness, 'Stok Terbatas', 'physical', 10000, 2);
        $emptyProduct = $this->createProduct($approvedBusiness, 'Stok Kosong', 'physical', 10000, 0);
        $inactiveProduct = $this->createProduct($approvedBusiness, 'Produk Nonaktif', 'physical', 10000, 5, false);
        $pendingProduct = $this->createProduct($pendingBusiness, 'Produk Pending', 'physical', 10000, 5);

        $this->actingAs($customer)
            ->post(route('cart.items.store'), ['product_id' => $limitedProduct->id, 'qty' => 3])
            ->assertSessionHasErrors('qty');

        $this->post(route('cart.items.store'), ['product_id' => $emptyProduct->id, 'qty' => 1])
            ->assertSessionHasErrors('qty');

        $this->post(route('cart.items.store'), ['product_id' => $inactiveProduct->id, 'qty' => 1])
            ->assertSessionHasErrors('product_id');

        $this->post(route('cart.items.store'), ['product_id' => $pendingProduct->id, 'qty' => 1])
            ->assertSessionHasErrors('product_id');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_customer_can_update_and_remove_owned_cart_item(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [, $business] = $this->createBusiness('Toko Kelola');
        $product = $this->createProduct($business, 'Produk Kelola', 'physical', 10000, 5);

        $this->actingAs($customer)->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'qty' => 2,
        ]);
        $item = CartItem::query()->firstOrFail();

        $this->patch(route('cart.items.update', $item), ['qty' => 4])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'qty' => 4]);
        $this->patch(route('cart.items.update', $item), ['qty' => 6])
            ->assertSessionHasErrors('qty');
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'qty' => 4]);

        $this->delete(route('cart.items.destroy', $item))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_cart_groups_items_by_store_and_calculates_store_and_grand_totals(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [, $firstBusiness] = $this->createBusiness('Toko Satu');
        [, $secondBusiness] = $this->createBusiness('Mitra Kreatif', 'approved', true);
        $firstProduct = $this->createProduct($firstBusiness, 'Produk Satu', 'physical', 15000, 4);
        $secondProduct = $this->createProduct($secondBusiness, 'Jasa Dua', 'creative_service', 22500);

        $this->actingAs($customer)->post(route('cart.items.store'), [
            'product_id' => $firstProduct->id,
            'qty' => 2,
        ]);
        $this->post(route('cart.items.store'), [
            'product_id' => $secondProduct->id,
            'qty' => 3,
        ]);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Toko Satu')
            ->assertSee('Mitra Kreatif')
            ->assertSee('Subtotal toko: Rp 30.000')
            ->assertSee('Subtotal toko: Rp 67.500')
            ->assertSee('Grand total')
            ->assertSee('Rp 97.500')
            ->assertSee('Lanjut ke Checkout')
            ->assertSee('href="'.route('checkout.index').'"', false)
            ->assertViewHas('summary', function (array $summary): bool {
                $this->assertSame(5, $summary['total_items']);
                $this->assertEquals(97500, $summary['grand_total']);
                $this->assertCount(2, $summary['groups']);
                $this->assertEqualsCanonicalizing([30000, 67500], array_column($summary['groups'], 'subtotal'));

                return true;
            });
    }

    public function test_customer_cannot_update_or_delete_another_customers_cart_item(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);
        [, $business] = $this->createBusiness('Toko Aman');
        $product = $this->createProduct($business, 'Produk Aman', 'physical', 10000, 5);

        $this->actingAs($customerB)->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'qty' => 2,
        ]);
        $item = CartItem::query()->firstOrFail();

        $this->actingAs($customerA)
            ->patch(route('cart.items.update', $item), ['qty' => 3])
            ->assertForbidden();

        $this->actingAs($customerA)
            ->delete(route('cart.items.destroy', $item))
            ->assertForbidden();

        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'qty' => 2]);
    }

    /**
     * @return array{0: User, 1: Business}
     */
    private function createBusiness(string $name, string $status = 'approved', bool $creative = false): array
    {
        $owner = User::factory()->create([
            'role' => $creative ? 'creative_partner' : 'umkm_owner',
        ]);
        $business = Business::create([
            'user_id' => $owner->id,
            'category_id' => $creative ? $this->creativeCategory->id : $this->productCategory->id,
            'name' => $name,
            'slug' => str($name)->slug().'-'.$owner->id,
            'business_type' => $creative ? 'creative' : 'product',
            'address' => 'Jl. Pengujian No. 10',
            'district' => 'Coblong',
            'city' => 'Kota Bandung',
            'verification_status' => $status,
        ]);

        return [$owner, $business];
    }

    private function createProduct(
        Business $business,
        string $name,
        string $type,
        int $price,
        ?int $stock = null,
        bool $active = true
    ): Product {
        $product = Product::create([
            'business_id' => $business->id,
            'category_id' => $type === 'creative_service' ? $this->creativeCategory->id : $this->productCategory->id,
            'item_type' => $type,
            'name' => $name,
            'slug' => str($name)->slug().'-'.$business->id,
            'description' => 'Deskripsi '.$name,
            'price' => $price,
            'cost_price' => 5000,
            'unit' => $type === 'physical' ? 'pcs' : 'paket',
            'is_active' => $active,
        ]);

        if ($type === 'physical') {
            Inventory::create([
                'product_id' => $product->id,
                'business_id' => $business->id,
                'current_stock' => $stock ?? 0,
                'min_stock' => 1,
                'lead_time_days' => 3,
            ]);
        }

        return $product;
    }

}
