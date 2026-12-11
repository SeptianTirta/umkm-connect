<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\FinancialTransaction;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Inventory\PurchaseOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchasingManagementTest extends TestCase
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

    public function test_supplier_can_be_created_updated_and_deleted_when_unreferenced(): void
    {
        [$owner, $business] = $this->createBusiness('umkm_owner', $this->productCategory, 'product');

        $this->actingAs($owner)
            ->get(route('dashboard.suppliers.index'))
            ->assertOk()
            ->assertSee('Tambah Pemasok');

        $this->actingAs($owner)
            ->post(route('dashboard.suppliers.store'), [
                'name' => 'CV Bahan Pangan',
                'contact_person' => 'Siti',
                'phone' => '08123456789',
                'address' => 'Pasar Induk Bandung',
            ])
            ->assertRedirect(route('dashboard.suppliers.index'))
            ->assertSessionHas('success');

        $supplier = Supplier::query()->where('business_id', $business->id)->firstOrFail();
        $this->assertSame('CV Bahan Pangan', $supplier->name);

        $this->actingAs($owner)
            ->get(route('dashboard.suppliers.edit', $supplier))
            ->assertOk()
            ->assertSee('Siti');

        $this->actingAs($owner)
            ->put(route('dashboard.suppliers.update', $supplier), [
                'name' => 'CV Pangan Sejahtera',
                'contact_person' => 'Budi',
                'phone' => '0811111111',
                'address' => 'Jl. Pasar Baru',
            ])
            ->assertRedirect(route('dashboard.suppliers.index'))
            ->assertSessionHas('success');

        $this->assertSame('CV Pangan Sejahtera', $supplier->fresh()->name);

        $this->actingAs($owner)
            ->delete(route('dashboard.suppliers.destroy', $supplier))
            ->assertRedirect(route('dashboard.suppliers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
    }

    public function test_purchase_order_is_created_as_draft_with_calculated_line_totals(): void
    {
        [$owner, $business] = $this->createBusiness('umkm_owner', $this->productCategory, 'product');
        $supplier = Supplier::create([
            'business_id' => $business->id,
            'name' => 'Pemasok Bahan',
        ]);
        $productA = $this->createPhysicalProduct($business, $this->productCategory, 'Beras Lokal', 4, 6000);
        $productB = $this->createPhysicalProduct($business, $this->productCategory, 'Minyak Goreng', 2, 10000);

        $this->actingAs($owner)
            ->get(route('dashboard.purchase-orders.create'))
            ->assertOk()
            ->assertSee('Tambah Baris Item')
            ->assertSee('Estimasi Total');

        $this->actingAs($owner)
            ->post(route('dashboard.purchase-orders.store'), [
                'supplier_id' => $supplier->id,
                'notes' => 'Pembelian bahan mingguan',
                'items' => [
                    ['product_id' => $productA->id, 'qty' => 3, 'unit_cost' => 6500],
                    ['product_id' => $productB->id, 'qty' => 2, 'unit_cost' => 11000],
                ],
            ])
            ->assertRedirect();

        $purchaseOrder = PurchaseOrder::query()
            ->where('business_id', $business->id)
            ->firstOrFail();

        $this->assertSame('draft', $purchaseOrder->status);
        $this->assertSame(41500.0, (float) $purchaseOrder->total_amount);
        $this->assertMatchesRegularExpression('/^PO-\d{8}-[A-Z0-9]{4}$/', $purchaseOrder->po_number);
        $this->assertSame(2, $purchaseOrder->items()->count());
        $this->assertDatabaseHas('purchase_items', [
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $productA->id,
            'qty' => 3,
            'unit_cost' => 6500,
            'subtotal' => 19500,
        ]);
        $this->assertSame(4, $productA->inventory()->firstOrFail()->current_stock);
        $this->assertSame(2, $productB->inventory()->firstOrFail()->current_stock);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('financial_transactions', 0);
    }

    public function test_receiving_purchase_order_updates_inventory_cost_movements_and_expense(): void
    {
        [$owner, $business] = $this->createBusiness('umkm_owner', $this->productCategory, 'product');
        $supplier = Supplier::create([
            'business_id' => $business->id,
            'name' => 'Pemasok Utama',
        ]);
        $product = $this->createPhysicalProduct($business, $this->productCategory, 'Kopi Bubuk', 5, 8000);
        $purchaseOrder = $this->createPurchaseOrder($business, $owner, $supplier, [
            ['product_id' => $product->id, 'qty' => 4, 'unit_cost' => 9000],
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard.purchase-orders.show', $purchaseOrder))
            ->assertOk()
            ->assertSee($purchaseOrder->po_number)
            ->assertSee('Terima Barang')
            ->assertSee('Batalkan PO');

        $this->actingAs($owner)
            ->patch(route('dashboard.purchase-orders.receive', $purchaseOrder))
            ->assertRedirect(route('dashboard.purchase-orders.show', $purchaseOrder))
            ->assertSessionHas('success');

        $purchaseOrder->refresh();
        $this->assertSame('received', $purchaseOrder->status);
        $this->assertNotNull($purchaseOrder->received_at);
        $this->assertSame(9, $product->inventory()->firstOrFail()->current_stock);
        $this->assertSame('9000.00', $product->fresh()->cost_price);
        $this->assertDatabaseHas('stock_movements', [
            'business_id' => $business->id,
            'product_id' => $product->id,
            'type' => 'purchase_in',
            'qty_change' => 4,
            'balance_after' => 9,
            'reference_type' => 'purchase_order',
            'reference_id' => $purchaseOrder->id,
            'notes' => "Penerimaan PO {$purchaseOrder->po_number}",
            'created_by' => $owner->id,
        ]);
        $this->assertDatabaseHas('financial_transactions', [
            'business_id' => $business->id,
            'type' => 'expense',
            'category' => 'Pembelian Stok',
            'amount' => 36000,
            'reference_type' => 'purchase_order',
            'reference_id' => $purchaseOrder->id,
            'description' => "Pembelian stok via {$purchaseOrder->po_number}",
            'created_by' => $owner->id,
        ]);
        $this->assertSame(1, FinancialTransaction::query()->where('business_id', $business->id)->count());
    }

    public function test_received_purchase_order_cannot_be_received_or_cancelled_again(): void
    {
        [$owner, $business] = $this->createBusiness('umkm_owner', $this->productCategory, 'product');
        $product = $this->createPhysicalProduct($business, $this->productCategory, 'Gula Aren', 1, 2000);
        $purchaseOrder = $this->createPurchaseOrder($business, $owner, null, [
            ['product_id' => $product->id, 'qty' => 2, 'unit_cost' => 2500],
        ]);

        $this->actingAs($owner)
            ->patch(route('dashboard.purchase-orders.receive', $purchaseOrder))
            ->assertRedirect(route('dashboard.purchase-orders.show', $purchaseOrder));

        $this->actingAs($owner)
            ->from(route('dashboard.purchase-orders.show', $purchaseOrder))
            ->patch(route('dashboard.purchase-orders.receive', $purchaseOrder))
            ->assertRedirect(route('dashboard.purchase-orders.show', $purchaseOrder))
            ->assertSessionHasErrors('purchase_order');

        $this->actingAs($owner)
            ->from(route('dashboard.purchase-orders.show', $purchaseOrder))
            ->patch(route('dashboard.purchase-orders.cancel', $purchaseOrder))
            ->assertRedirect(route('dashboard.purchase-orders.show', $purchaseOrder))
            ->assertSessionHasErrors('purchase_order');

        $this->assertSame(3, $product->inventory()->firstOrFail()->current_stock);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseCount('financial_transactions', 1);
    }

    public function test_draft_purchase_order_can_be_cancelled_but_cannot_be_received_afterward(): void
    {
        [$owner, $business] = $this->createBusiness('umkm_owner', $this->productCategory, 'product');
        $product = $this->createPhysicalProduct($business, $this->productCategory, 'Tepung Terigu', 6, 7000);
        $purchaseOrder = $this->createPurchaseOrder($business, $owner, null, [
            ['product_id' => $product->id, 'qty' => 3, 'unit_cost' => 7500],
        ]);

        $this->actingAs($owner)
            ->patch(route('dashboard.purchase-orders.cancel', $purchaseOrder))
            ->assertRedirect(route('dashboard.purchase-orders.show', $purchaseOrder))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $purchaseOrder->fresh()->status);

        $this->actingAs($owner)
            ->from(route('dashboard.purchase-orders.show', $purchaseOrder))
            ->patch(route('dashboard.purchase-orders.receive', $purchaseOrder))
            ->assertRedirect(route('dashboard.purchase-orders.show', $purchaseOrder))
            ->assertSessionHasErrors('purchase_order');

        $this->assertSame(6, $product->inventory()->firstOrFail()->current_stock);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('financial_transactions', 0);
    }

    public function test_supplier_with_purchase_order_cannot_be_deleted(): void
    {
        [$owner, $business] = $this->createBusiness('umkm_owner', $this->productCategory, 'product');
        $supplier = Supplier::create([
            'business_id' => $business->id,
            'name' => 'Pemasok Terikat',
        ]);
        $product = $this->createPhysicalProduct($business, $this->productCategory, 'Kacang Tanah', 1, 5000);
        $this->createPurchaseOrder($business, $owner, $supplier, [
            ['product_id' => $product->id, 'qty' => 1, 'unit_cost' => 5000],
        ]);

        $this->actingAs($owner)
            ->from(route('dashboard.suppliers.index'))
            ->delete(route('dashboard.suppliers.destroy', $supplier))
            ->assertRedirect(route('dashboard.suppliers.index'))
            ->assertSessionHasErrors('supplier');

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
    }

    public function test_purchase_order_service_rejects_foreign_or_creative_products(): void
    {
        [$ownerA, $businessA] = $this->createBusiness('umkm_owner', $this->productCategory, 'product', 'Toko A');
        [$ownerB, $businessB] = $this->createBusiness('umkm_owner', $this->productCategory, 'product', 'Toko B');
        $supplierB = Supplier::create([
            'business_id' => $businessB->id,
            'name' => 'Pemasok Toko B',
        ]);
        $productA = $this->createPhysicalProduct($businessA, $this->productCategory, 'Produk Toko A', 1, 1000);
        $productB = $this->createPhysicalProduct($businessB, $this->productCategory, 'Produk Toko B', 2, 1000);

        $this->actingAs($ownerA)
            ->from(route('dashboard.purchase-orders.create'))
            ->post(route('dashboard.purchase-orders.store'), [
                'items' => [
                    ['product_id' => $productB->id, 'qty' => 1, 'unit_cost' => 1000],
                ],
            ])
            ->assertRedirect(route('dashboard.purchase-orders.create'))
            ->assertSessionHasErrors('items.0.product_id');

        $this->actingAs($ownerA)
            ->from(route('dashboard.purchase-orders.create'))
            ->post(route('dashboard.purchase-orders.store'), [
                'supplier_id' => $supplierB->id,
                'items' => [
                    ['product_id' => $productA->id, 'qty' => 1, 'unit_cost' => 1000],
                ],
            ])
            ->assertRedirect(route('dashboard.purchase-orders.create'))
            ->assertSessionHasErrors('supplier_id');

        [$partner, $creativeBusiness] = $this->createBusiness(
            'creative_partner',
            $this->creativeCategory,
            'creative',
            'Studio Kreatif'
        );
        $creativeService = Product::create([
            'business_id' => $creativeBusiness->id,
            'category_id' => $this->creativeCategory->id,
            'item_type' => 'creative_service',
            'name' => 'Jasa Desain',
            'slug' => 'jasa-desain',
            'price' => 100000,
            'cost_price' => 0,
            'unit' => 'paket',
            'is_active' => true,
        ]);

        $this->actingAs($partner)
            ->from(route('dashboard.purchase-orders.create'))
            ->post(route('dashboard.purchase-orders.store'), [
                'items' => [
                    ['product_id' => $creativeService->id, 'qty' => 1, 'unit_cost' => 1000],
                ],
            ])
            ->assertRedirect(route('dashboard.purchase-orders.create'))
            ->assertSessionHasErrors('items.0.product_id');

        try {
            app(PurchaseOrderService::class)->createPurchaseOrder(
                $ownerA->currentBusiness(),
                $ownerA,
                [
                    'items' => [
                        ['product_id' => $productB->id, 'qty' => 1, 'unit_cost' => 1000],
                    ],
                ]
            );
            $this->fail('The PO service must reject products owned by another business.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.product_id', $exception->errors());
        }

        try {
            app(PurchaseOrderService::class)->createPurchaseOrder(
                $businessA,
                $ownerA,
                [
                    'supplier_id' => $supplierB->id,
                    'items' => [
                        ['product_id' => $productA->id, 'qty' => 1, 'unit_cost' => 1000],
                    ],
                ]
            );
            $this->fail('The PO service must reject suppliers owned by another business.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('supplier_id', $exception->errors());
        }

        try {
            app(PurchaseOrderService::class)->createPurchaseOrder(
                $creativeBusiness,
                $partner,
                [
                    'items' => [
                        ['product_id' => $creativeService->id, 'qty' => 1, 'unit_cost' => 1000],
                    ],
                ]
            );
            $this->fail('The PO service must reject creative services.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.product_id', $exception->errors());
        }

        $this->assertDatabaseCount('purchase_orders', 0);
    }

    public function test_supplier_and_purchase_order_routes_are_isolated_between_businesses(): void
    {
        [$ownerA] = $this->createBusiness('umkm_owner', $this->productCategory, 'product', 'Toko A');
        [$ownerB, $businessB] = $this->createBusiness('umkm_owner', $this->productCategory, 'product', 'Toko B');
        $supplierB = Supplier::create([
            'business_id' => $businessB->id,
            'name' => 'Pemasok Toko B',
        ]);
        $productB = $this->createPhysicalProduct($businessB, $this->productCategory, 'Produk Toko B', 3, 1000);
        $purchaseOrderB = $this->createPurchaseOrder($businessB, $ownerB, $supplierB, [
            ['product_id' => $productB->id, 'qty' => 2, 'unit_cost' => 1000],
        ]);

        $this->actingAs($ownerA)
            ->get(route('dashboard.suppliers.edit', $supplierB))
            ->assertForbidden();
        $this->actingAs($ownerA)
            ->put(route('dashboard.suppliers.update', $supplierB), [
                'name' => 'Perubahan Terlarang',
            ])
            ->assertForbidden();
        $this->actingAs($ownerA)
            ->delete(route('dashboard.suppliers.destroy', $supplierB))
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->get(route('dashboard.purchase-orders.show', $purchaseOrderB))
            ->assertForbidden();
        $this->actingAs($ownerA)
            ->patch(route('dashboard.purchase-orders.receive', $purchaseOrderB))
            ->assertForbidden();
        $this->actingAs($ownerA)
            ->patch(route('dashboard.purchase-orders.cancel', $purchaseOrderB))
            ->assertForbidden();

        $this->assertSame('draft', $purchaseOrderB->fresh()->status);
        $this->assertSame('Pemasok Toko B', $supplierB->fresh()->name);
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

    private function createPhysicalProduct(
        Business $business,
        Category $category,
        string $name,
        int $currentStock,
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
            'min_stock' => 2,
            'lead_time_days' => 3,
        ]);

        return $product;
    }

    /**
     * @param  list<array{product_id: int, qty: int, unit_cost: int}>  $items
     */
    private function createPurchaseOrder(
        Business $business,
        User $actor,
        ?Supplier $supplier,
        array $items
    ): PurchaseOrder {
        return app(PurchaseOrderService::class)->createPurchaseOrder($business, $actor, [
            'supplier_id' => $supplier?->id,
            'notes' => null,
            'items' => $items,
        ]);
    }
}
