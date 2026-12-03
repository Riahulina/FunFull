<?php

namespace App\Http\Controllers\Seller;

use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Activity;
use App\Support\Rupiah;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends SellerController
{
    public const PERIODS = ['hari-ini' => 'Hari Ini', '7-hari' => '7 Hari Terakhir', 'bulan-ini' => 'Bulan Ini'];

    public function index(Request $request)
    {
        $store = $this->shop($request);
        $period = array_key_exists($request->query('periode'), self::PERIODS) ? $request->query('periode') : '7-hari';
        [$from, $prevFrom, $prevTo] = $this->range($period);

        $base = Order::where('store_id', $store->id)->where('created_at', '>=', $from);
        $valid = (clone $base)->where('status', '!=', 'dibatalkan');
        $omzet = (clone $valid)->sum('total');
        $prevOmzet = Order::where('store_id', $store->id)->where('status', '!=', 'dibatalkan')->whereBetween('created_at', [$prevFrom, $prevTo])->sum('total');
        $all = (clone $base)->count();
        $success = (clone $base)->where('status', 'selesai')->count();
        $validCount = (clone $valid)->count();

        $methods = (clone $valid)->selectRaw('payment_method, COUNT(*) c')->groupBy('payment_method')->orderByDesc('c')->pluck('c', 'payment_method');
        $totalMethods = max(1, $methods->sum());
        $topMethod = $methods->keys()->first();

        $categories = OrderItem::join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.store_id', $store->id)->where('orders.status', '!=', 'dibatalkan')->where('orders.created_at', '>=', $from)
            ->selectRaw("COALESCE(order_items.category_name, 'Lainnya') nama, SUM(order_items.subtotal) omzet")
            ->groupBy('nama')->orderByDesc('omzet')->get();
        $catTotal = max(1, $categories->sum('omzet'));

        $days = $period === 'hari-ini' ? 7 : ($period === 'bulan-ini' ? max(7, (int) today()->day) : 7);
        $series = DashboardController::dailySeries($store->id, min($days, 31));

        return view('pages.seller.laporan', [
            'store' => $store,
            'period' => $period,
            'periodLabel' => self::PERIODS[$period],
            'omzet' => Rupiah::format($omzet),
            'omzetTrend' => $prevOmzet > 0 ? (($omzet >= $prevOmzet) ? '+' : '').number_format(($omzet - $prevOmzet) / $prevOmzet * 100, 1, ',', '.').'% vs periode sebelumnya' : 'Belum ada pembanding',
            'success' => $success,
            'successRate' => $all > 0 ? number_format($success / $all * 100, 1, ',', '.').'% tingkat selesai' : 'Belum ada pesanan',
            'aov' => Rupiah::format($validCount ? $omzet / $validCount : 0),
            'topMethod' => $topMethod ? (Order::PAYMENT_METHODS[$topMethod] ?? $topMethod).' ('.round($methods[$topMethod] / $totalMethods * 100).'%)' : '-',
            'methodNote' => $methods->slice(1, 2)->map(fn ($c, $m) => (Order::PAYMENT_METHODS[$m] ?? $m).' '.round($c / $totalMethods * 100).'%')->implode(' · ') ?: 'Belum ada data lain',
            'categories' => $categories->map(fn ($c) => ['nama' => $c->nama, 'omzet' => Rupiah::format($c->omzet), 'pct' => round($c->omzet / $catTotal * 100)]),
            'series' => $series,
            'transaksi' => (clone $base)->with('items')->latest()->limit(50)->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $store = $this->shop($request);
        $period = array_key_exists($request->query('periode'), self::PERIODS) ? $request->query('periode') : '7-hari';
        [$from] = $this->range($period);
        $orders = Order::where('store_id', $store->id)->where('created_at', '>=', $from)->with('items')->latest()->get();

        Activity::log('Ekspor laporan', $store->name, 'Laporan penjualan '.self::PERIODS[$period]);

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode', 'Tanggal', 'Pelanggan', 'Menu', 'Tipe', 'Metode Bayar', 'Status Bayar', 'Subtotal', 'Diskon', 'Biaya Layanan', 'Total', 'Status']);
            foreach ($orders as $o) {
                fputcsv($out, array_map([self::class, 'safe'], [
                    $o->code, $o->created_at->format('Y-m-d H:i'), $o->customer_name, $o->itemsSummary(), $o->typeLabel(),
                    Order::PAYMENT_METHODS[$o->payment_method] ?? $o->payment_method, $o->payment_status,
                    $o->subtotal, $o->discount, $o->service_fee, $o->total, $o->statusLabel(),
                ]));
            }
            fclose($out);
        }, 'laporan-'.$store->slug.'-'.$period.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Cegah CSV/formula injection di Excel. */
    public static function safe($v): string
    {
        $v = (string) $v;
        return preg_match('/^[=+\-@]/', $v) ? "'".$v : $v;
    }

    private function range(string $period): array
    {
        return match ($period) {
            'hari-ini' => [today(), today()->subDay(), today()->subSecond()],
            'bulan-ini' => [today()->startOfMonth(), today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
            default => [today()->subDays(6), today()->subDays(13), today()->subDays(7)->endOfDay()],
        };
    }
}
