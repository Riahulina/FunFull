<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role, string $storeStatus = 'aktif'): User
    {
        $user = User::factory()->make(['password' => 'password123']);
        $user->role = $role;
        $user->save();
        if ($role === 'seller') {
            $store = new Store(['name' => 'Toko '.$user->name]);
            $store->user_id = $user->id;
            $store->status = $storeStatus;
            $store->save();
        }
        return $user;
    }

    public function test_guest_cannot_open_panels(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/seller')->assertRedirect('/login');
    }

    public function test_admin_only_sees_admin_panel(): void
    {
        $this->actingAs($this->account('admin'))->get('/admin')->assertOk()->assertSee('ff-admin-app', false)->assertDontSee('Pesanan Masuk');
        $this->get('/seller')->assertForbidden();
        $this->getJson('/admin/api/dashboard')->assertOk()->assertJsonStructure(['stats', 'growth', 'links']);
    }

    public function test_seller_only_sees_seller_panel(): void
    {
        $this->actingAs($this->account('seller'))->get('/seller')->assertOk()->assertSee('Dashboard Seller')->assertDontSee('Manajemen Pelanggan');
        $this->get('/admin')->assertForbidden();
        $this->getJson('/admin/api/pelanggan')->assertForbidden();
    }

    public function test_pending_seller_is_redirected_to_status_page(): void
    {
        $this->actingAs($this->account('seller', 'menunggu'))->get('/seller/dashboard')->assertRedirect('/seller/status');
        $this->get('/seller/status')->assertOk()->assertSee('diverifikasi');
    }

    public function test_customer_cannot_access_management(): void
    {
        $this->actingAs($this->account('customer'))->get('/admin')->assertForbidden();
        $this->get('/seller')->assertForbidden();
    }

    public function test_login_redirect_and_logout(): void
    {
        $user = $this->account('seller');
        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])->assertRedirect('/seller/dashboard');
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'Login']);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_public_registration_cannot_create_admin(): void
    {
        $this->post('/registrasi', ['name' => 'Pelanggan', 'email' => 'customer@example.test', 'phone' => '08123456789', 'password' => 'password123', 'password_confirmation' => 'password123', 'terms' => '1', 'role' => 'admin'])->assertRedirect('/');
        $this->assertDatabaseHas('users', ['email' => 'customer@example.test', 'role' => 'customer']);
    }
}
