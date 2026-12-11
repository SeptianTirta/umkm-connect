<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Category;
use App\Models\FinancialTransaction;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\AI\BusinessAssistantService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        $password = Hash::make('password');
        $owner = User::updateOrCreate(
            ['email' => 'umkm@umkmconnect.test'],
            [
                'name' => 'Pemilik Usaha Demo',
                'password' => $password,
                'role' => 'umkm_owner',
                'phone' => '081200000010',
                'email_verified_at' => now(),
            ]
        );
        $creativeOwner = User::updateOrCreate(
            ['email' => 'kreatif@umkmconnect.test'],
            [
                'name' => 'Mitra Kreatif Demo',
                'password' => $password,
                'role' => 'creative_partner',
                'phone' => '081200000011',
                'email_verified_at' => now(),
            ]
        );
        $customer = User::updateOrCreate(
            ['email' => 'customer@umkmconnect.test'],
            [
                'name' => 'Pelanggan Demo',
                'password' => $password,
                'role' => 'customer',
                'phone' => '081200000012',
                'email_verified_at' => now(),
            ]
        );

        $kuliner = Category::query()->where('slug', 'kuliner')->firstOrFail();
        $photography = Category::query()->where('slug', 'fotografi-produk')->firstOrFail();

        $productBusiness = Business::updateOrCreate(
            ['user_id' => $owner->id],
            [
                'category_id' => $kuliner->id,
                'name' => 'Kedai Demo Bandung',
                'slug' => 'kedai-demo-bandung',
                'business_type' => 'product',
                'description' => 'Contoh usaha kuliner untuk demonstrasi UMKM CONNECT.',
                'address' => 'Jl. Merdeka No. 10',
                'district' => 'Coblong',
                'city' => 'Kota Bandung',
                'bank_name' => 'Bank Demo',
                'bank_account_number' => '1234567890',
                'bank_account_holder' => 'Pemilik Usaha Demo',
                'verification_status' => 'approved',
                'verification_note' => null,
            ]
        );
        $creativeBusiness = Business::updateOrCreate(
            ['user_id' => $creativeOwner->id],
            [
                'category_id' => $photography->id,
                'name' => 'Studio Kreatif Demo',
                'slug' => 'studio-kreatif-demo',
                'business_type' => 'creative',
                'description' => 'Contoh mitra kreatif terverifikasi untuk demonstrasi kolaborasi.',
                'address' => 'Jl. Braga No. 5',
                'district' => 'Sumur Bandung',
                'city' => 'Kota Bandung',
                'verification_status' => 'approved',
                'verification_note' => null,
            ]
        );

        $coffee = $this->upsertProduct($productBusiness, $kuliner, [
            'name' => 'Kopi Arabika Demo',
            'slug' => 'kopi-arabika-demo',
            'item_type' => 'physical',
            'sku' => 'DEMO-KOPI-001',
            'description' => 'Kopi arabika lokal pilihan.',
            'price' => 45000,
            'cost_price' => 24000,
            'unit' => 'paket',
        ]);
        $lowMarginProduct = $this->upsertProduct($productBusiness, $kuliner, [
            'name' => 'Sambal Demo',
            'slug' => 'sambal-demo',
            'item_type' => 'physical',
            'sku' => 'DEMO-SAMBAL-001',
            'description' => 'Sambal rumahan dengan stok dan harga contoh.',
            'price' => 18000,
            'cost_price' => 19000,
            'unit' => 'botol',
        ]);
        $photoService = $this->upsertProduct($creativeBusiness, $photography, [
            'name' => 'Paket Foto Produk Demo',
            'slug' => 'paket-foto-produk-demo',
            'item_type' => 'creative_service',
            'sku' => 'DEMO-FOTO-001',
            'description' => 'Paket foto produk untuk materi promosi.',
            'price' => 300000,
            'cost_price' => 100000,
            'unit' => 'paket',
        ]);

        $this->setInventory($productBusiness, $coffee, $owner, 20, 17, 20);
        $this->setInventory($productBusiness, $lowMarginProduct, $owner, 3, 5, 4);

        $coffeeOlderOrder = $this->upsertCompletedOrder(
            $productBusiness,
            $customer,
            $owner,
            'DEMO-KOPI-OLDER',
            'DEMO-GROUP-KOPI-OLDER',
            CarbonImmutable::now()->subDays(23),
            [[$coffee, 2]]
        );
        $coffeeRecentOrder = $this->upsertCompletedOrder(
            $productBusiness,
            $customer,
            $owner,
            'DEMO-KOPI-RECENT',
            'DEMO-GROUP-KOPI-RECENT',
            CarbonImmutable::now()->subDays(8),
            [[$coffee, 1]]
        );
        $creativeOrder = $this->upsertCompletedOrder(
            $creativeBusiness,
            $customer,
            $creativeOwner,
            'DEMO-FOTO-ORDER',
            'DEMO-GROUP-FOTO',
            CarbonImmutable::now()->subDays(15),
            [[$photoService, 1]]
        );

        $this->upsertSaleMovement($productBusiness, $coffee, $owner, $coffeeOlderOrder, -2, 18);
        $this->upsertSaleMovement($productBusiness, $coffee, $owner, $coffeeRecentOrder, -1, 17);
        $this->upsertManualTransaction($productBusiness, $owner, 'expense', 'Operasional Demo', 125000);
        $this->upsertManualTransaction($productBusiness, $owner, 'capital', 'Modal Demo', 500000);
        $this->upsertManualTransaction($creativeBusiness, $creativeOwner, 'expense', 'Operasional Demo', 75000);

        app(BusinessAssistantService::class)->generateForBusiness($productBusiness);
        app(BusinessAssistantService::class)->generateForBusiness($creativeBusiness);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function upsertProduct(Business $business, Category $category, array $attributes): Product
    {
        return Product::updateOrCreate(
            [
                'business_id' => $business->id,
                'slug' => $attributes['slug'],
            ],
            [
                'category_id' => $category->id,
                ...$attributes,
                'is_active' => true,
            ]
        );
    }

    private function setInventory(
        Business $business,
        Product $product,
        User $actor,
        int $initialStock,
        int $currentStock,
        int $minStock
    ): void {
        Inventory::updateOrCreate(
            ['product_id' => $product->id],
            [
                'business_id' => $business->id,
                'current_stock' => $currentStock,
                'min_stock' => $minStock,
                'lead_time_days' => 5,
            ]
        );
        StockMovement::updateOrCreate(
            [
                'business_id' => $business->id,
                'product_id' => $product->id,
                'type' => 'initial',
                'reference_type' => 'demo-seed',
            ],
            [
                'qty_change' => $initialStock,
                'balance_after' => $initialStock,
                'reference_id' => null,
                'notes' => 'Saldo awal dataset demo.',
                'created_by' => $actor->id,
                'created_at' => now()->subDays(30),
            ]
        );
    }

    /**
     * @param  array<int, array{0: Product, 1: int}>  $items
     */
    private function upsertCompletedOrder(
        Business $business,
        User $customer,
        User $verifier,
        string $orderNumber,
        string $groupCode,
        CarbonImmutable $completedAt,
        array $items
    ): Order {
        $total = collect($items)->sum(
            fn (array $item): float => (float) $item[0]->price * $item[1]
        );
        $order = Order::updateOrCreate(
            ['order_number' => $orderNumber],
            [
                'order_group_code' => $groupCode,
                'business_id' => $business->id,
                'customer_id' => $customer->id,
                'source_channel' => 'marketplace',
                'total_amount' => $total,
                'status' => 'completed',
                'customer_notes' => 'Pesanan contoh dataset demo.',
            ]
        );

        foreach ($items as [$product, $quantity]) {
            OrderItem::updateOrCreate(
                [
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                ],
                [
                    'product_name_snapshot' => $product->name,
                    'item_type_snapshot' => $product->item_type,
                    'qty' => $quantity,
                    'unit_price' => $product->price,
                    'unit_cost_snapshot' => $product->cost_price,
                    'subtotal' => (float) $product->price * $quantity,
                ]
            );
        }

        Payment::updateOrCreate(
            ['order_id' => $order->id],
            [
                'payment_method' => 'manual_transfer',
                'amount' => $total,
                'status' => 'verified',
                'verified_by' => $verifier->id,
                'verified_at' => $completedAt,
            ]
        );

        DB::table('orders')->where('id', $order->id)->update([
            'created_at' => $completedAt,
            'updated_at' => $completedAt,
        ]);
        $order->created_at = $completedAt;
        $order->updated_at = $completedAt;

        FinancialTransaction::updateOrCreate(
            [
                'business_id' => $business->id,
                'type' => 'income',
                'reference_type' => 'order',
                'reference_id' => $order->id,
            ],
            [
                'category' => 'Penjualan Marketplace',
                'amount' => $total,
                'transaction_date' => $completedAt->toDateString(),
                'description' => "Pendapatan pesanan {$orderNumber}",
                'created_by' => $verifier->id,
            ]
        );

        return $order;
    }

    private function upsertSaleMovement(
        Business $business,
        Product $product,
        User $actor,
        Order $order,
        int $quantityChange,
        int $balanceAfter
    ): void {
        StockMovement::updateOrCreate(
            [
                'business_id' => $business->id,
                'product_id' => $product->id,
                'type' => 'sale_out',
                'reference_type' => 'order',
                'reference_id' => $order->id,
            ],
            [
                'qty_change' => $quantityChange,
                'balance_after' => $balanceAfter,
                'notes' => "Penjualan dataset demo {$order->order_number}",
                'created_by' => $actor->id,
                'created_at' => $order->updated_at,
            ]
        );
    }

    private function upsertManualTransaction(
        Business $business,
        User $actor,
        string $type,
        string $category,
        int $amount
    ): void {
        FinancialTransaction::updateOrCreate(
            [
                'business_id' => $business->id,
                'type' => $type,
                'category' => $category,
                'reference_type' => 'manual',
                'reference_id' => null,
            ],
            [
                'amount' => $amount,
                'transaction_date' => now()->toDateString(),
                'description' => 'Pencatatan '.$category.' untuk dataset demo.',
                'created_by' => $actor->id,
            ]
        );
    }
}
