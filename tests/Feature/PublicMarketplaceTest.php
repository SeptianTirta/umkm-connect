<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private Category $productCategory;

    private Category $craftCategory;

    private Category $creativeCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->productCategory = Category::create([
            'name' => 'Kuliner',
            'slug' => 'kuliner',
            'type' => 'product',
        ]);
        $this->craftCategory = Category::create([
            'name' => 'Kerajinan',
            'slug' => 'kerajinan',
            'type' => 'product',
        ]);
        $this->creativeCategory = Category::create([
            'name' => 'Desain Grafis',
            'slug' => 'desain-grafis',
            'type' => 'creative',
        ]);
    }

    public function test_marketplace_home_catalog_and_creative_directory_render_public_items(): void
    {
        [, $productBusiness] = $this->createBusiness('Toko Kopi', $this->productCategory, 'product');
        [, $creativeBusiness] = $this->createBusiness('Studio Kreatif', $this->creativeCategory, 'creative');

        $this->createProduct($productBusiness, $this->productCategory, 'Kopi Lokal', 'physical');
        $this->createProduct($creativeBusiness, $this->creativeCategory, 'Paket Desain', 'creative_service');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('UMKM CONNECT')
            ->assertSee('Marketplace Usaha Lokal')
            ->assertSee('Kopi Lokal')
            ->assertSee('Paket Desain')
            ->assertDontSee('href="'.route('cart.index').'"', false)
            ->assertDontSee('Laravel');

        $this->get(route('marketplace.catalog'))
            ->assertOk()
            ->assertSee('Kopi Lokal')
            ->assertSee('Paket Desain')
            ->assertDontSee('href="'.route('cart.index').'"', false);

        $this->get(route('marketplace.creative'))
            ->assertOk()
            ->assertSee('Paket Desain')
            ->assertDontSee('Kopi Lokal')
            ->assertDontSee('href="'.route('cart.index').'"', false);

        $this->get(route('marketplace.regional'))
            ->assertOk()
            ->assertDontSee('href="'.route('cart.index').'"', false);
    }

    public function test_catalog_filters_by_keyword_category_region_and_price_order(): void
    {
        [, $bandungBusiness] = $this->createBusiness(
            'Toko Bandung',
            $this->productCategory,
            'product',
            'Kota Bandung',
            'Coblong'
        );
        [, $garutBusiness] = $this->createBusiness(
            'Toko Garut',
            $this->productCategory,
            'product',
            'Kabupaten Garut',
            'Tarogong'
        );

        $cheap = $this->createProduct($bandungBusiness, $this->productCategory, 'Teh Melati Murah', 'physical', 10000);
        $expensive = $this->createProduct($bandungBusiness, $this->craftCategory, 'Teh Melati Premium', 'physical', 25000);
        $this->createProduct($garutBusiness, $this->productCategory, 'Teh Hitam Garut', 'physical', 15000);

        $this->get(route('marketplace.catalog', ['q' => 'Teh Melati']))
            ->assertOk()
            ->assertSee('Teh Melati Murah')
            ->assertSee('Teh Melati Premium')
            ->assertDontSee('Teh Hitam Garut');

        $this->get(route('marketplace.catalog', [
            'q' => '  TOKO BANDUNG  ',
            'city' => '  KOTA BANDUNG  ',
        ]))
            ->assertOk()
            ->assertSee('Teh Melati Murah')
            ->assertSee('Teh Melati Premium')
            ->assertDontSee('Teh Hitam Garut')
            ->assertViewHas('filters', fn (array $filters): bool => $filters['q'] === 'TOKO BANDUNG'
                && $filters['city'] === 'KOTA BANDUNG');

        $this->get(route('marketplace.catalog', ['q' => '  TEH MELATI MURAH  ']))
            ->assertOk()
            ->assertSee('Teh Melati Murah')
            ->assertDontSee('Teh Melati Premium');

        $this->get(route('marketplace.catalog', ['category' => 'kerajinan']))
            ->assertOk()
            ->assertSee('Teh Melati Premium')
            ->assertDontSee('Teh Melati Murah');

        $this->get(route('marketplace.catalog', ['city' => 'Bandung', 'district' => 'Coblong']))
            ->assertOk()
            ->assertSee('Teh Melati Murah')
            ->assertSee('Teh Melati Premium')
            ->assertDontSee('Teh Hitam Garut');

        $response = $this->get(route('marketplace.catalog', ['sort' => 'price_asc']));
        $response->assertOk();
        $this->assertLessThan(
            strpos($response->getContent(), $expensive->name),
            strpos($response->getContent(), $cheap->name)
        );
    }

    public function test_unapproved_businesses_and_inactive_products_are_hidden_and_not_directly_accessible(): void
    {
        [, $approvedBusiness] = $this->createBusiness('Toko Aktif', $this->productCategory, 'product');
        [, $pendingBusiness] = $this->createBusiness('Toko Menunggu', $this->productCategory, 'product', 'Bandung', 'Coblong', 'pending');
        [, $rejectedBusiness] = $this->createBusiness('Toko Ditolak', $this->productCategory, 'product', 'Bandung', 'Coblong', 'rejected');

        $activeProduct = $this->createProduct($approvedBusiness, $this->productCategory, 'Produk Aktif', 'physical');
        $inactiveProduct = $this->createProduct($approvedBusiness, $this->productCategory, 'Produk Nonaktif', 'physical', 10000, false);
        $pendingProduct = $this->createProduct($pendingBusiness, $this->productCategory, 'Produk Pending', 'physical');
        $rejectedProduct = $this->createProduct($rejectedBusiness, $this->productCategory, 'Produk Ditolak', 'physical');

        $this->get(route('marketplace.catalog'))
            ->assertOk()
            ->assertSee('Produk Aktif')
            ->assertDontSee('Produk Nonaktif')
            ->assertDontSee('Produk Pending')
            ->assertDontSee('Produk Ditolak');

        $this->get(route('marketplace.store.show', $pendingBusiness->slug))->assertNotFound();
        $this->get(route('marketplace.store.show', $rejectedBusiness->slug))->assertNotFound();
        $this->get(route('marketplace.item.show', ['business' => $pendingBusiness->slug, 'productSlug' => $pendingProduct->slug]))->assertNotFound();
        $this->get(route('marketplace.item.show', ['business' => $rejectedBusiness->slug, 'productSlug' => $rejectedProduct->slug]))->assertNotFound();
        $this->get(route('marketplace.item.show', ['business' => $approvedBusiness->slug, 'productSlug' => $inactiveProduct->slug]))->assertNotFound();
        $this->get(route('marketplace.item.show', ['business' => $approvedBusiness->slug, 'productSlug' => $activeProduct->slug]))->assertOk();
    }

    public function test_store_profile_shows_approved_business_details_and_only_active_items(): void
    {
        [, $business] = $this->createBusiness('Studio Batik', $this->productCategory, 'product');
        $this->createProduct($business, $this->productCategory, 'Batik Aktif', 'physical');
        $this->createProduct($business, $this->productCategory, 'Batik Arsip', 'physical', 15000, false);

        $this->get(route('marketplace.store.show', $business->slug))
            ->assertOk()
            ->assertSee('Studio Batik')
            ->assertSee('Jl. Pasar Baru')
            ->assertSee('Batik Aktif')
            ->assertDontSee('Batik Arsip');
    }

    /**
     * @return array{0: User, 1: Business}
     */
    private function createBusiness(
        string $name,
        Category $category,
        string $type,
        string $city = 'Kota Bandung',
        string $district = 'Coblong',
        string $status = 'approved'
    ): array {
        $role = $type === 'creative' ? 'creative_partner' : 'umkm_owner';
        $owner = User::factory()->create(['role' => $role]);
        $business = Business::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'name' => $name,
            'slug' => str($name)->slug().'-'.$owner->id,
            'business_type' => $type,
            'description' => 'Profil usaha lokal untuk pengujian.',
            'address' => 'Jl. Pasar Baru',
            'district' => $district,
            'city' => $city,
            'verification_status' => $status,
        ]);

        return [$owner, $business];
    }

    private function createProduct(
        Business $business,
        Category $category,
        string $name,
        string $type,
        int $price = 12000,
        bool $active = true
    ): Product {
        $product = Product::create([
            'business_id' => $business->id,
            'category_id' => $category->id,
            'item_type' => $type,
            'name' => $name,
            'slug' => str($name)->slug(),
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
                'current_stock' => 3,
                'min_stock' => 1,
                'lead_time_days' => 2,
            ]);
        }

        return $product;
    }
}
