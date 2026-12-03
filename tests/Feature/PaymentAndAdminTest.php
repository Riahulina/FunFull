<?php

namespace Tests\Feature;

use App\Mail\DailySalesSummary;
use App\Models\CatalogCategory;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Store;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Payments\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PaymentAndAdminTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'customer', array $attrs = []): User
    {
        $u = User::factory()->make(['password' => 'password123', 'phone' => '081234567890'] + $attrs);
        $u->role = $role;
        if ($role === 'admin') $u->admin_role = $attrs['admin_role'] ?? 'Super Admin';
        $u->save();
        return $u;
    }

    private function shop(int $price = 20000, int $stock = 10, array $prefs = []): array
    {
        $seller = $this->user('seller');
        $store = new Store(['name' => 'Dapur '.$seller->id, 'is_open' => true, 'notification_prefs' => $prefs]);
        $store->user_id = $seller->id;
        $store->status = 'aktif';
        $store->save();
        $store->ensureDefaultCategories();
        $p = new Product(['name' => 'Menu '.$seller->id, 'price' => $price, 'stock' => $stock, 'is_available' => true, 'category_id' => $store->categories()->first()->id]);
        $p->store_id = $store->id;
        $p->save();
        return [$seller, $store, $p];
    }

    private function buy(User $customer, Product $p, int $qty = 1, string $method = 'qris', array $extra = [])
    {
        $this->actingAs($customer)->postJson('/keranjang/items', ['product_id' => $p->id, 'qty' => $qty])->assertOk();
        $this->post('/data-pemesanan', ['nama_pemesan' => 'Budi', 'telepon_pemesan' => '081234567890', 'tipe_pemesan' => 'pickup'] + $extra)->assertRedirect('/pembayaran');
        return $this->post('/pembayaran', ['metode_pembayaran' => $method]);
    }

    public function test_online_payment_must_be_paid_before_seller_processes(): void
    {
        [$seller, , $p] = $this->shop();
        $customer = $this->user();
        $res = $this->buy($customer, $p);

        $payment = Payment::firstOrFail();
        $res->assertRedirect(route('payments.show', $payment));
        $this->assertSame('menunggu', $payment->status);
        $this->assertNotNull($payment->expires_at);
        $this->get(route('payments.show', $payment))->assertOk()->assertSee($payment->code);

        $order = Order::firstOrFail();
        $this->actingAs($seller)->post("/seller/pesanan/{$order->id}/status")->assertSessionHasErrors('order');
        $this->assertSame('menunggu', $order->fresh()->status);

        // konfirmasi manual (mode tanpa gateway)
        $this->post("/seller/pesanan/{$order->id}/lunas")->assertSessionHasNoErrors();
        $this->assertSame('lunas', $order->fresh()->payment_status);
        $this->assertSame('lunas', $payment->fresh()->status);
        $this->post("/seller/pesanan/{$order->id}/status");
        $this->assertSame('diproses', $order->fresh()->status);
    }

    public function test_unpaid_payment_expires_and_restocks(): void
    {
        [, , $p] = $this->shop(20000, 10);
        $this->buy($this->user(), $p, 3);
        $this->assertSame(7, $p->fresh()->stock);

        $this->travel(2)->hours();
        $this->artisan('funfull:kedaluwarsa-pembayaran')->assertSuccessful();

        $this->assertSame('kedaluwarsa', Payment::first()->status);
        $this->assertSame('dibatalkan', Order::first()->status);
        $this->assertSame(10, $p->fresh()->stock);
    }

    public function test_webhook_with_fake_gateway_marks_paid_and_auto_accepts_qris(): void
    {
        $this->post('/pembayaran/webhook', [])->assertStatus(501); // mode manual: belum dikonfigurasi

        app()->instance(PaymentGateway::class, new class implements PaymentGateway {
            public function name(): string { return 'fake'; }
            public function createTransaction(Payment $payment): array { return ['payment_url' => 'https://pay.test/'.$payment->code, 'provider_ref' => 'TRX-1']; }
            public function parseWebhook(Request $request): ?array
            {
                return $request->input('key') === 'rahasia' ? ['code' => $request->input('order_id'), 'status' => 'lunas', 'payload' => $request->all()] : null;
            }
            public function checkStatus(Payment $payment): ?array { return null; }
            public function refund(Payment $payment, int $amount, string $reason, string $reference): bool { return true; }
        });
        config(['services.payment.driver' => 'fake']);

        [, , $p] = $this->shop(20000, 10, ['auto_accept' => true]);
        $this->buy($this->user(), $p);
        $payment = Payment::firstOrFail();
        $this->assertSame('https://pay.test/'.$payment->code, $payment->payment_url);

        $this->post('/pembayaran/webhook', ['order_id' => $payment->code, 'key' => 'salah'])->assertStatus(403);
        $this->post('/pembayaran/webhook', ['order_id' => $payment->code, 'key' => 'rahasia'])->assertOk();

        $order = Order::first();
        $this->assertSame('lunas', $payment->fresh()->status);
        $this->assertSame('lunas', $order->payment_status);
        $this->assertSame('diproses', $order->status); // preferensi terima otomatis QRIS lunas
    }

    public function test_platform_voucher_split_across_stores(): void
    {
        [, , $a] = $this->shop(30000);
        [, , $b] = $this->shop(10000);
        $promo = new Promo(['title' => 'Platform', 'code' => 'FUN10', 'label' => 'Voucher Toko', 'type' => 'nominal', 'value' => 8000, 'min_order' => 30000, 'quota' => 10, 'starts_at' => today(), 'ends_at' => today()->addDay()]);
        $promo->store_id = null;
        $promo->is_active = true;
        $promo->save();

        $customer = $this->user();
        $this->actingAs($customer)->postJson('/keranjang/items', ['product_id' => $a->id, 'qty' => 1]);
        $this->buy($customer, $b, 1, 'cod', ['kode_promo' => 'fun10'])->assertRedirect('/riwayat-pesanan');

        $orders = Order::all();
        $this->assertSame(8000, (int) $orders->sum('discount'));
        $this->assertSame(6000, $orders->firstWhere('store_id', $a->store_id)->discount);
        $this->assertSame(1, $promo->fresh()->used);
        $this->assertSame('cod', Payment::first()->status);
    }

    public function test_seller_complaint_to_admin(): void
    {
        [$seller] = $this->shop();
        $this->actingAs($seller)->post('/seller/pengaduan', ['judul' => 'Kendala aplikasi', 'deskripsi' => 'Foto menu tidak tampil di katalog.'])->assertSessionHasNoErrors();
        $c = Complaint::firstOrFail();
        $this->assertSame('seller', $c->reporter_type);

        $rows = $this->actingAs($this->user('admin'))->getJson('/admin/api/pengaduan')->json('rows');
        $this->assertSame('Seller', $rows[0]['asal']);
        $this->postJson("/admin/api/pengaduan/{$c->code}/aksi", ['action' => 'Selesai', 'reason' => 'Sudah diperbaiki tim.'])->assertOk();
        $this->assertSame('Sudah diperbaiki tim.', $c->fresh()->admin_response);
        $this->actingAs($seller)->get('/seller/refund')->assertSee('Sudah diperbaiki tim.');
    }

    public function test_admin_master_category_controls_catalog(): void
    {
        [, , $p] = $this->shop();
        $admin = $this->user('admin');
        $slug = $p->category->slug;

        $this->actingAs($admin)->post('/admin/kategori', ['name' => 'Hidangan Utama', 'slug' => $slug, 'icon' => 'plate', 'tone' => 'orange'])->assertSessionHasNoErrors();
        $this->get('/katalog-menu')->assertSee('Hidangan Utama')->assertSee($p->name);

        $cat = CatalogCategory::firstOrFail();
        $this->patch("/admin/kategori/{$cat->id}/status")->assertRedirect();
        $this->get('/katalog-menu')->assertDontSee($p->name);
        $this->get('/admin/kategori')->assertOk()->assertSee('Nonaktif');
    }

    public function test_admin_pages_and_admin_management(): void
    {
        $super = $this->user('admin');
        foreach (['/admin/pesanan', '/admin/kategori', '/admin/promo', '/admin/pengguna/admin', '/admin/ringkasan'] as $url) {
            $this->actingAs($super)->get($url)->assertOk();
        }

        $this->post('/admin/promo', ['title' => 'Promo Akhir Tahun', 'code' => 'akhir26', 'label' => 'Voucher Toko', 'type' => 'persen', 'value' => 10, 'quota' => 100, 'starts_at' => today()->toDateString(), 'ends_at' => today()->addDays(5)->toDateString()])->assertSessionHasNoErrors();
        $this->assertNull(Promo::where('code', 'AKHIR26')->first()->store_id);
        $this->get('/promo')->assertSee('AKHIR26');

        $this->post('/admin/pengguna/admin', ['name' => 'Moderator', 'email' => 'mod@funfull.test', 'admin_role' => 'Moderator Konten', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertSessionHasNoErrors();
        $mod = User::where('email', 'mod@funfull.test')->firstOrFail();
        $this->assertSame('admin', $mod->role);

        // super admin terakhir tidak boleh diturunkan, moderator tidak boleh mengelola admin
        $this->put("/admin/pengguna/admin/{$super->id}", ['admin_role' => 'Moderator Konten'])->assertSessionHasErrors('admin');
        $this->actingAs($mod)->post('/admin/pengguna/admin', ['name' => 'X', 'email' => 'x@funfull.test', 'admin_role' => 'Super Admin', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertForbidden();
    }

    public function test_daily_summary_email_respects_preference(): void
    {
        Mail::fake();
        [, $on] = $this->shop(20000, 10, ['daily_email' => true]);
        [, $off] = $this->shop(20000, 10, ['daily_email' => false]);

        $this->artisan('funfull:ringkasan-harian')->assertSuccessful();
        Mail::assertSent(DailySalesSummary::class, fn ($m) => $m->store->is($on));
        Mail::assertNotSent(DailySalesSummary::class, fn ($m) => $m->store->is($off));
    }

    public function test_reset_password_uses_indonesian_notification(): void
    {
        Notification::fake();
        $user = $this->user();
        $this->post('/lupa-password', ['email' => $user->email]);
        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }
}
