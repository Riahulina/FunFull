<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Mengisi data kunjungan CONTOH supaya halaman Analitik Pengunjung tidak kosong saat demo / presentasi. */
class SeedDemoVisits extends Command
{
    protected $signature = 'funfull:demo-pengunjung {--hari=30 : Jumlah hari ke belakang} {--pengunjung=150 : Jumlah pengunjung contoh} {--hapus : Hapus semua data kunjungan dulu}';
    protected $description = 'Isi data kunjungan contoh untuk halaman Analitik Pengunjung (hanya untuk demo)';

    private const KEYWORDS = ['ramen', 'kopi', 'nasi goreng', 'ayam geprek', 'es teh', 'kue', 'burger', 'promo', 'pizza', 'boba', 'mie', 'sate'];
    private const HOUR_WEIGHT = [0 => 1, 1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 2, 6 => 4, 7 => 6, 8 => 6, 9 => 7, 10 => 9, 11 => 14, 12 => 16, 13 => 12, 14 => 8, 15 => 7, 16 => 8, 17 => 11, 18 => 15, 19 => 17, 20 => 14, 21 => 9, 22 => 5, 23 => 2];

    public function handle(): int
    {
        if ($this->option('hapus')) {
            DB::table('visit_logs')->delete();
            $this->info('Data kunjungan lama dihapus.');
        }

        $days = max(1, min(120, (int) $this->option('hari')));
        $count = max(10, min(2000, (int) $this->option('pengunjung')));
        $productIds = Product::published()->pluck('id')->all();
        $customerIds = User::where('role', 'customer')->pluck('id')->all();
        if (! $productIds) {
            $this->error('Belum ada menu. Jalankan seeder demo dulu (php artisan migrate:fresh --seed).');
            return self::FAILURE;
        }

        $hours = [];
        foreach (self::HOUR_WEIGHT as $h => $w) { $hours = array_merge($hours, array_fill(0, $w, $h)); }

        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $visitor = (string) Str::uuid();
            $userId = ($customerIds && mt_rand(1, 100) <= 38) ? $customerIds[array_rand($customerIds)] : null;
            $device = ['mobile', 'mobile', 'mobile', 'desktop', 'desktop', 'tablet'][array_rand(['a', 'b', 'c', 'd', 'e', 'f'])];
            $visitDays = mt_rand(1, 100) <= 30 ? mt_rand(2, 4) : 1;   // sebagian pengunjung kembali di hari lain

            for ($v = 0; $v < $visitDays; $v++) {
                $at = now()->subDays(mt_rand(0, $days - 1))->setTime($hours[array_rand($hours)], mt_rand(0, 59), mt_rand(0, 59));
                if ($at->isFuture()) $at = now()->subMinutes(mt_rand(1, 90));

                $log = function (string $type, ?string $page = null, array $extra = []) use (&$rows, $visitor, $userId, $device, &$at) {
                    $at = $at->copy()->addSeconds(mt_rand(8, 140));
                    if ($at->gt(now())) $at = now();   // jangan melewati jam sekarang
                    $rows[] = ['visitor_id' => $visitor, 'user_id' => $userId, 'type' => $type, 'page' => $page,
                        'path' => $extra['path'] ?? null, 'product_id' => $extra['product_id'] ?? null, 'keyword' => $extra['keyword'] ?? null,
                        'device' => $device, 'created_at' => $at->toDateTimeString()];
                };

                $log('view', 'Beranda', ['path' => '/']);
                if (mt_rand(1, 100) <= 75) {
                    $log('view', 'Katalog Menu', ['path' => '/katalog-menu']);
                    if (mt_rand(1, 100) <= 35) $log('search', 'Katalog Menu', ['keyword' => self::KEYWORDS[array_rand(self::KEYWORDS)]]);
                }
                if (mt_rand(1, 100) <= 18) $log('view', 'Promo', ['path' => '/promo']);

                // "populer": menu dengan id lebih kecil lebih sering dilihat
                $viewed = mt_rand(1, 100) <= 60 ? mt_rand(1, 4) : 0;
                $cart = false;
                for ($k = 0; $k < $viewed; $k++) {
                    $pid = $productIds[(int) (pow(mt_rand() / mt_getrandmax(), 2) * count($productIds))];
                    $log('view', 'Detail Menu', ['product_id' => $pid, 'path' => '/menu/demo']);
                    if (mt_rand(1, 100) <= 42) { $log('cart', 'Keranjang', ['product_id' => $pid]); $cart = true; }
                }
                if ($cart) {
                    $log('view', 'Keranjang', ['path' => '/keranjang']);
                    if (mt_rand(1, 100) <= 55) {
                        $log('view', 'Data Pemesanan', ['path' => '/data-pemesanan']);
                        $log('view', 'Pembayaran', ['path' => '/pembayaran']);
                        if (mt_rand(1, 100) <= 72) $log('order', 'Pembayaran');
                    }
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) DB::table('visit_logs')->insert($chunk);

        $this->info(count($rows).' kejadian kunjungan contoh dibuat ('.$count.' pengunjung, '.$days.' hari). Buka /admin/pengunjung.');
        return self::SUCCESS;
    }
}
