<?php

namespace App\Services;

use App\Models\Product;
use App\Models\VisitLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Statistik pengunjung untuk halaman Admin "Analitik Pengunjung".
 *
 * Istilah:
 *  - Kunjungan        : satu pengunjung pada satu hari (pengunjung sama yang kembali besok dihitung 2 kunjungan).
 *  - Pengunjung unik  : jumlah visitor_id berbeda pada periode.
 *  - Page views       : jumlah halaman yang dibuka.
 */
class VisitorAnalytics
{
    public const PERIODS = ['1' => 'Hari ini', '7' => '7 hari', '30' => '30 hari', '90' => '90 hari'];

    public static function normalizePeriod(?string $period): string
    {
        return array_key_exists((string) $period, self::PERIODS) ? (string) $period : '7';
    }

    public static function startOf(string $period): Carbon
    {
        return now()->subDays((int) $period - 1)->startOfDay();
    }

    public function summary(string $period = '7'): array
    {
        $period = self::normalizePeriod($period);
        $from = self::startOf($period);
        $base = fn () => VisitLog::query()->where('created_at', '>=', $from);

        $unique = (int) $base()->distinct()->count('visitor_id');
        $views = (int) $base()->where('type', 'view')->count();

        // kunjungan = pasangan (pengunjung, hari) yang berbeda
        $dayCol = 'DATE(created_at)';
        $visits = (int) DB::query()->fromSub(
            $base()->selectRaw("visitor_id, {$dayCol} AS d")->groupBy('visitor_id', DB::raw($dayCol)),
            't'
        )->count();

        $loggedIn = (int) $base()->whereNotNull('user_id')->distinct()->count('visitor_id');
        $anonymous = max(0, $unique - $loggedIn);

        return [
            'period' => $period,
            'from' => $from,
            'visits' => $visits,
            'unique' => $unique,
            'views' => $views,
            'pages' => $this->topPages($base),
            'products' => $this->topProducts($base),
            'keywords' => $this->topKeywords($base),
            'daily' => $this->daily($base, $from),
            'hourly' => $this->hourly($base),
            'audience' => ['login' => $loggedIn, 'anonim' => $anonymous],
            'devices' => $this->devices($base),
            'funnel' => $this->funnel($base, $unique),
        ];
    }

    /** 3. Halaman paling sering dikunjungi. */
    private function topPages(\Closure $base): array
    {
        return $base()->where('type', 'view')->whereNotNull('page')
            ->selectRaw('page, COUNT(*) AS jumlah, COUNT(DISTINCT visitor_id) AS pengunjung')
            ->groupBy('page')->orderByDesc('jumlah')->orderBy('page')->limit(10)->get()
            ->map(fn ($r) => ['label' => $r->page, 'count' => (int) $r->jumlah, 'visitors' => (int) $r->pengunjung])->all();
    }

    /** 4. Menu paling sering dilihat (plus berapa kali dimasukkan keranjang). */
    private function topProducts(\Closure $base): array
    {
        $viewed = $base()->where('type', 'view')->whereNotNull('product_id')
            ->selectRaw('product_id, COUNT(*) AS jumlah')->groupBy('product_id')
            ->orderByDesc('jumlah')->orderBy('product_id')->limit(10)->get();
        if ($viewed->isEmpty()) return [];

        $ids = $viewed->pluck('product_id');
        $carts = $base()->where('type', 'cart')->whereIn('product_id', $ids)
            ->selectRaw('product_id, COUNT(*) AS jumlah')->groupBy('product_id')->pluck('jumlah', 'product_id');
        $products = Product::with('store:id,name')->whereIn('id', $ids)->get()->keyBy('id');

        return $viewed->map(fn ($r) => [
            'name' => $products[$r->product_id]->name ?? 'Menu dihapus',
            'store' => $products[$r->product_id]->store->name ?? '-',
            'views' => (int) $r->jumlah,
            'carts' => (int) ($carts[$r->product_id] ?? 0),
        ])->all();
    }

    /** 5. Kata kunci pencarian populer. */
    private function topKeywords(\Closure $base): array
    {
        return $base()->where('type', 'search')->whereNotNull('keyword')
            ->selectRaw('keyword, COUNT(*) AS jumlah')->groupBy('keyword')
            ->orderByDesc('jumlah')->orderBy('keyword')->limit(10)->get()
            ->map(fn ($r) => ['label' => $r->keyword, 'count' => (int) $r->jumlah])->all();
    }

    /** 6a. Aktivitas per hari. */
    private function daily(\Closure $base, Carbon $from): array
    {
        $rows = $base()->selectRaw("DATE(created_at) AS d, SUM(CASE WHEN type = 'view' THEN 1 ELSE 0 END) AS views, COUNT(DISTINCT visitor_id) AS visitors")
            ->groupBy(DB::raw('DATE(created_at)'))->get()->keyBy('d');

        $out = [];
        for ($day = $from->copy(); $day->lte(now()); $day->addDay()) {
            $key = $day->toDateString();
            $out[] = [
                'date' => $key,
                'label' => $day->translatedFormat('d M'),
                'views' => (int) ($rows[$key]->views ?? 0),
                'visitors' => (int) ($rows[$key]->visitors ?? 0),
            ];
        }
        return $out;
    }

    /** 6b. Aktivitas per jam (jam ramai). */
    private function hourly(\Closure $base): array
    {
        $hour = DB::getDriverName() === 'sqlite' ? "CAST(strftime('%H', created_at) AS INTEGER)" : 'HOUR(created_at)';
        $rows = $base()->where('type', 'view')->selectRaw("{$hour} AS h, COUNT(*) AS jumlah")->groupBy(DB::raw($hour))->pluck('jumlah', 'h');

        return collect(range(0, 23))->map(fn ($h) => ['hour' => $h, 'label' => sprintf('%02d', $h), 'count' => (int) ($rows[$h] ?? 0)])->all();
    }

    /** 8. Perangkat (jumlah pengunjung unik per jenis perangkat). */
    private function devices(\Closure $base): array
    {
        $rows = $base()->selectRaw('device, COUNT(DISTINCT visitor_id) AS jumlah')->groupBy('device')->pluck('jumlah', 'device');
        $labels = ['mobile' => 'Ponsel', 'desktop' => 'Komputer', 'tablet' => 'Tablet'];

        return collect($labels)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'count' => (int) ($rows[$key] ?? 0)])->values()->all();
    }

    /** 9. Corong: dari pengunjung sampai memesan. Setiap tahap = pengunjung unik yang mencapainya. */
    private function funnel(\Closure $base, int $unique): array
    {
        $count = fn ($q) => (int) $q->distinct()->count('visitor_id');

        $stages = [
            ['label' => 'Pengunjung', 'count' => $unique],
            ['label' => 'Membuka detail menu', 'count' => $count($base()->where('type', 'view')->where('page', VisitTracker::PAGE_DETAIL))],
            ['label' => 'Menambah ke keranjang', 'count' => $count($base()->where('type', 'cart'))],
            ['label' => 'Lanjut ke checkout', 'count' => $count($base()->where('type', 'view')->where('page', VisitTracker::PAGE_CHECKOUT))],
            ['label' => 'Pesanan dibuat', 'count' => $count($base()->where('type', 'order'))],
        ];

        foreach ($stages as $i => &$s) {
            $s['of_total'] = $unique > 0 ? round($s['count'] / $unique * 100, 1) : 0.0;
            $prev = $i > 0 ? $stages[$i - 1]['count'] : 0;
            $s['of_prev'] = $i > 0 && $prev > 0 ? round($s['count'] / $prev * 100, 1) : null;
        }
        unset($s);

        return $stages;
    }
}
