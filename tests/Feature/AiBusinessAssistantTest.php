<?php

namespace Tests\Feature;

use App\Models\AiRecommendation;
use App\Models\Business;
use App\Models\Category;
use App\Models\FinancialTransaction;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\AI\BusinessAssistantService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AiBusinessAssistantTest extends TestCase
{
    use RefreshDatabase;

    public function test_analysis_generates_all_recommendation_types_and_refreshes_idempotently(): void
    {
        [$owner, $business, $productCategory] = $this->createBusiness('Pemilik AI', 'Usaha AI', 'product');
        [, $creativeBusiness, $creativeCategory] = $this->createBusiness('Mitra AI', 'Studio Mitra AI', 'creative');
        $product = $this->createProduct($business, $productCategory, 'Produk margin tipis', 100000, 95000, 1, 5, 5);
        $this->createProduct($creativeBusiness, $creativeCategory, 'Jasa foto aktif', 300000, 100000, null);
        $customer = User::factory()->create(['role' => 'customer']);
        $completedOrder = $this->createCompletedOrder($business, $customer, $product, 1, 100000, 9);
        StockMovement::create([
            'business_id' => $business->id,
            'product_id' => $product->id,
            'type' => 'sale_out',
            'qty_change' => -1,
            'balance_after' => 1,
            'reference_type' => 'order',
            'reference_id' => $completedOrder->id,
            'created_by' => $owner->id,
            'created_at' => now()->subDays(5),
        ]);

        $service = app(BusinessAssistantService::class);
        $generated = $service->generateForBusiness($business);
        $types = $generated->pluck('recommendation_type')->unique()->all();

        $this->assertEqualsCanonicalizing(
            ['restock', 'pricing_alert', 'promotion_creative', 'sales_forecast'],
            $types
        );
        $this->assertSame($business->id, $generated->first()->business_id);

        $restock = $generated->firstWhere('recommendation_type', 'restock');
        $this->assertSame(1, $restock->metrics_json['current_stock']);
        $this->assertSame(5, $restock->metrics_json['min_stock']);
        $this->assertSame(5, $restock->metrics_json['lead_time_days']);
        $this->assertGreaterThan(0, $restock->metrics_json['recommended_order_qty']);

        $pricing = $generated->firstWhere('recommendation_type', 'pricing_alert');
        $this->assertEquals(100000.0, $pricing->metrics_json['price']);
        $this->assertEquals(95000.0, $pricing->metrics_json['cost_price']);
        $this->assertEquals(5.0, $pricing->metrics_json['margin_percent']);

        $promotion = $generated->firstWhere('recommendation_type', 'promotion_creative');
        $this->assertSame(1, $promotion->metrics_json['units_sold_30_days']);
        $this->assertContains('Studio Mitra AI', $promotion->metrics_json['verified_creative_partners']);

        $forecast = $generated->firstWhere('recommendation_type', 'sales_forecast');
        $this->assertEquals(100000.0, $forecast->metrics_json['historical_revenue']);
        $this->assertSame(1, $forecast->metrics_json['completed_orders']);

        $initialActiveCount = AiRecommendation::query()
            ->where('business_id', $business->id)
            ->where('is_dismissed', false)
            ->count();
        $dismissedId = $promotion->id;
        $service->dismiss($promotion);
        $service->generateForBusiness($business);

        $this->assertDatabaseHas('ai_recommendations', [
            'id' => $dismissedId,
            'business_id' => $business->id,
            'is_dismissed' => true,
        ]);
        $this->assertSame(
            $initialActiveCount,
            AiRecommendation::query()
                ->where('business_id', $business->id)
                ->where('is_dismissed', false)
                ->count()
        );
        $this->assertSame(
            $initialActiveCount + 1,
            AiRecommendation::query()->where('business_id', $business->id)->count()
        );

        Inventory::query()
            ->where('business_id', $business->id)
            ->where('product_id', $product->id)
            ->update(['current_stock' => 0]);
        $refreshed = $service->generateForBusiness($business);
        $refreshedRestock = $refreshed->firstWhere('recommendation_type', 'restock');

        $this->assertSame(0, $refreshedRestock->metrics_json['current_stock']);
        $this->assertDatabaseHas('ai_recommendations', [
            'id' => $dismissedId,
            'is_dismissed' => true,
        ]);
    }

    public function test_assistant_lists_filtered_tenant_recommendations_and_blocks_cross_business_dismissal(): void
    {
        [$ownerA, $businessA] = $this->createBusiness('Pemilik A', 'Usaha A', 'product');
        [, $businessB] = $this->createBusiness('Pemilik B', 'Usaha B', 'product');
        $recommendationA = $this->createRecommendation($businessA, 'pricing_alert', 'Harga Usaha A');
        $secondRecommendationA = $this->createRecommendation($businessA, 'restock', 'Stok Usaha A');
        $recommendationB = $this->createRecommendation($businessB, 'sales_forecast', 'Rahasia Usaha B');

        $this->actingAs($ownerA)
            ->get(route('dashboard.ai.index', ['type' => 'pricing_alert']))
            ->assertOk()
            ->assertSee('Harga Usaha A')
            ->assertDontSee('Stok Usaha A')
            ->assertDontSee('Rahasia Usaha B');

        $this->actingAs($ownerA)
            ->patch(route('dashboard.ai.dismiss', $recommendationB))
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->patch(route('dashboard.ai.dismiss', $recommendationA))
            ->assertRedirect(route('dashboard.ai.index'));

        $this->assertDatabaseHas('ai_recommendations', [
            'id' => $recommendationA->id,
            'is_dismissed' => true,
        ]);
        $this->assertDatabaseHas('ai_recommendations', [
            'id' => $secondRecommendationA->id,
            'is_dismissed' => false,
        ]);
        $this->assertDatabaseHas('ai_recommendations', [
            'id' => $recommendationB->id,
            'is_dismissed' => false,
        ]);
    }

    public function test_business_analysis_never_uses_another_business_sales_or_products(): void
    {
        [$ownerA, $businessA, $categoryA] = $this->createBusiness('Pemilik A', 'Usaha A', 'product');
        [, $businessB, $categoryB] = $this->createBusiness('Pemilik B', 'Usaha B', 'product');
        $productA = $this->createProduct($businessA, $categoryA, 'Produk A', 10000, 5000, 20, 2, 3);
        $productB = $this->createProduct($businessB, $categoryB, 'Produk Rahasia B', 500000, 100000, 20, 2, 3);
        $customer = User::factory()->create(['role' => 'customer']);
        $this->createCompletedOrder($businessA, $customer, $productA, 1, 12500, 10);
        $this->createCompletedOrder($businessB, $customer, $productB, 50, 25000000, 10);

        $recommendations = app(BusinessAssistantService::class)->generateForBusiness($businessA);
        $forecast = $recommendations->firstWhere('recommendation_type', 'sales_forecast');

        $this->assertEquals(12500.0, $forecast->metrics_json['historical_revenue']);
        $this->assertSame($businessA->id, $forecast->business_id);
        $this->assertSame(
            [$businessA->id],
            AiRecommendation::query()->distinct()->pluck('business_id')->all()
        );
        $this->assertFalse(
            $recommendations->contains(fn (AiRecommendation $recommendation): bool => $recommendation->product_id === $productB->id)
        );
    }

    public function test_demo_data_seeder_is_manual_idempotent_and_creates_demo_accounts(): void
    {
        Artisan::call('db:seed', [
            '--class' => \Database\Seeders\DemoDataSeeder::class,
            '--force' => true,
        ]);
        $initialBusinessCount = Business::query()->count();
        $initialOrderCount = Order::query()->count();
        $initialProductCount = Product::query()->count();
        $initialRecommendationCount = AiRecommendation::query()->count();

        Artisan::call('db:seed', [
            '--class' => \Database\Seeders\DemoDataSeeder::class,
            '--force' => true,
        ]);

        $this->assertSame(2, Business::query()->whereIn('slug', [
            'kedai-demo-bandung',
            'studio-kreatif-demo',
        ])->where('verification_status', 'approved')->count());
        $this->assertSame($initialBusinessCount, Business::query()->count());
        $this->assertSame($initialOrderCount, Order::query()->count());
        $this->assertSame($initialProductCount, Product::query()->count());
        $this->assertSame($initialRecommendationCount, AiRecommendation::query()->count());
        $this->assertDatabaseHas('users', ['email' => 'umkm@umkmconnect.test', 'role' => 'umkm_owner']);
        $this->assertDatabaseHas('users', ['email' => 'kreatif@umkmconnect.test', 'role' => 'creative_partner']);
        $this->assertDatabaseHas('users', ['email' => 'customer@umkmconnect.test', 'role' => 'customer']);
        $this->assertSame(
            3,
            Order::query()->where('status', 'completed')->count()
        );
        $demoBusinessIds = Business::query()
            ->whereIn('slug', ['kedai-demo-bandung', 'studio-kreatif-demo'])
            ->pluck('id');
        $this->assertGreaterThan(
            0,
            FinancialTransaction::query()->whereIn('business_id', $demoBusinessIds)->count()
        );
    }

    /**
     * @return array{0: User, 1: Business, 2: Category}
     */
    private function createBusiness(string $ownerName, string $businessName, string $businessType): array
    {
        $owner = User::factory()->create([
            'name' => $ownerName,
            'role' => $businessType === 'creative' ? 'creative_partner' : 'umkm_owner',
        ]);
        $category = Category::create([
            'name' => $businessName.' Category',
            'slug' => str($businessName)->slug().'-'.$owner->id,
            'type' => $businessType,
        ]);
        $business = Business::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'name' => $businessName,
            'slug' => str($businessName)->slug().'-'.$owner->id,
            'business_type' => $businessType,
            'description' => 'Business assistant test fixture.',
            'address' => 'Jl. Merdeka No. 1',
            'district' => 'Coblong',
            'city' => 'Kota Bandung',
            'verification_status' => 'approved',
        ]);

        return [$owner, $business, $category];
    }

    private function createProduct(
        Business $business,
        Category $category,
        string $name,
        int $price,
        int $cost,
        ?int $stock,
        int $minimumStock = 2,
        int $leadTime = 3
    ): Product {
        $itemType = $business->business_type === 'creative' ? 'creative_service' : 'physical';
        $product = Product::create([
            'business_id' => $business->id,
            'category_id' => $category->id,
            'item_type' => $itemType,
            'name' => $name,
            'slug' => str($name)->slug().'-'.$business->id,
            'description' => $name,
            'price' => $price,
            'cost_price' => $cost,
            'unit' => $itemType === 'physical' ? 'pcs' : 'paket',
            'is_active' => true,
        ]);

        if ($itemType === 'physical') {
            Inventory::create([
                'product_id' => $product->id,
                'business_id' => $business->id,
                'current_stock' => $stock ?? 0,
                'min_stock' => $minimumStock,
                'lead_time_days' => $leadTime,
            ]);
        }

        return $product;
    }

    private function createCompletedOrder(
        Business $business,
        User $customer,
        Product $product,
        int $quantity,
        int $total,
        int $daysAgo
    ): Order {
        $completedAt = CarbonImmutable::now()->subDays($daysAgo);
        $order = Order::create([
            'order_group_code' => 'AI-GRP-'.str()->upper(str()->random(8)),
            'order_number' => 'AI-ORD-'.str()->upper(str()->random(8)),
            'business_id' => $business->id,
            'customer_id' => $customer->id,
            'source_channel' => 'marketplace',
            'total_amount' => $total,
            'status' => 'completed',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->name,
            'item_type_snapshot' => $product->item_type,
            'qty' => $quantity,
            'unit_price' => $product->price,
            'unit_cost_snapshot' => $product->cost_price,
            'subtotal' => $total,
        ]);
        DB::table('orders')->where('id', $order->id)->update([
            'created_at' => $completedAt,
            'updated_at' => $completedAt,
        ]);

        return $order;
    }

    private function createRecommendation(
        Business $business,
        string $type,
        string $title
    ): AiRecommendation {
        return AiRecommendation::create([
            'business_id' => $business->id,
            'recommendation_type' => $type,
            'title' => $title,
            'summary' => 'Rekomendasi uji.',
            'metrics_json' => ['value' => 1],
            'is_dismissed' => false,
            'generated_at' => now(),
        ]);
    }
}
