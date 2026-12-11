<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Finance\FinanceService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinanceManagementTest extends TestCase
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

    public function test_marketplace_order_completion_records_idempotent_income(): void
    {
        [$owner, $business] = $this->createBusiness('Toko Income Marketplace');
        $customer = User::factory()->create(['role' => 'customer']);
        $product = $this->createProduct($business, 'Kopi Selesai', 'physical', 30000, 7000);
        $order = $this->createOrder($customer, $business, $product, 'paid', 'marketplace', 2);

        $this->actingAs($owner)
            ->patch(route('dashboard.orders.update-status', $order), ['status' => 'processing'])
            ->assertRedirect();
        $this->patch(route('dashboard.orders.update-status', $order), ['status' => 'ready'])
            ->assertRedirect();
        $this->patch(route('dashboard.orders.update-status', $order), ['status' => 'completed'])
            ->assertRedirect();

        $income = FinancialTransaction::query()
            ->where('business_id', $business->id)
            ->where('reference_type', 'order')
            ->where('reference_id', $order->id)
            ->firstOrFail();

        $this->assertSame('income', $income->type);
        $this->assertSame('Penjualan Marketplace', $income->category);
        $this->assertSame('60000.00', $income->amount);
        $this->assertSame("Pendapatan pesanan {$order->order_number}", $income->description);
        $this->assertSame($owner->id, $income->created_by);

        $duplicateCall = app(FinanceService::class)->recordIncomeFromOrder($order, $owner);
        $this->assertSame($income->id, $duplicateCall?->id);
        $this->assertSame(1, FinancialTransaction::query()
            ->where('business_id', $business->id)
            ->where('type', 'income')
            ->where('reference_type', 'order')
            ->where('reference_id', $order->id)
            ->count());
    }

    public function test_pos_sale_records_automatic_income(): void
    {
        [$owner, $business] = $this->createBusiness('Studio Income POS', true);
        $service = $this->createProduct($business, 'Paket Kreatif POS', 'creative_service', 45000, 10000);

        $this->actingAs($owner)
            ->post(route('dashboard.pos.store'), [
                'payment_method' => 'qris',
                'items' => [['product_id' => $service->id, 'qty' => 2]],
            ])
            ->assertRedirect();

        $order = Order::query()->where('business_id', $business->id)->firstOrFail();
        $this->assertSame('completed', $order->status);
        $this->assertDatabaseHas('financial_transactions', [
            'business_id' => $business->id,
            'type' => 'income',
            'category' => 'Penjualan POS',
            'amount' => '90000.00',
            'reference_type' => 'order',
            'reference_id' => $order->id,
            'description' => "Pendapatan pesanan {$order->order_number}",
            'created_by' => $owner->id,
        ]);
    }

    public function test_manual_income_expense_and_capital_are_saved_with_manual_reference(): void
    {
        [$owner, $business] = $this->createBusiness('Toko Manual');
        $entries = [
            ['type' => 'income', 'category' => 'Penjualan Tunai', 'amount' => 250000],
            ['type' => 'expense', 'category' => 'Listrik', 'amount' => 80000],
            ['type' => 'capital', 'category' => 'Modal Awal', 'amount' => 500000],
        ];

        foreach ($entries as $entry) {
            $this->actingAs($owner)
                ->post(route('dashboard.finance.store'), $entry + [
                    'transaction_date' => '2026-06-02',
                    'description' => 'Catatan manual.',
                ])
                ->assertRedirect(route('dashboard.finance.index'))
                ->assertSessionHas('success');
        }

        foreach ($entries as $entry) {
            $transaction = FinancialTransaction::query()
                ->where('business_id', $business->id)
                ->where('type', $entry['type'])
                ->firstOrFail();
            $this->assertSame($entry['category'], $transaction->category);
            $this->assertEquals($entry['amount'], (float) $transaction->amount);
            $this->assertSame('2026-06-02', $transaction->transaction_date->toDateString());
            $this->assertSame('manual', $transaction->reference_type);
            $this->assertNull($transaction->reference_id);
            $this->assertSame('Catatan manual.', $transaction->description);
            $this->assertSame($owner->id, $transaction->created_by);
        }
        $this->assertDatabaseCount('financial_transactions', 3);
    }

    public function test_summary_calculates_cash_flow_profit_and_completed_order_cogs_for_date_range(): void
    {
        $this->travelTo(now()->setDate(2026, 5, 15)->setTime(12, 0));
        [$owner, $business] = $this->createBusiness('Toko Laporan');
        $customer = User::factory()->create(['role' => 'customer']);
        $product = $this->createProduct($business, 'Produk HPP', 'physical', 50000, 15000);
        $order = $this->createOrder($customer, $business, $product, 'completed', 'marketplace', 2);
        $this->updateOrderDates($order, '2026-05-10 10:00:00');
        app(FinanceService::class)->recordIncomeFromOrder($order, $owner);

        $this->createTransaction($business, $owner, 'income', 'Pemasukan Manual', 200000, '2026-05-12');
        $this->createTransaction($business, $owner, 'expense', 'Pembelian Stok', 40000, '2026-05-13', 'purchase_order', 77);
        $this->createTransaction($business, $owner, 'capital', 'Modal Tambahan', 50000, '2026-05-14');
        $this->createTransaction($business, $owner, 'expense', 'Beban Juni', 100000, '2026-06-01');

        $response = $this->actingAs($owner)->get(route('dashboard.finance.index', [
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-31',
        ]));

        $response->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total_income'] === 300000.0
                && $summary['total_expense'] === 40000.0
                && $summary['total_capital'] === 50000.0
                && $summary['net_cash_flow'] === 310000.0
                && $summary['operating_profit'] === 260000.0
                && $summary['estimated_cogs'] === 30000.0
                && $summary['gross_profit'] === 270000.0);

        $this->get(route('dashboard.finance.index', [
            'type' => 'expense',
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-31',
            'q' => 'Pembelian',
        ]))
            ->assertOk()
            ->assertSee('Pembelian Stok')
            ->assertDontSee('Pemasukan Manual')
            ->assertDontSee('Beban Juni');
    }

    public function test_finance_ledger_and_summary_are_scoped_to_active_business(): void
    {
        [$ownerA, $businessA] = $this->createBusiness('Toko Tenant A');
        [, $businessB] = $this->createBusiness('Toko Tenant B');
        $this->createTransaction($businessA, $ownerA, 'income', 'Pemasukan Usaha A', 125000, now()->toDateString());
        $this->createTransaction($businessB, $businessB->user, 'income', 'Rahasia Usaha B', 900000, now()->toDateString());

        $response = $this->actingAs($ownerA)->get(route('dashboard.finance.index'));
        $response->assertOk()
            ->assertSee('Pemasukan Usaha A')
            ->assertDontSee('Rahasia Usaha B')
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total_income'] === 125000.0);

        try {
            app(FinanceService::class)->recordManualTransaction($businessB, $ownerA, [
                'type' => 'expense',
                'category' => 'Tidak Diizinkan',
                'amount' => 1,
                'transaction_date' => now()->toDateString(),
            ]);
            $this->fail('Cross-business manual transaction should be unauthorized.');
        } catch (AuthorizationException) {
            $this->assertDatabaseMissing('financial_transactions', [
                'business_id' => $businessB->id,
                'category' => 'Tidak Diizinkan',
            ]);
        }
    }

    public function test_finance_index_rejects_invalid_date_range_and_manual_request_validation(): void
    {
        [$owner] = $this->createBusiness('Toko Validasi Keuangan');
        $this->actingAs($owner)
            ->from(route('dashboard.finance.index'))
            ->get(route('dashboard.finance.index', [
                'start_date' => '2026-06-20',
                'end_date' => '2026-06-01',
            ]))
                ->assertRedirect(route('dashboard.finance.index'))
            ->assertSessionHasErrors('end_date');

        $this->post(route('dashboard.finance.store'), [
            'type' => 'unknown',
            'category' => '',
            'amount' => 0,
            'transaction_date' => 'not-a-date',
        ])->assertSessionHasErrors(['type', 'category', 'amount', 'transaction_date']);
    }

    private function createTransaction(
        Business $business,
        User $actor,
        string $type,
        string $category,
        int $amount,
        string $date,
        ?string $referenceType = 'manual',
        ?int $referenceId = null
    ): FinancialTransaction {
        return FinancialTransaction::create([
            'business_id' => $business->id,
            'type' => $type,
            'category' => $category,
            'amount' => $amount,
            'transaction_date' => $date,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'description' => $category,
            'created_by' => $actor->id,
        ]);
    }

    private function createOrder(
        User $customer,
        Business $business,
        Product $product,
        string $status,
        string $sourceChannel,
        int $qty
    ): Order {
        $order = Order::create([
            'order_group_code' => 'GRP-'.str()->upper(str()->random(6)),
            'order_number' => 'ORD-'.str()->upper(str()->random(6)),
            'business_id' => $business->id,
            'customer_id' => $customer->id,
            'source_channel' => $sourceChannel,
            'total_amount' => (float) $product->price * $qty,
            'status' => $status,
            'shipping_address' => 'Alamat konsumen',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->name,
            'item_type_snapshot' => $product->item_type,
            'qty' => $qty,
            'unit_price' => $product->price,
            'unit_cost_snapshot' => $product->cost_price,
            'subtotal' => (float) $product->price * $qty,
        ]);

        return $order;
    }

    private function updateOrderDates(Order $order, string $date): void
    {
        DB::table('orders')->where('id', $order->id)->update([
            'created_at' => $date,
            'updated_at' => $date,
        ]);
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
        int $costPrice
    ): Product {
        return Product::create([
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
    }
}
