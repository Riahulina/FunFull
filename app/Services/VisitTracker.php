<?php

namespace App\Services;

use App\Models\VisitLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Pencatat aktivitas pengunjung. Dipanggil dari middleware TrackVisit dan TrackController.
 * Prinsip: tidak pernah mengganggu halaman (semua kegagalan ditelan), tidak menyimpan IP atau User-Agent mentah.
 */
class VisitTracker
{
    /** Hanya halaman publik/pelanggan yang dicatat: nama route => label. */
    public const PAGES = [
        'home' => 'Beranda',
        'catalog' => 'Katalog Menu',
        'menu.show' => 'Detail Menu',
        'promo' => 'Promo',
        'cart' => 'Keranjang',
        'checkout.details' => 'Data Pemesanan',
        'checkout.payment' => 'Pembayaran',
        'payments.show' => 'Tagihan',
        'orders.index' => 'Riwayat Pesanan',
        'orders.latest' => 'Lacak Pesanan',
        'orders.track' => 'Lacak Pesanan',
        'login' => 'Login',
        'registrasi' => 'Registrasi',
        'seller.register' => 'Daftar Seller',
        'profile' => 'Profil',
        'terms' => 'Syarat & Ketentuan',
        'privacy' => 'Kebijakan Privasi',
    ];

    public const PAGE_DETAIL = 'Detail Menu';
    public const PAGE_CHECKOUT = 'Data Pemesanan';

    /** Admin & Seller bukan "pengunjung": aktivitas mereka tidak dicatat. */
    public static function shouldTrack(Request $request): bool
    {
        $user = $request->user();
        if ($user && $user->role !== 'customer') return false;

        return ! preg_match('/bot|crawl|spider|slurp|preview|headless|facebookexternalhit|monitor|curl|wget/i', (string) $request->userAgent());
    }

    public static function device(?string $userAgent): string
    {
        $ua = strtolower((string) $userAgent);
        if (preg_match('/ipad|tablet|kindle|playbook|silk/', $ua) || (str_contains($ua, 'android') && ! str_contains($ua, 'mobile'))) return 'tablet';
        if (preg_match('/mobi|iphone|ipod|android|blackberry|opera mini|windows phone/', $ua)) return 'mobile';
        return 'desktop';
    }

    /** Kata kunci dirapikan supaya "Ramen  Pedas " dan "ramen pedas" dihitung sama. */
    public static function cleanKeyword(?string $keyword): ?string
    {
        $k = mb_strtolower(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $keyword))));
        return mb_strlen($k) >= 2 ? mb_substr($k, 0, 100) : null;
    }

    public function record(Request $request, string $type, array $data = []): void
    {
        $visitor = $request->attributes->get('visitor_id');
        if (! $visitor) return;

        VisitLog::create([
            'visitor_id' => $visitor,
            'user_id' => $request->user()?->id,
            'type' => $type,
            'page' => isset($data['page']) ? Str::limit($data['page'], 60, '') : null,
            'path' => '/'.ltrim(Str::limit($request->path(), 190, ''), '/'),
            'product_id' => $data['product_id'] ?? null,
            'keyword' => $data['keyword'] ?? null,
            'device' => self::device($request->userAgent()),
            'created_at' => now(),
        ]);
    }
}
