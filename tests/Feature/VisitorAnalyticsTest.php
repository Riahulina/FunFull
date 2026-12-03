<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\VisitLog;
use App\Services\VisitorAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'customer'): User
    {
        $u = User::factory()->make(['password' => 'password123', 'phone' => '081234567890']);
        $u->role = $role;
        if ($role === 'admin') $u->admin_role = 'Super Admin';
        $u->save();
        return $u;
    }

    private function log(string $visitor, string $type, array $extra = [], $at = null): void
    {
        VisitLog::create(['visitor_id' => $visitor, 'type' => $type, 'device' => 'desktop', 'created_at' => $at ?? now()] + $extra);
    }

    public function test_public_page_view_is_recorded_for_guest(): void
    {
        $this->get('/katalog-menu')->assertOk();

        $log = VisitLog::firstOrFail();
        $this->assertSame('view', $log->type);
        $this->assertSame('Katalog Menu', $log->page);
        $this->assertNull($log->user_id);
        $this->assertNotEmpty($log->visitor_id);
    }

    public function test_search_link_and_beacon_record_clean_keyword(): void
    {
        $this->get('/katalog-menu?q=%20Ramen%20%20Pedas%20')->assertOk();
        $this->postJson('/track/search', ['keyword' => 'KOPI susu'])->assertNoContent();
        $this->postJson('/track/search', ['keyword' => 'x'])->assertNoContent(); // terlalu pendek

        $this->assertEqualsCanonicalizing(['ramen pedas', 'kopi susu'], VisitLog::where('type', 'search')->pluck('keyword')->all());
    }

    public function test_admin_and_seller_activity_is_not_tracked(): void
    {
        $this->actingAs($this->user('admin'))->get('/katalog-menu');
        $this->actingAs($this->user('seller'))->get('/katalog-menu');

        $this->assertSame(0, VisitLog::count());
    }

    public function test_bots_are_ignored(): void
    {
        $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/katalog-menu')->assertOk();
        $this->assertSame(0, VisitLog::count());
    }

    public function test_device_detection(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Mobile Safari')->get('/katalog-menu');
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64) Chrome/120')->get('/promo');

        $this->assertEqualsCanonicalizing(['mobile', 'desktop'], VisitLog::pluck('device')->all());
    }

    public function test_summary_numbers_and_funnel(): void
    {
        $member = $this->user();
        // A: lihat beranda + 2 detail menu, tambah keranjang, checkout, pesan (login). Kembali besok.
        $this->log('A', 'view', ['page' => 'Beranda', 'user_id' => $member->id]);
        $this->log('A', 'view', ['page' => 'Detail Menu']);
        $this->log('A', 'view', ['page' => 'Detail Menu']);
        $this->log('A', 'cart');
        $this->log('A', 'view', ['page' => 'Data Pemesanan']);
        $this->log('A', 'order');
        $this->log('A', 'view', ['page' => 'Beranda'], now()->subDay());
        // B: anonim, hanya beranda + cari
        $this->log('B', 'view', ['page' => 'Beranda']);
        $this->log('B', 'search', ['keyword' => 'ramen']);
        // C: anonim, beranda + keranjang saja
        $this->log('C', 'view', ['page' => 'Beranda']);
        $this->log('C', 'cart');
        // D: di luar periode "hari ini"
        $this->log('D', 'view', ['page' => 'Beranda'], now()->subDays(3));

        $s = app(VisitorAnalytics::class)->summary('1');

        $this->assertSame(3, $s['unique']);          // A, B, C (D di luar periode)
        $this->assertSame(3, $s['visits']);          // A, B, C masing-masing sekali hari ini
        $this->assertSame(6, $s['views']);           // A:4, B:1, C:1
        $this->assertSame(['login' => 1, 'anonim' => 2], $s['audience']);
        $this->assertSame('Beranda', $s['pages'][0]['label']);
        $this->assertSame(3, $s['pages'][0]['count']);
        $this->assertSame([['label' => 'ramen', 'count' => 1]], $s['keywords']);
        $this->assertSame([3, 1, 2, 1, 1], array_column($s['funnel'], 'count'));   // pengunjung, detail, keranjang, checkout, pesan
        $this->assertSame(33.3, $s['funnel'][3]['of_total']);                      // 1 dari 3 pengunjung sampai checkout

        // periode 7 hari: D ikut, dan kunjungan A kemarin terhitung terpisah
        $w = app(VisitorAnalytics::class)->summary('7');
        $this->assertSame(4, $w['unique']);
        $this->assertSame(5, $w['visits']);          // A(2 hari) + B + C + D
    }

    public function test_admin_page_is_only_for_admin(): void
    {
        $this->get('/admin/pengunjung')->assertRedirect('/login');
        // pelanggan ditolak (403 atau dialihkan, tergantung EnsureRole) dan tidak melihat halaman
        $res = $this->actingAs($this->user('customer'))->get('/admin/pengunjung');
        $this->assertContains($res->getStatusCode(), [302, 403]);
        $res->assertDontSee('Analitik Pengunjung');
    }

    public function test_admin_page_renders_with_and_without_data(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin/pengunjung')->assertOk()->assertSee('Analitik Pengunjung')->assertSee('Belum ada data kunjungan');

        $this->log('A', 'view', ['page' => 'Beranda']);
        $this->log('A', 'search', ['keyword' => 'ramen']);
        $this->actingAs($admin)->get('/admin/pengunjung?periode=30')->assertOk()->assertSee('Beranda')->assertSee('ramen')->assertDontSee('Belum ada data kunjungan');
        $this->actingAs($admin)->get('/admin/pengunjung?periode=abc')->assertOk(); // periode tidak valid → 7 hari
    }

    public function test_demo_command_needs_menu_then_fills_data(): void
    {
        $this->artisan('funfull:demo-pengunjung')->assertFailed();   // belum ada menu
        $this->assertSame(0, VisitLog::count());

        $seller = $this->user('seller');
        $store = new Store(['name' => 'Dapur Demo', 'is_open' => true]);
        $store->user_id = $seller->id;
        $store->status = 'aktif';
        $store->save();
        $store->ensureDefaultCategories();
        $p = new Product(['name' => 'Menu Demo', 'price' => 20000, 'stock' => 10, 'is_available' => true, 'category_id' => $store->categories()->first()->id]);
        $p->store_id = $store->id;
        $p->save();

        $this->artisan('funfull:demo-pengunjung', ['--hari' => 5, '--pengunjung' => 20])->assertSuccessful();

        $this->assertGreaterThan(20, VisitLog::count());
        $this->assertSame(20, VisitLog::distinct()->count('visitor_id'));
        $this->assertTrue(VisitLog::where('created_at', '<=', now())->count() === VisitLog::count()); // tidak ada waktu di masa depan

        $this->artisan('funfull:demo-pengunjung', ['--hapus' => true, '--pengunjung' => 10])->assertSuccessful();
        $this->assertSame(10, VisitLog::distinct()->count('visitor_id'));
    }
}
