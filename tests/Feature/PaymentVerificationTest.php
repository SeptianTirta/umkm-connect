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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    private Category $productCategory;

    private Category $creativeCategory;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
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

    public function test_customer_uploads_payment_proof_and_payment_becomes_submitted(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [, $business] = $this->createBusiness('Toko Pembayaran');
        $product = $this->createProduct($business, 'Kopi', 'physical', 20000, 5);
        $order = $this->createOrder($customer, $business, [[$product, 'physical', 2]]);

        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), [
                'proof_image' => UploadedFile::fake()->image('transfer.jpg'),
            ])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $payment = $order->payment()->firstOrFail();
        $this->assertSame('proof_submitted', $payment->status);
        $this->assertStringStartsWith('payments/proofs/', $payment->proof_image_path);
        Storage::disk('public')->assertExists($payment->proof_image_path);
        $this->assertSame(5, $product->inventory->fresh()->current_stock);
        $this->assertDatabaseCount('stock_movements', 0);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Bukti transfer Anda sedang menunggu verifikasi toko.');
    }

    public function test_rejected_proof_can_be_replaced_without_changing_stock(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [$owner, $business] = $this->createBusiness('Toko Bukti');
        $product = $this->createProduct($business, 'Teh', 'physical', 10000, 9);
        $order = $this->createOrder($customer, $business, [[$product, 'physical', 3]]);

        $this->actingAs($customer)->post(route('orders.payment.store', $order), [
            'proof_image' => UploadedFile::fake()->image('old-proof.png'),
        ])->assertRedirect();
        $oldPath = $order->payment()->firstOrFail()->proof_image_path;

        $this->actingAs($owner)->patch(route('dashboard.orders.verify-payment', $order), [
            'decision' => 'rejected',
            'rejection_reason' => 'Nominal transfer tidak sesuai.',
        ])->assertRedirect(route('dashboard.orders.show', $order));

        $this->assertSame('pending_payment', $order->fresh()->status);
        $this->assertSame(9, $product->inventory->fresh()->current_stock);
        $this->assertDatabaseCount('stock_movements', 0);
        Storage::disk('public')->assertExists($oldPath);

        $this->actingAs($customer)->post(route('orders.payment.store', $order), [
            'proof_image' => UploadedFile::fake()->image('new-proof.webp'),
        ])->assertRedirect();

        $payment = $order->payment()->firstOrFail();
        $this->assertSame('proof_submitted', $payment->status);
        $this->assertNull($payment->rejection_reason);
        $this->assertNotSame($oldPath, $payment->proof_image_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($payment->proof_image_path);
    }

    public function test_verified_payment_deducts_physical_stock_but_not_creative_services(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [$owner, $business] = $this->createBusiness('Toko Campuran');
        $physical = $this->createProduct($business, 'Keripik', 'physical', 12000, 10);
        $creative = $this->createProduct($business, 'Paket Desain', 'creative_service', 50000);
        $order = $this->createOrder($customer, $business, [
            [$physical, 'physical', 4],
            [$creative, 'creative_service', 2],
        ]);
        $this->submitProof($customer, $order);

        $this->actingAs($owner)->patch(route('dashboard.orders.verify-payment', $order), [
            'decision' => 'verified',
        ])->assertRedirect(route('dashboard.orders.show', $order));

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('verified', $order->payment()->firstOrFail()->status);
        $this->assertSame($owner->id, $order->payment->verified_by);
        $this->assertSame(6, $physical->inventory->fresh()->current_stock);
        $this->assertDatabaseHas('stock_movements', [
            'business_id' => $business->id,
            'product_id' => $physical->id,
            'type' => 'sale_out',
            'qty_change' => -4,
            'balance_after' => 6,
            'reference_type' => 'order',
            'reference_id' => $order->id,
            'created_by' => $owner->id,
        ]);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseMissing('stock_movements', [
            'product_id' => $creative->id,
            'type' => 'sale_out',
        ]);
    }

    public function test_insufficient_stock_rolls_back_payment_order_and_movements(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [$owner, $business] = $this->createBusiness('Toko Stok');
        $product = $this->createProduct($business, 'Sambal', 'physical', 15000, 5);
        $order = $this->createOrder($customer, $business, [[$product, 'physical', 4]]);
        $this->submitProof($customer, $order);
        $product->inventory()->update(['current_stock' => 2]);

        $this->actingAs($owner)
            ->from(route('dashboard.orders.show', $order))
            ->patch(route('dashboard.orders.verify-payment', $order), ['decision' => 'verified'])
            ->assertRedirect(route('dashboard.orders.show', $order))
            ->assertSessionHasErrors('qty');

        $this->assertSame('pending_payment', $order->fresh()->status);
        $this->assertSame('proof_submitted', $order->payment()->firstOrFail()->status);
        $this->assertSame(2, $product->inventory->fresh()->current_stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_customer_and_business_cannot_access_another_tenant_payment_flow(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        [$ownerA, $businessA] = $this->createBusiness('Toko A');
        [$ownerB, $businessB] = $this->createBusiness('Toko B');
        $product = $this->createProduct($businessA, 'Barang A', 'physical', 10000, 3);
        $order = $this->createOrder($customer, $businessA, [[$product, 'physical', 1]]);

        $this->actingAs($otherCustomer)
            ->post(route('orders.payment.store', $order), [
                'proof_image' => UploadedFile::fake()->image('intruder.jpg'),
            ])
            ->assertForbidden();

        $this->actingAs($ownerB)->get(route('dashboard.orders.show', $order))->assertForbidden();
        $this->actingAs($ownerB)->patch(route('dashboard.orders.verify-payment', $order), [
            'decision' => 'verified',
        ])->assertForbidden();

        $this->assertSame('unpaid', $order->payment()->firstOrFail()->status);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertNotSame($businessA->id, $businessB->id);
        $this->assertNotSame($ownerA->id, $ownerB->id);
    }

    public function test_rejection_requires_a_reason_and_upload_requires_an_image(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [$owner, $business] = $this->createBusiness('Toko Validasi');
        $product = $this->createProduct($business, 'Barang', 'physical', 10000, 5);
        $order = $this->createOrder($customer, $business, [[$product, 'physical', 1]]);

        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), [])
            ->assertSessionHasErrors('proof_image');

        $this->submitProof($customer, $order);
        $this->actingAs($owner)
            ->from(route('dashboard.orders.show', $order))
            ->patch(route('dashboard.orders.verify-payment', $order), [
                'decision' => 'rejected',
                'rejection_reason' => '   ',
            ])
            ->assertRedirect(route('dashboard.orders.show', $order))
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame('proof_submitted', $order->payment()->firstOrFail()->status);
    }

    private function submitProof(User $customer, Order $order): void
    {
        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), [
                'proof_image' => UploadedFile::fake()->image('transfer.jpg'),
            ])
            ->assertRedirect();
    }

    /**
     * @param  array<int, array{0: Product, 1: string, 2: int}>  $items
     */
    private function createOrder(User $customer, Business $business, array $items): Order
    {
        $total = collect($items)->sum(fn (array $item) => (float) $item[0]->price * $item[2]);
        $order = Order::create([
            'order_group_code' => 'GRP-'.now()->format('Ymd').'-'.str()->upper(str()->random(6)),
            'order_number' => 'ORD-'.now()->format('Ymd').'-'.str()->upper(str()->random(6)),
            'business_id' => $business->id,
            'customer_id' => $customer->id,
            'source_channel' => 'marketplace',
            'total_amount' => $total,
            'status' => 'pending_payment',
            'shipping_address' => 'Alamat pengiriman',
        ]);

        foreach ($items as [$product, $itemType, $qty]) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_name_snapshot' => $product->name,
                'item_type_snapshot' => $itemType,
                'qty' => $qty,
                'unit_price' => $product->price,
                'unit_cost_snapshot' => $product->cost_price,
                'subtotal' => $product->price * $qty,
            ]);
        }

        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'manual_transfer',
            'amount' => $total,
            'status' => 'unpaid',
        ]);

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
        ?int $stock = null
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
