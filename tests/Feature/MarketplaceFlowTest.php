<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\FlashSale;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketplaceFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'customer', array $attrs = []): User
    {
        $u = User::factory()->make(['password' => 'password123', 'phone' => '081234567890'] + $attrs);
        $u->role = $role;
        $u->save();
        return $u;
    }

    private function storeWithProduct(int $price = 20000, int $stock = 10): array
    {
        $seller = $this->user('seller');
        $store = new Store(['name' => 'Dapur '.$seller->id, 'is_open' => true]);
        $store->user_id = $seller->id;
        $store->status = 'aktif';
        $store->save();
        $store->ensureDefaultCategories();
        $p = new Product(['name' => 'Menu '.$seller->id, 'price' => $price, 'stock' => $stock, 'is_available' => true, 'category_id' => $store->categories()->first()->id]);
        $p->store_id = $store->id;
        $p->save();
        return [$seller, $store, $p];
    }

    private function checkout(User $customer, array $extra = [], string $method = 'qris')
    {
        $this->actingAs($customer)->post('/data-pemesanan', [
            'nama_pemesan' => $customer->name, 'telepon_pemesan' => '081234567890', 'tipe_pemesan' => 'pickup',
        ] + $extra)->assertRedirect('/pembayaran');
        return $this->post('/pembayaran', ['metode_pembayaran' => $method]);
    }

    public function test_seller_registration_needs_admin_approval(): void
    {
        $this->post('/daftar-seller', [
            'name' => 'Budi', 'email' => 'budi@toko.test', 'phone' => '081299990000', 'password' => 'password123', 'password_confirmation' => 'password123',
            'store_name' => 'Warung Budi', 'main_category' => 'Makanan Utama', 'address' => 'Jl. Merdeka 1', 'terms' => '1',
        ])->assertRedirect('/seller/status');

        $store = Store::where('name', 'Warung Budi')->firstOrFail();
        $this->assertSame('menunggu', $store->status);
        $this->get('/seller/menu')->assertRedirect('/seller/status');

        $admin = $this->user('admin');
        $this->actingAs($admin)->postJson('/admin/api/seller/S'.$store->id.'/aksi', ['action' => 'Aktif', 'reason' => 'Data lengkap'])->assertOk();
        $store->refresh();
        $this->assertSame('aktif', $store->status);
        $this->assertSame(4, $store->categories()->count());
        $this->assertDatabaseHas('user_notifications', ['user_id' => $store->user_id]);

        $this->actingAs($store->user)->get('/seller/menu')->assertOk();
    }

    public function test_checkout_with_flash_sale_and_promo_splits_per_store(): void
    {
        [, $storeA, $pA] = $this->storeWithProduct(20000, 10);
        [, $storeB, $pB] = $this->storeWithProduct(15000, 5);
        $flash = new FlashSale(['product_id' => $pA->id, 'flash_price' => 12000, 'quota' => 5, 'max_per_order' => 3, 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(), 'is_active' => true]);
        $flash->store_id = $storeA->id;
        $flash->save();
        $promo = new Promo(['title' => 'Diskon', 'code' => 'HEMAT10', 'label' => 'Voucher Toko', 'type' => 'persen', 'value' => 10, 'quota' => 5, 'starts_at' => today(), 'ends_at' => today()->addDay(), 'is_active' => true]);
        $promo->store_id = $storeB->id;
        $promo->save();

        $customer = $this->user();
        $this->postJson('/keranjang/items', ['product_id' => $pA->id, 'qty' => 2])->assertOk()->assertJsonPath('subtotal', 24000);
        $this->postJson('/keranjang/items', ['product_id' => $pB->id, 'qty' => 2])->assertOk()->assertJsonPath('count', 4);

        $this->checkout($customer, ['kode_promo' => 'hemat10'])->assertRedirect();

        $orders = Order::with('items')->get();
        $this->assertCount(2, $orders);
        $a = $orders->firstWhere('store_id', $storeA->id);
        $b = $orders->firstWhere('store_id', $storeB->id);
        $this->assertSame(24000 + 2000, $a->total);
        $this->assertSame(30000 - 3000 + 2000, $b->total);
        $this->assertSame('belum_bayar', $a->payment_status);
        $this->assertSame(8, $pA->fresh()->stock);
        $this->assertSame(2, $flash->fresh()->sold);
        $this->assertSame(1, $promo->fresh()->used);
        $this->assertDatabaseHas('activity_logs', ['action' => 'Buat pesanan', 'user_id' => $customer->id]);
    }

    public function test_flash_sale_limit_and_price_cannot_be_tampered(): void
    {
        [, $store, $p] = $this->storeWithProduct(20000, 10);
        $flash = new FlashSale(['product_id' => $p->id, 'flash_price' => 10000, 'quota' => 2, 'max_per_order' => 2, 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(), 'is_active' => true]);
        $flash->store_id = $store->id;
        $flash->save();

        $this->postJson('/keranjang/items', ['product_id' => $p->id, 'qty' => 5, 'price' => 1])->assertOk()
            ->assertJsonPath('items.0.qty', 2)->assertJsonPath('items.0.price', 10000);
    }

    public function test_cancel_restocks_and_seller_flow_with_review(): void
    {
        [$seller, $store, $p] = $this->storeWithProduct(20000, 10);
        $customer = $this->user();
        $this->postJson('/keranjang/items', ['product_id' => $p->id, 'qty' => 3]);
        $this->checkout($customer, [], 'cod');
        $order = Order::firstOrFail();
        $this->assertSame(7, $p->fresh()->stock);

        $this->actingAs($customer)->post("/pesanan/{$order->code}/batal")->assertSessionHasNoErrors();
        $this->assertSame('dibatalkan', $order->fresh()->status);
        $this->assertSame(10, $p->fresh()->stock);

        // pesanan kedua diproses seller sampai selesai
        $this->postJson('/keranjang/items', ['product_id' => $p->id, 'qty' => 1]);
        $this->checkout($customer, [], 'cod');
        $order2 = Order::latest('id')->first();
        foreach (['diproses', 'siap', 'selesai'] as $next) {
            $this->actingAs($seller)->post("/seller/pesanan/{$order2->id}/status")->assertRedirect();
            $this->assertSame($next, $order2->fresh()->status);
        }
        $this->assertSame('lunas', $order2->fresh()->payment_status);

        $item = $order2->items()->first();
        $this->actingAs($customer)->post("/pesanan/{$order2->code}/ulasan", ['item_id' => $item->id, 'rating' => 4, 'komentar' => 'Enak'])->assertSessionHasNoErrors();
        $this->assertEquals(4.0, $p->fresh()->rating_avg);

        $review = $item->review()->first();
        $this->actingAs($seller)->postJson("/seller/ulasan/{$review->id}/balas", ['balasan' => 'Terima kasih'])->assertOk();
        $this->assertSame('Terima kasih', $review->fresh()->reply);
    }

    public function test_seller_cannot_touch_other_store_data(): void
    {
        [$sellerA] = $this->storeWithProduct();
        [, , $productB] = $this->storeWithProduct();
        $customer = $this->user();
        $this->postJson('/keranjang/items', ['product_id' => $productB->id, 'qty' => 1]);
        $this->checkout($customer);
        $order = Order::firstOrFail();

        $this->actingAs($sellerA)->post("/seller/pesanan/{$order->id}/status")->assertNotFound();
        $this->actingAs($sellerA)->delete("/seller/menu/{$productB->id}")->assertNotFound();
        $this->assertDatabaseHas('products', ['id' => $productB->id]);
    }

    public function test_complaint_refund_decided_by_seller_admin_read_only(): void
    {
        Storage::fake('local');
        [$seller, , $p] = $this->storeWithProduct();
        $customer = $this->user();
        $this->postJson('/keranjang/items', ['product_id' => $p->id, 'qty' => 1]);
        $this->checkout($customer);
        $order = Order::firstOrFail();
        $order->forceFill(['status' => 'selesai'])->save();

        $this->actingAs($customer)->post("/pesanan/{$order->code}/pengaduan", [
            'judul' => 'Pesanan tidak sesuai', 'deskripsi' => 'Isi pesanan kurang satu item.', 'refund' => 5000,
            'bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasNoErrors();
        $complaint = Complaint::firstOrFail();
        $this->get(route('complaints.evidence', $complaint))->assertOk();

        $admin = $this->user('admin');
        $this->actingAs($admin)->postJson("/admin/api/pengaduan/{$complaint->code}/aksi", ['action' => 'Selesai', 'reason' => 'x x x'])->assertStatus(422);

        $this->actingAs($seller)->postJson("/seller/refund/{$complaint->code}", ['status' => 'Refund disetujui', 'alasan' => 'Maaf atas kekurangannya'])->assertOk();
        $this->assertSame('refund_disetujui', $complaint->fresh()->status);
        // mode manual: dana menunggu diproses payment gateway
        $this->assertSame('menunggu_proses', $complaint->fresh()->refund_status);
        $this->assertSame('menunggu_refund', $order->fresh()->payment_status);
    }

    public function test_admin_deactivates_customer_and_moderates(): void
    {
        $admin = $this->user('admin');
        $customer = $this->user();
        [, , $p] = $this->storeWithProduct();

        $this->actingAs($customer)->post("/menu/{$p->slug}/laporkan", ['reason' => 'Foto tidak sesuai'])->assertSessionHasNoErrors();
        $this->assertSame('dilaporkan', $p->fresh()->moderation_status);

        $this->actingAs($admin)->postJson("/admin/api/produk/P{$p->id}/aksi", ['action' => 'Disembunyikan', 'reason' => 'Melanggar ketentuan'])->assertOk();
        $this->get('/menu/'.$p->slug)->assertNotFound();

        $this->actingAs($admin)->postJson("/admin/api/pelanggan/C{$customer->id}/aksi", ['action' => 'Nonaktif', 'reason' => 'Spam'])->assertOk();
        $this->actingAs($admin)->postJson("/admin/api/pelanggan/C{$customer->id}/aksi", ['action' => 'Ditangguhkan', 'reason' => 'Aksi salah'])->assertStatus(422);
        $this->post('/logout');
        $this->post('/login', ['email' => $customer->email, 'password' => 'password123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $logs = $this->actingAs($admin)->getJson('/admin/api/aktivitas')->assertOk()->json('rows');
        $this->assertContains('Pelanggan: Nonaktif', array_column($logs, 'jenis'));
    }

    public function test_platform_review_shows_on_home_and_admin_can_hide(): void
    {
        $customer = $this->user();
        $this->actingAs($customer)->post('/ulasan-platform', ['rating' => 5, 'komentar' => 'Funfull mantap sekali'])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Funfull mantap sekali');

        $review = $customer->platformReview;
        $this->actingAs($this->user('admin'))->postJson("/admin/api/ulasan/U{$review->id}/aksi", ['action' => 'Disembunyikan', 'reason' => 'Tes moderasi'])->assertOk();
        $this->get('/')->assertDontSee('Funfull mantap sekali');
    }

    public function test_password_reset_flow(): void
    {
        $user = $this->user();
        $this->post('/lupa-password', ['email' => $user->email])->assertSessionHas('status');
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }
}
