<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_and_register_pages(): void
    {
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertDontSee('href="'.route('cart.index').'"', false);
        $this->get(route('register'))
            ->assertStatus(200)
            ->assertDontSee('href="'.route('cart.index').'"', false);
    }

    public function test_admin_can_login_and_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@umkmconnect.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $response = $this->post(route('login.attempt'), [
            'email' => 'admin@umkmconnect.test',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $this->get(route('admin.dashboard'))->assertStatus(200);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'user@umkmconnect.test',
            'password' => 'secret123',
            'role' => 'customer',
        ]);

        $response = $this->from(route('login'))->post(route('login.attempt'), [
            'email' => 'user@umkmconnect.test',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_customer_can_register_and_is_redirected_to_home(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Siti Pembeli',
            'email' => 'siti@example.com',
            'phone' => '081234567890',
            'role' => 'customer',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'siti@example.com',
            'role' => 'customer',
        ]);
    }

    public function test_umkm_owner_and_creative_partner_register_redirect_to_business_onboarding(): void
    {
        $ownerResponse = $this->post(route('register.store'), [
            'name' => 'Budi UMKM',
            'email' => 'budi@example.com',
            'phone' => '081234567891',
            'role' => 'umkm_owner',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $ownerResponse->assertRedirect(route('dashboard.business.edit'));
        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.com',
            'role' => 'umkm_owner',
        ]);

        $this->post(route('logout'));

        $creativeResponse = $this->post(route('register.store'), [
            'name' => 'Ani Kreatif',
            'email' => 'ani@example.com',
            'role' => 'creative_partner',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $creativeResponse->assertRedirect(route('dashboard.business.edit'));
        $this->assertDatabaseHas('users', [
            'email' => 'ani@example.com',
            'role' => 'creative_partner',
        ]);
    }

    public function test_registering_as_admin_is_rejected(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Fake Admin',
            'email' => 'fakeadmin@example.com',
            'role' => 'admin',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('role');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', [
            'email' => 'fakeadmin@example.com',
        ]);
    }

    public function test_role_middleware_protects_admin_and_dashboard_routes(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('dashboard.business.edit'))->assertRedirect(route('login'));

        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer);
        $this->get(route('admin.dashboard'))->assertStatus(403);
        $this->get(route('dashboard'))->assertStatus(403);
        $this->get(route('dashboard.business.edit'))->assertStatus(403);

        $owner = User::factory()->create(['role' => 'umkm_owner']);
        $this->actingAs($owner);
        $this->get(route('admin.dashboard'))->assertStatus(403);
    }

    public function test_business_approved_middleware_blocks_unapproved_businesses_and_allows_approved_ones(): void
    {
        $category = Category::create([
            'name' => 'Kuliner',
            'slug' => 'kuliner',
            'type' => 'product',
        ]);

        $owner = User::factory()->create([
            'role' => 'umkm_owner',
            'password' => 'password123',
        ]);

        // Without business profile -> redirected to onboarding/status page
        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertRedirect(route('dashboard.business.edit'))
            ->assertSessionHas('warning');

        $this->actingAs($owner)
            ->get(route('dashboard.business.edit'))
            ->assertStatus(200);

        // With pending business -> still redirected to onboarding/status page
        $business = Business::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'name' => 'Warung Nusantara',
            'slug' => 'warung-nusantara',
            'business_type' => 'product',
            'address' => 'Jl. Merdeka No. 1',
            'district' => 'Coblong',
            'city' => 'Bandung',
            'verification_status' => 'pending',
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertRedirect(route('dashboard.business.edit'))
            ->assertSessionHas('warning');

        // Approved business -> can access dashboard and login redirects directly to dashboard
        $business->update(['verification_status' => 'approved']);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertStatus(200);

        $this->post(route('logout'));

        $this->post(route('login.attempt'), [
            'email' => $owner->email,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
