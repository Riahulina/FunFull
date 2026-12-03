<?php

namespace App\Http\Controllers\Seller;

use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Rupiah;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends SellerController
{
    public function index(Request $request)
    {
        $store = $this->shop($request);
        $orders = $store->orders();

        $today = (clone $orders)->whereDate('created_at', today());
        $yesterdayCount = (clone $orders)->whereDate('created_at', today()->subDay())->count();
        $todayCount = (clone $today)->count();
        $todayRevenue = (clone $today)->where('status', '!=', 'dibatalkan')->sum('total');
        $weekRevenue = (clone $orders)->where('status', '!=', 'dibatalkan')->where('created_at', '>=', today()->subDays(6))->sum('total');

        $trend = $yesterdayCount > 0
            ? (($todayCount - $yesterdayCount) >= 0 ? '+' : '').round(($todayCount - $yesterdayCount) / $yesterdayCount * 100).'% dari kemarin'
            : ($todayCount > 0 ? 'Pesanan pertama hari ini' : 'Belum ada pesanan hari ini');

        $chart = self::dailySeries($store->id, 7);

        $topMenus = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.store_id', $store->id)
            ->where('orders.status', '!=', 'dibatalkan')
            ->where('orders.created_at', '>=', today()->subDays(6))
            ->selectRaw('order_items.product_id, order_items.product_name, MAX(order_items.category_name) as category_name, MAX(order_items.image) as image, MAX(order_items.price) as price, SUM(order_items.qty) as terjual')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('terjual')->limit(4)->get();

        return view('pages.seller.dashboard', [
            'store' => $store,
            'todayCount' => $todayCount,
            'todayTrend' => $trend,
            'todayRevenue' => Rupiah::format($todayRevenue),
            'weekRevenue' => Rupiah::format($weekRevenue),
            'activeMenus' => $store->products()->where('is_available', true)->where('moderation_status', '!=', 'disembunyikan')->count(),
            'categoryCount' => $store->categories()->where('is_active', true)->count(),
            'processing' => (clone $orders)->whereIn('status', ['menunggu', 'diproses'])->count(),
            'chart' => $chart,
            'topMenus' => $topMenus,
            'recentOrders' => (clone $orders)->with('items')->latest()->limit(5)->get(),
            'warnings' => $store->warnings()->latest()->limit(3)->get(),
            'notifications' => $request->user()->userNotifications()->whereNull('read_at')->latest()->limit(5)->get(),
        ]);
    }

    /** Deret harian: jumlah pesanan & omzet (tanpa pesanan batal). */
    public static function dailySeries(int $storeId, int $days): array
    {
        $start = today()->subDays($days - 1);
        $rows = Order::where('store_id', $storeId)->where('status', '!=', 'dibatalkan')
            ->where('created_at', '>=', $start)->get(['created_at', 'total'])
            ->groupBy(fn ($o) => $o->created_at->toDateString());

        $names = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $labels = $values = $revenues = $details = [];
        for ($i = 0; $i < $days; $i++) {
            $d = $start->copy()->addDays($i);
            $set = $rows->get($d->toDateString(), collect());
            $labels[] = $days <= 7 ? $names[$d->dayOfWeek] : $d->format('d/m');
            $values[] = $set->count();
            $revenues[] = (int) $set->sum('total');
            $details[] = Rupiah::format($set->sum('total')).' · '.$set->count().' pesanan';
        }
        return compact('labels', 'values', 'revenues', 'details');
    }
}
