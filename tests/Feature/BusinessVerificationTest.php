<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessVerificationTest extends TestCase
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

    public function test_umkm_owner_can_submit_business_profile_with_logo_and_unique_slug(): void
    {
        Storage::fake('public');

        $owner1 = User::factory()->create(['role' => 'umkm_owner']);
        $owner2 = User::factory()->create(['role' => 'umkm_owner']);

        $this->actingAs($owner1)
            ->get(route('dashboard.business.edit'))
            ->assertStatus(200);

        $logo = UploadedFile::fake()->image('logo-toko.png', 200, 200);

        $response = $this->actingAs($owner1)->put(route('dashboard.business.update'), [
            'name' => 'Kopi Nusantara',
            'category_id' => $this->productCategory->id,
            'description' => 'Kedai kopi sangrai lokal.',
            'address' => 'Jl. Braga No. 10',
            'district' => 'Sumur Bandung',
            'city' => 'Kota Bandung',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'Budi Santoso',
            'logo' => $logo,
        ]);

        $response->assertRedirect(route('dashboard.business.edit'));
        $response->assertSessionHas('success');

        $business = $owner1->fresh()->currentBusiness();
        $this->assertNotNull($business);
        $this->assertSame('product', $business->business_type);
        $this->assertSame('pending', $business->verification_status);
        $this->assertSame('kopi-nusantara', $business->slug);
        $this->assertStringStartsWith('businesses/logos/', $business->logo_path);
        Storage::disk('public')->assertExists($business->logo_path);

        // Second business with same name receives incremented slug
        $this->actingAs($owner2)->put(route('dashboard.business.update'), [
            'name' => 'Kopi Nusantara',
            'category_id' => $this->productCategory->id,
            'address' => 'Jl. Dago No. 20',
            'district' => 'Coblong',
            'city' => 'Kota Bandung',
        ])->assertRedirect(route('dashboard.business.edit'));

        $this->assertSame('kopi-nusantara-2', $owner2->fresh()->currentBusiness()->slug);
    }

    public function test_creative_partner_can_submit_creative_business_profile(): void
    {
        $partner = User::factory()->create(['role' => 'creative_partner']);

        $response = $this->actingAs($partner)->put(route('dashboard.business.update'), [
            'name' => 'Studio Visual Merdeka',
            'category_id' => $this->creativeCategory->id,
            'description' => 'Layanan desain kemasan dan identitas merek.',
            'address' => 'Jl. Asia Afrika No. 5',
            'district' => 'Regol',
            'city' => 'Kota Bandung',
        ]);

        $response->assertRedirect(route('dashboard.business.edit'));

        $business = $partner->fresh()->currentBusiness();
        $this->assertNotNull($business);
        $this->assertSame('creative', $business->business_type);
        $this->assertSame('pending', $business->verification_status);
    }

    public function test_category_type_mismatch_is_rejected(): void
    {
        $owner = User::factory()->create(['role' => 'umkm_owner']);

        $response = $this->actingAs($owner)
            ->from(route('dashboard.business.edit'))
            ->put(route('dashboard.business.update'), [
                'name' => 'Warung Salah Kategori',
                'category_id' => $this->creativeCategory->id,
                'address' => 'Jl. Sudirman No. 1',
                'district' => 'Andir',
                'city' => 'Kota Bandung',
            ]);

        $response->assertRedirect(route('dashboard.business.edit'));
        $response->assertSessionHasErrors('category_id');
        $this->assertDatabaseCount('businesses', 0);

        $partner = User::factory()->create(['role' => 'creative_partner']);

        $this->actingAs($partner)
            ->from(route('dashboard.business.edit'))
            ->put(route('dashboard.business.update'), [
                'name' => 'Studio Salah Kategori',
                'category_id' => $this->productCategory->id,
                'address' => 'Jl. Sudirman No. 2',
                'district' => 'Andir',
                'city' => 'Kota Bandung',
            ])
            ->assertRedirect(route('dashboard.business.edit'))
            ->assertSessionHasErrors('category_id');
    }

    public function test_updating_logo_deletes_old_logo_file(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create(['role' => 'umkm_owner']);

        $this->actingAs($owner)->put(route('dashboard.business.update'), [
            'name' => 'Batik Sejahtera',
            'category_id' => $this->productCategory->id,
            'address' => 'Jl. Diponegoro No. 3',
            'district' => 'Cibeunying',
            'city' => 'Kota Bandung',
            'logo' => UploadedFile::fake()->image('old.png', 150, 150),
        ]);

        $oldPath = $owner->fresh()->currentBusiness()->logo_path;
        Storage::disk('public')->assertExists($oldPath);

        $this->actingAs($owner)->put(route('dashboard.business.update'), [
            'name' => 'Batik Sejahtera',
            'category_id' => $this->productCategory->id,
            'address' => 'Jl. Diponegoro No. 3',
            'district' => 'Cibeunying',
            'city' => 'Kota Bandung',
            'logo' => UploadedFile::fake()->image('new.png', 150, 150),
        ]);

        $newPath = $owner->fresh()->currentBusiness()->logo_path;
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
    }

    public function test_non_admin_cannot_access_admin_verification_endpoints(): void
    {
        $owner = User::factory()->create(['role' => 'umkm_owner']);
        $business = Business::create([
            'user_id' => $owner->id,
            'category_id' => $this->productCategory->id,
            'name' => 'Toko Uji',
            'slug' => 'toko-uji',
            'business_type' => 'product',
            'address' => 'Jl. Merdeka',
            'district' => 'Coblong',
            'city' => 'Bandung',
        ]);

        $this->actingAs($owner)
            ->get(route('admin.businesses.index'))
            ->assertStatus(403);

        $this->actingAs($owner)
            ->patch(route('admin.businesses.verify', $business), [
                'verification_status' => 'approved',
            ])
            ->assertStatus(403);
    }

    public function test_admin_verification_flow_revision_resubmission_and_approval_unlocks_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'umkm_owner']);

        $this->actingAs($owner)->put(route('dashboard.business.update'), [
            'name' => 'Keripik Singkong Juara',
            'category_id' => $this->productCategory->id,
            'address' => 'Jl. Cihampelas No. 50',
            'district' => 'Coblong',
            'city' => 'Kota Bandung',
        ]);

        $business = $owner->fresh()->currentBusiness();

        // Admin can view dashboard & businesses list
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('Keripik Singkong Juara');

        $this->actingAs($admin)
            ->get(route('admin.businesses.index', ['status' => 'pending']))
            ->assertStatus(200)
            ->assertSee('Keripik Singkong Juara');

        // Revision without note must fail validation
        $this->actingAs($admin)
            ->from(route('admin.businesses.index'))
            ->patch(route('admin.businesses.verify', $business), [
                'verification_status' => 'revision_required',
                'verification_note' => '',
            ])
            ->assertRedirect(route('admin.businesses.index'))
            ->assertSessionHasErrors('verification_note');

        // Admin requests revision with note
        $this->actingAs($admin)
            ->patch(route('admin.businesses.verify', $business), [
                'verification_status' => 'revision_required',
                'verification_note' => 'Mohon lengkapi informasi nomor rekening bank.',
            ])
            ->assertRedirect(route('admin.businesses.index'))
            ->assertSessionHas('success');

        $business->refresh();
        $this->assertSame('revision_required', $business->verification_status);
        $this->assertSame('Mohon lengkapi informasi nomor rekening bank.', $business->verification_note);

        // Owner sees revision note and dashboard remains locked
        $this->actingAs($owner)
            ->get(route('dashboard.business.edit'))
            ->assertStatus(200)
            ->assertSee('Mohon lengkapi informasi nomor rekening bank.');

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertRedirect(route('dashboard.business.edit'));

        // Owner updates profile -> status automatically resets to pending
        $this->actingAs($owner)->put(route('dashboard.business.update'), [
            'name' => 'Keripik Singkong Juara',
            'category_id' => $this->productCategory->id,
            'address' => 'Jl. Cihampelas No. 50',
            'district' => 'Coblong',
            'city' => 'Kota Bandung',
            'bank_name' => 'BRI',
            'bank_account_number' => '9876543210',
            'bank_account_holder' => 'Pemilik Juara',
        ])->assertRedirect(route('dashboard.business.edit'));

        $business->refresh();
        $this->assertSame('pending', $business->verification_status);

        // Still blocked until approved
        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertRedirect(route('dashboard.business.edit'));

        // Admin approves business -> owner unlocks /dashboard
        $this->actingAs($admin)
            ->patch(route('admin.businesses.verify', $business), [
                'verification_status' => 'approved',
                'verification_note' => 'Data usaha valid dan lengkap.',
            ])
            ->assertRedirect(route('admin.businesses.index'));

        $this->assertSame('approved', $business->fresh()->verification_status);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertStatus(200);
    }
}
