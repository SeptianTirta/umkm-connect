<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutAndOrderTest extends TestCase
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

    public function test_checkout_index_redirects_to_cart_when_cart_is_empty(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('warning', 'Keranjang Anda masih kosong.');
    }

    public function test_shipping_address_is_required_for_physical_items(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [, $business] = $this->createBusiness('Toko Fisik');
        $product = $this->createProduct($business, 'Barang Fisik', 'physical', 20000, 5);
        $this->addCartItem($customer, $product, 2);

        $this->actingAs($customer)
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), [])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors('shipping_address');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_shipping_address_is_optional_for_creative_service_only_checkout(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [, $business] = $this->createBusiness('Studio Kreatif', true);
        $service = $this->createProduct($business, 'Paket Desain', 'creative_service', 45000);
        $this->addCartItem($customer, $service, 1);

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('opsional untuk jasa kreatif');

        $this->actingAs($customer)
            ->post(route('checkout.store'), [])
            ->assertRedirect(route('orders.index', ['group' => Order::query()->value('order_group_code')]))
            ->assertSessionHas('success');

        $order = Order::query()->firstOrFail();
        $this->assertNull($order->shipping_address);
        $this->assertSame('pending_payment', $order->status);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_multi_store_checkout_splits_orders_with_shared_group_and_creates_snapshots_and_unpaid_payments(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [, $firstBusiness] = $this->createBusiness('Toko Pertama');
        [, $secondBusiness] = $this->createBusiness('Studio Kedua', true);
        $physical = $this->createProduct($firstBusiness, 'Kopi Lama', 'physical', 15000, 8, 6000);
        $creative = $this->createProduct($secondBusiness, 'Desain Lama', 'creative_service', 25000, null, 9000);
        $this->addCartItem($customer, $physical, 2);
        $this->addCartItem($customer, $creative, 3);

        $response = $this->actingAs($customer)->post(route('checkout.store'), [
            'shipping_address' => 'Jl. Merdeka No. 12, Bandung',
            'customer_notes' => 'Mohon dikemas dengan baik.',
            'customer_notes_by_business' => [
                $secondBusiness->id => 'Gunakan warna biru.',
            ],
        ]);

        $this->assertDatabaseCount('orders', 2);
        $orders = Order::query()->where('customer_id', $customer->id)->orderBy('business_id')->get();
        $this->assertCount(2, $orders);
        $this->assertSame($orders[0]->order_group_code, $orders[1]->order_group_code);
        $this->assertNotSame($orders[0]->order_number, $orders[1]->order_number);
        $this->assertMatchesRegularExpression('/^GRP-\d{8}-[A-Z0-9]{6}$/', $orders[0]->order_group_code);
        $this->assertMatchesRegularExpression('/^ORD-\d{8}-[A-Z0-9]{6}$/', $orders[0]->order_number);

        $firstOrder = $orders->firstWhere('business_id', $firstBusiness->id);
        $secondOrder = $orders->firstWhere('business_id', $secondBusiness->id);
        $this->assertSame('pending_payment', $firstOrder->status);
        $this->assertSame('marketplace', $firstOrder->source_channel);
        $this->assertSame('30000.00', $firstOrder->total_amount);
        $this->assertSame('75000.00', $secondOrder->total_amount);
        $this->assertSame('Mohon dikemas dengan baik.', $firstOrder->customer_notes);
        $this->assertSame('Gunakan warna biru.', $secondOrder->customer_notes);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $firstOrder->id,
            'product_id' => $physical->id,
            'product_name_snapshot' => 'Kopi Lama',
            'item_type_snapshot' => 'physical',
            'qty' => 2,
            'unit_price' => '15000.00',
            'unit_cost_snapshot' => '6000.00',
            'subtotal' => '30000.00',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $secondOrder->id,
            'product_id' => $creative->id,
            'product_name_snapshot' => 'Desain Lama',
            'item_type_snapshot' => 'creative_service',
            'qty' => 3,
            'unit_price' => '25000.00',
            'unit_cost_snapshot' => '9000.00',
            'subtotal' => '75000.00',
        ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $firstOrder->id,
            'payment_method' => 'manual_transfer',
            'amount' => '30000.00',
            'status' => 'unpaid',
        ]);
        $this->assertDatabaseHas('payments', [
            'order_id' => $secondOrder->id,
            'payment_method' => 'manual_transfer',
            'amount' => '75000.00',
            'status' => 'unpaid',
        ]);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame(8, $physical->inventory->fresh()->current_stock);
        $this->assertDatabaseCount('stock_movements', 0);

        $response->assertRedirect(route('orders.index', ['group' => $orders[0]->order_group_code]))
            ->assertSessionHas('success');

        $this->get(route('orders.index', ['group' => $orders[0]->order_group_code]))
            ->assertOk()
            ->assertSee('Pesanan Saya')
            ->assertSee('Keluar')
            ->assertViewHas('orders', fn ($result) => $result->total() === 2);

        $this->post(route('logout'))
            ->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_checkout_revalidates_current_stock_and_business_approval(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [, $business] = $this->createBusiness('Toko Berubah');
        $product = $this->createProduct($business, 'Stok Berubah', 'physical', 10000, 5);
        $this->addCartItem($customer, $product, 4);

        $product->inventory()->update(['current_stock' => 2]);
        $this->actingAs($customer)
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), ['shipping_address' => 'Alamat Kirim'])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);

        $product->inventory()->update(['current_stock' => 5]);
        $product->update(['is_active' => false]);
        $this->post(route('checkout.store'), ['shipping_address' => 'Alamat Kirim'])
            ->assertSessionHasErrors('cart');

        $product->update(['is_active' => true]);
        $business->update(['verification_status' => 'pending']);
        $this->post(route('checkout.store'), ['shipping_address' => 'Alamat Kirim'])
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_customer_can_view_and_cancel_own_pending_order_but_cannot_access_another_customers_order(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);
        [, $business] = $this->createBusiness('Toko Rekening');
        $business->update([
            'bank_name' => 'Bank Nusantara',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'Pemilik Toko',
        ]);
        $service = $this->createProduct($business, 'Paket Konsultasi', 'creative_service', 50000);
        $this->addCartItem($customerB, $service, 1);
        $this->actingAs($customerB)->post(route('checkout.store'), []);
        $order = Order::query()->firstOrFail();

        $this->actingAs($customerA)
            ->get(route('orders.show', $order))
            ->assertForbidden();

        $this->actingAs($customerA)
            ->patch(route('orders.cancel', $order))
            ->assertForbidden();

        $this->actingAs($customerB)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Bank Nusantara')
            ->assertSee('1234567890')
            ->assertSee('Pemilik Toko')
            ->assertSee('Unggah bukti transfer')
            ->assertSee('Batalkan Pesanan');

        $this->patch(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'customer_id' => $customerB->id,
            'status' => 'cancelled',
        ]);

        $this->get(route('orders.show', $order))->assertDontSee('Batalkan Pesanan');
    }

    private function addCartItem(User $customer, Product $product, int $qty): void
    {
        $this->actingAs($customer)->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'qty' => $qty,
        ])->assertRedirect();
    }

    /**
     * @return array{0: User, 1: Business}
     */
    private function createBusiness(string $name, bool $creative = false): array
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
            'description' => 'Profil usaha untuk pengujian.',
            'address' => 'Jl. Merdeka No. 1',
            'district' => 'Coblong',
            'city' => 'Kota Bandung',
            'verification_status' => 'approved',
        ]);

        return [$owner, $business];
    }

    private function createProduct(
        Business $business,
        string $name,
        string $type,
        int $price,
        ?int $stock = null,
        int $costPrice = 5000
    ): Product {
        $product = Product::create([
            'business_id' => $business->id,
            'category_id' => $type === 'creative_service' ? $this->creativeCategory->id : $this->productCategory->id,
            'item_type' => $type,
            'name' => $name,
            'slug' => str($name)->slug().'-'.$business->id,
            'description' => 'Deskripsi '.$name,
            'price' => $price,
            'cost_price' => $costPrice,
            'unit' => $type === 'physical' ? 'pcs' : 'paket',
            'is_active' => true,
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
