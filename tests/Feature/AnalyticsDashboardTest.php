<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\FinancialTransaction;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Category $kuliner;

    private Category $fashion;

    private Category $pendingOnlyCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kuliner = $this->createCategory('Kuliner', 'kuliner');
        $this->fashion = $this->createCategory('Fashion', 'fashion');
        $this->pendingOnlyCategory = $this->createCategory('Kategori Pending', 'kategori-pending');
    }

    public function test_business_dashboard_shows_accurate_metrics_and_follow_up_data_for_its_business_only(): void
    {
        [$ownerA, $businessA] = $this->createBusiness('Toko A Analitik', $this->kuliner, 'Kota Bandung');
        [, $businessB] = $this->createBusiness('Toko B Analitik', $this->fashion, 'Kota Cimahi');
        $customer = User::factory()->create(['role' => 'customer']);
        $productA = $this->createProduct($businessA, 'Kopi A', $this->kuliner, 40000, 12000, 2, 5);
        $inactiveProduct = $this->createProduct($businessA, 'Produk Nonaktif', $this->kuliner, 10000, 3000, 5, 2, false);
        $productB = $this->createProduct($businessB, 'Produk B Rahasia', $this->fashion, 250000, 70000, 80, 5);

        $this->createTransaction($businessA, $ownerA, 'income', 120000, now()->toDateString());
        $this->createTransaction($businessA, $ownerA, 'expense', 20000, now()->toDateString());
        $this->createTransaction($businessA, $ownerA, 'capital', 5000, now()->toDateString());
        $this->createTransaction($businessB, $businessB->user, 'income', 900000, now()->toDateString());
        $this->createTransaction($businessB, $businessB->user, 'expense', 300000, now()->toDateString());

        $pendingProof = $this->createOrder($customer, $businessA, 'pending_payment', 11000, [[$productA, 1]]);
        Payment::create([
            'order_id' => $pendingProof->id,
            'payment_method' => 'manual_transfer',
            'amount' => 11000,
            'status' => 'proof_submitted',
        ]);
        foreach (['paid', 'processing', 'ready'] as $status) {
            $this->createOrder($customer, $businessA, $status, 20000, [[$productA, 1]]);
        }
        $completedA = $this->createOrder($customer, $businessA, 'completed', 120000, [[$productA, 3]]);
        $this->createOrder($customer, $businessB, 'completed', 900000, [[$productB, 30]]);

        $response = $this->actingAs($ownerA)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('metrics', function (array $metrics) use ($productA, $inactiveProduct, $completedA): bool {
                $bestSeller = $metrics['best_selling_items']->first();
                $trendToday = collect($metrics['sales_trend'])->firstWhere('date', now()->toDateString());

                return $metrics['monthly_income'] === 120000.0
                    && $metrics['total_income'] === 120000.0
                    && $metrics['total_expense'] === 20000.0
                    && $metrics['net_cash_flow'] === 105000.0
                    && $metrics['active_orders_count'] === 3
                    && $metrics['pending_verification_count'] === 1
                    && $metrics['completed_orders_count'] === 1
                    && $metrics['active_products_count'] === 1
                    && $metrics['low_stock_count'] === 1
                    && $metrics['recent_orders']->count() === 4
                    && (int) $bestSeller?->product_id === $productA->id
                    && (int) $bestSeller?->total_qty === 3
                    && $trendToday['completed_orders_count'] === 1
                    && $trendToday['revenue'] === 120000.0
                    && $metrics['low_stock_products']->contains('id', $productA->id)
                    && ! $metrics['low_stock_products']->contains('id', $inactiveProduct->id)
                    && $metrics['recent_orders']->contains('id', $completedA->id) === false;
            })
            ->assertSee('Dashboard Usaha')
            ->assertDontSee('Produk B Rahasia');
    }

    public function test_regional_dashboard_is_public_and_filters_only_approved_businesses(): void
    {
        [$approvedBandung, $bandungBusiness] = $this->createBusiness('UMKM Bandung', $this->kuliner, 'Kota Bandung');
        [, $cimahiBusiness] = $this->createBusiness('Studio Cimahi', $this->fashion, 'Kota Cimahi', true);
        [, $pendingBusiness] = $this->createBusiness(
            'Usaha Pending',
            $this->pendingOnlyCategory,
            'Kota Rahasia',
            false,
            'pending'
        );
        [, $rejectedBusiness] = $this->createBusiness(
            'Usaha Rejected',
            $this->pendingOnlyCategory,
            'Kota Rahasia Rejected',
            false,
            'rejected'
        );
        $customer = User::factory()->create(['role' => 'customer']);
        $bandungProduct = $this->createProduct($bandungBusiness, 'Item Bandung', $this->kuliner, 50000, 20000);
        $cimahiProduct = $this->createProduct($cimahiBusiness, 'Item Cimahi', $this->fashion, 70000, 30000);
        $this->createProduct($pendingBusiness, 'Item Pending Rahasia', $this->pendingOnlyCategory, 10000, 3000);
        $this->createProduct($rejectedBusiness, 'Item Rejected Rahasia', $this->pendingOnlyCategory, 15000, 5000);
        $walkIn = User::factory()->create(['role' => 'customer']);
        $this->createOrder($walkIn, $bandungBusiness, 'completed', 100000, [[$bandungProduct, 2]]);
        $this->createOrder($walkIn, $cimahiBusiness, 'completed', 210000, [[$cimahiProduct, 3]]);
        $this->createOrder($walkIn, $pendingBusiness, 'completed', 900000, []);
        $this->createOrder($walkIn, $rejectedBusiness, 'completed', 800000, []);

        $guestResponse = $this->get(route('marketplace.regional'));
        $guestResponse->assertOk()
            ->assertSee('Dashboard Regional')
            ->assertDontSee('Item Pending Rahasia')
            ->assertDontSee('Kota Rahasia');
        $guestResponse->assertViewHas('analytics', function (array $analytics): bool {
            return $analytics['verified_businesses_count'] === 2
                && $analytics['active_items_count'] === 2
                && $analytics['completed_transactions_count'] === 2
                && $analytics['regional_gmv'] === 310000.0
                && $analytics['cities']->contains('Kota Bandung')
                && $analytics['cities']->contains('Kota Cimahi')
                && ! $analytics['cities']->contains('Kota Rahasia')
                && ! $analytics['categories']->contains('slug', 'kategori-pending');
        });

        $this->actingAs($customer)
            ->get(route('marketplace.regional'))
            ->assertOk()
            ->assertSee('Kota Bandung');

        $this->get(route('marketplace.regional', [
            'city' => 'Kota Bandung',
            'category' => 'kuliner',
        ]))
            ->assertOk()
            ->assertViewHas('analytics', fn (array $analytics): bool => $analytics['verified_businesses_count'] === 1
                && $analytics['active_items_count'] === 1
                && $analytics['completed_transactions_count'] === 1
                && $analytics['regional_gmv'] === 100000.0
                && count($analytics['city_distribution']) === 1
                && $analytics['city_distribution'][0]['city'] === 'Kota Bandung'
                && count($analytics['category_distribution']) === 1
                && $analytics['category_distribution'][0]['category_slug'] === 'kuliner');
    }

    public function test_regional_filters_return_empty_metrics_for_unmatched_approved_scope(): void
    {
        [, $business] = $this->createBusiness('Usaha Bandung Saja', $this->kuliner, 'Kota Bandung');
        $this->createProduct($business, 'Produk Lokal', $this->kuliner, 10000, 4000);

        $this->get(route('marketplace.regional', [
            'city' => 'Kota Bandung',
            'category' => 'fashion',
        ]))
            ->assertOk()
            ->assertSee('Belum ada data wilayah')
            ->assertViewHas('analytics', fn (array $analytics): bool => $analytics['verified_businesses_count'] === 0
                && $analytics['active_items_count'] === 0
                && $analytics['completed_transactions_count'] === 0
                && $analytics['regional_gmv'] === 0.0);
    }

    private function createCategory(string $name, string $slug): Category
    {
        return Category::create([
            'name' => $name,
            'slug' => $slug,
            'type' => $slug === 'kategori-pending' ? 'creative' : 'product',
        ]);
    }

    /**
     * @return array{0: User, 1: Business}
     */
    private function createBusiness(
        string $name,
        Category $category,
        string $city,
        bool $creative = false,
        string $verificationStatus = 'approved'
    ): array {
        $owner = User::factory()->create([
            'role' => $creative ? 'creative_partner' : 'umkm_owner',
        ]);
        $business = Business::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'name' => $name,
            'slug' => str($name)->slug().'-'.$owner->id,
            'business_type' => $creative ? 'creative' : 'product',
            'description' => 'Profil usaha pengujian.',
            'address' => 'Jl. Merdeka No. 1',
            'district' => 'Coblong',
            'city' => $city,
            'verification_status' => $verificationStatus,
        ]);

        return [$owner, $business];
    }

    private function createProduct(
        Business $business,
        string $name,
        Category $category,
        int $price,
        int $cost,
        int $stock = 10,
        int $minimumStock = 2,
        bool $active = true
    ): Product {
        $product = Product::create([
            'business_id' => $business->id,
            'category_id' => $category->id,
            'item_type' => $business->business_type === 'creative' ? 'creative_service' : 'physical',
            'name' => $name,
            'slug' => str($name)->slug().'-'.$business->id,
            'description' => $name.' description.',
            'price' => $price,
            'cost_price' => $cost,
            'unit' => $business->business_type === 'creative' ? 'paket' : 'pcs',
            'is_active' => $active,
        ]);

        if ($product->item_type === 'physical') {
            Inventory::create([
                'product_id' => $product->id,
                'business_id' => $business->id,
                'current_stock' => $stock,
                'min_stock' => $minimumStock,
                'lead_time_days' => 3,
            ]);
        }

        return $product;
    }

    /**
     * @param  array<int, array{0: Product, 1: int}>  $items
     */
    private function createOrder(
        User $customer,
        Business $business,
        string $status,
        int $total,
        array $items
    ): Order {
        $order = Order::create([
            'order_group_code' => 'GRP-'.str()->upper(str()->random(6)),
            'order_number' => 'ORD-'.str()->upper(str()->random(6)),
            'business_id' => $business->id,
            'customer_id' => $customer->id,
            'source_channel' => 'marketplace',
            'total_amount' => $total,
            'status' => $status,
        ]);

        foreach ($items as [$product, $qty]) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_name_snapshot' => $product->name,
                'item_type_snapshot' => $product->item_type,
                'qty' => $qty,
                'unit_price' => $product->price,
                'unit_cost_snapshot' => $product->cost_price,
                'subtotal' => $product->price * $qty,
            ]);
        }

        return $order;
    }

    private function createTransaction(
        Business $business,
        User $actor,
        string $type,
        int $amount,
        string $date
    ): FinancialTransaction {
        return FinancialTransaction::create([
            'business_id' => $business->id,
            'type' => $type,
            'category' => ucfirst($type),
            'amount' => $amount,
            'transaction_date' => $date,
            'reference_type' => 'manual',
            'description' => ucfirst($type),
            'created_by' => $actor->id,
        ]);
    }
}
