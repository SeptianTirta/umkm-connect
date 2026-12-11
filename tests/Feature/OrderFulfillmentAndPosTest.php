<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderFulfillmentAndPosTest extends TestCase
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

    public function test_business_can_advance_fulfillment_status_one_step_at_a_time(): void
    {
        [$owner, $business] = $this->createBusiness('Toko Fulfillment');
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer, $business, 'paid');

        $this->actingAs($owner)
            ->get(route('dashboard.orders.index'))
            ->assertOk()
            ->assertSee('Marketplace')
            ->assertSee('Proses Pesanan');

        $this->actingAs($owner)
            ->patch(route('dashboard.orders.update-status', $order), ['status' => 'processing'])
            ->assertRedirect(route('dashboard.orders.show', $order));
        $this->assertSame('processing', $order->fresh()->status);

        $this->patch(route('dashboard.orders.update-status', $order), ['status' => 'ready'])
            ->assertRedirect(route('dashboard.orders.show', $order));
        $this->assertSame('ready', $order->fresh()->status);

        $this->patch(route('dashboard.orders.update-status', $order), ['status' => 'completed'])
            ->assertRedirect(route('dashboard.orders.show', $order));
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertDatabaseHas('financial_transactions', [
            'business_id' => $business->id,
            'type' => 'income',
            'category' => 'Penjualan Marketplace',
            'amount' => '10000.00',
            'reference_type' => 'order',
            'reference_id' => $order->id,
        ]);

        $this->get(route('dashboard.orders.show', $order))
            ->assertOk()
            ->assertSee('Kasir (POS)');
    }

    public function test_fulfillment_rejects_skipped_backward_and_pre_payment_transitions(): void
    {
        [$owner, $business] = $this->createBusiness('Toko Transisi');
        $customer = User::factory()->create(['role' => 'customer']);
        $pendingOrder = $this->createOrder($customer, $business, 'pending_payment');
        $paidOrder = $this->createOrder($customer, $business, 'paid');
        $readyOrder = $this->createOrder($customer, $business, 'ready');
        $completedOrder = $this->createOrder($customer, $business, 'completed');
        $cancelledOrder = $this->createOrder($customer, $business, 'cancelled');

        $this->actingAs($owner)
            ->from(route('dashboard.orders.show', $pendingOrder))
            ->patch(route('dashboard.orders.update-status', $pendingOrder), ['status' => 'completed'])
            ->assertRedirect(route('dashboard.orders.show', $pendingOrder))
            ->assertSessionHasErrors('status');

        $this->patch(route('dashboard.orders.update-status', $paidOrder), ['status' => 'ready'])
            ->assertSessionHasErrors('status');

        $this->patch(route('dashboard.orders.update-status', $readyOrder), ['status' => 'processing'])
            ->assertSessionHasErrors('status');

        $this->patch(route('dashboard.orders.update-status', $readyOrder), ['status' => 'paid'])
            ->assertSessionHasErrors('status');
        $this->patch(route('dashboard.orders.update-status', $completedOrder), ['status' => 'processing'])
            ->assertSessionHasErrors('status');
        $this->patch(route('dashboard.orders.update-status', $cancelledOrder), ['status' => 'processing'])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending_payment', $pendingOrder->fresh()->status);
        $this->assertSame('paid', $paidOrder->fresh()->status);
        $this->assertSame('ready', $readyOrder->fresh()->status);
        $this->assertSame('completed', $completedOrder->fresh()->status);
        $this->assertSame('cancelled', $cancelledOrder->fresh()->status);
    }

    public function test_pos_physical_sale_creates_completed_order_verified_payment_and_sale_out_movement(): void
    {
        [$owner, $business] = $this->createBusiness('Toko POS');
        $product = $this->createProduct($business, 'Kopi POS', 'physical', 17500, 8, 6500);

        $this->actingAs($owner)
            ->post(route('dashboard.pos.store'), [
                'payment_method' => 'cash',
                'customer_notes' => 'Pembelian langsung.',
                'items' => [
                    ['product_id' => $product->id, 'qty' => 3],
                ],
            ])
            ->assertRedirect(route('dashboard.orders.show', Order::query()->latest('id')->first()));

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame('pos', $order->source_channel);
        $this->assertSame('completed', $order->status);
        $this->assertSame($owner->id, $order->customer_id);
        $this->assertMatchesRegularExpression('/^POS-GRP-\d{8}-[A-Z0-9]{6}$/', $order->order_group_code);
        $this->assertMatchesRegularExpression('/^POS-\d{8}-[A-Z0-9]{6}$/', $order->order_number);
        $this->assertSame('52500.00', $order->total_amount);
        $this->assertSame('Pembelian langsung.', $order->customer_notes);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name_snapshot' => 'Kopi POS',
            'item_type_snapshot' => 'physical',
            'qty' => 3,
            'unit_price' => '17500.00',
            'unit_cost_snapshot' => '6500.00',
            'subtotal' => '52500.00',
        ]);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_method' => 'cash',
            'amount' => '52500.00',
            'status' => 'verified',
            'verified_by' => $owner->id,
        ]);
        $this->assertSame(5, $product->inventory->fresh()->current_stock);
        $this->assertDatabaseHas('stock_movements', [
            'business_id' => $business->id,
            'product_id' => $product->id,
            'type' => 'sale_out',
            'qty_change' => -3,
            'balance_after' => 5,
            'reference_type' => 'order',
            'reference_id' => $order->id,
            'created_by' => $owner->id,
        ]);
        $this->assertDatabaseHas('financial_transactions', [
            'business_id' => $business->id,
            'type' => 'income',
            'category' => 'Penjualan POS',
            'amount' => '52500.00',
            'reference_type' => 'order',
            'reference_id' => $order->id,
            'created_by' => $owner->id,
        ]);
    }

    public function test_pos_creative_sale_does_not_create_inventory_or_stock_movements_and_can_select_customer(): void
    {
        [$owner, $business] = $this->createBusiness('Studio POS', true);
        $customer = User::factory()->create(['role' => 'customer']);
        $service = $this->createProduct($business, 'Paket Branding', 'creative_service', 85000);

        $this->actingAs($owner)
            ->get(route('dashboard.pos.create'))
            ->assertOk()
            ->assertSee('Paket Branding')
            ->assertSee('Kasir (POS)');

        $this->post(route('dashboard.pos.store'), [
            'customer_id' => $customer->id,
            'payment_method' => 'qris',
            'items' => [
                ['product_id' => $service->id, 'qty' => 2],
            ],
        ])->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame($customer->id, $order->customer_id);
        $this->assertSame('completed', $order->status);
        $this->assertSame('pos', $order->source_channel);
        $this->assertSame('170000.00', $order->total_amount);
        $this->assertSame('qris', $order->payment()->firstOrFail()->payment_method);
        $this->assertSame('verified', $order->payment->status);
        $this->assertDatabaseMissing('inventories', ['product_id' => $service->id]);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseHas('financial_transactions', [
            'business_id' => $business->id,
            'type' => 'income',
            'category' => 'Penjualan POS',
            'amount' => '170000.00',
            'reference_type' => 'order',
            'reference_id' => $order->id,
        ]);
    }

    public function test_pos_rejects_insufficient_stock_inactive_and_foreign_products_atomically(): void
    {
        [$owner, $business] = $this->createBusiness('Toko Stok POS');
        [, $otherBusiness] = $this->createBusiness('Toko Lain');
        $product = $this->createProduct($business, 'Stok Terbatas', 'physical', 10000, 2);
        $availableProduct = $this->createProduct($business, 'Stok Cukup', 'physical', 12000, 4);
        $foreignProduct = $this->createProduct($otherBusiness, 'Milik Toko Lain', 'physical', 15000, 5);

        $this->actingAs($owner)
            ->from(route('dashboard.pos.create'))
            ->post(route('dashboard.pos.store'), [
                'payment_method' => 'cash',
                'items' => [
                    ['product_id' => $availableProduct->id, 'qty' => 1],
                    ['product_id' => $product->id, 'qty' => 3],
                ],
            ])
            ->assertRedirect(route('dashboard.pos.create'))
            ->assertSessionHasErrors('qty');

        $this->post(route('dashboard.pos.store'), [
            'payment_method' => 'cash',
            'items' => [['product_id' => $foreignProduct->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items.0.product_id');

        $product->update(['is_active' => false]);
        $this->post(route('dashboard.pos.store'), [
            'payment_method' => 'cash',
            'items' => [['product_id' => $product->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items.0.product_id');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(2, $product->inventory->fresh()->current_stock);
        $this->assertSame(4, $availableProduct->inventory->fresh()->current_stock);
    }

    public function test_business_cannot_view_or_advance_another_business_order(): void
    {
        [$ownerA, $businessA] = $this->createBusiness('Usaha A');
        [$ownerB] = $this->createBusiness('Usaha B');
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer, $businessA, 'paid');

        $this->actingAs($ownerB)
            ->get(route('dashboard.orders.show', $order))
            ->assertForbidden();

        $this->patch(route('dashboard.orders.update-status', $order), ['status' => 'processing'])
            ->assertForbidden();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNotSame($ownerA->id, $ownerB->id);
    }

    private function createOrder(User $customer, Business $business, string $status): Order
    {
        $order = Order::create([
            'order_group_code' => 'GRP-'.now()->format('Ymd').'-'.str()->upper(str()->random(6)),
            'order_number' => 'ORD-'.now()->format('Ymd').'-'.str()->upper(str()->random(6)),
            'business_id' => $business->id,
            'customer_id' => $customer->id,
            'source_channel' => 'marketplace',
            'total_amount' => 10000,
            'status' => $status,
            'shipping_address' => 'Alamat konsumen',
        ]);

        if ($status === 'paid') {
            Payment::create([
                'order_id' => $order->id,
                'payment_method' => 'manual_transfer',
                'amount' => $order->total_amount,
                'status' => 'verified',
                'verified_by' => $business->user_id,
                'verified_at' => now(),
            ]);
        }

        return $order;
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
            'description' => 'Profil usaha pengujian.',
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
