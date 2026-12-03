<?php

namespace App\Console\Commands;

use App\Mail\DailySalesSummary;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Store;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class SendDailySalesSummary extends Command
{
    protected $signature = 'funfull:ringkasan-harian {--tanggal= : Tanggal laporan (Y-m-d), default hari ini} {--toko= : ID toko tertentu}';
    protected $description = 'Kirim email ringkasan penjualan harian ke Seller yang mengaktifkan preferensinya';

    public function handle(): int
    {
        $date = $this->option('tanggal') ? Carbon::parse($this->option('tanggal')) : today();
        $stores = Store::with('user')->where('status', 'aktif')
            ->when($this->option('toko'), fn ($q, $id) => $q->whereKey($id))
            ->get()->filter(fn (Store $s) => $s->pref('daily_email', true) && $s->user?->isActive());

        foreach ($stores as $store) {
            Mail::to($store->user->email)->send(new DailySalesSummary($store, self::summary($store, $date)));
        }
        $this->info('Ringkasan '.$date->toDateString().' dikirim ke '.$stores->count().' seller.');
        return self::SUCCESS;
    }

    public static function summary(Store $store, Carbon $date): array
    {
        $orders = Order::where('store_id', $store->id)->whereDate('created_at', $date)->get();
        $valid = $orders->where('status', '!=', 'dibatalkan');
        $top = OrderItem::join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.store_id', $store->id)->whereDate('orders.created_at', $date)->where('orders.status', '!=', 'dibatalkan')
            ->selectRaw('order_items.product_name, SUM(order_items.qty) qty')->groupBy('order_items.product_name')
            ->orderByDesc('qty')->limit(5)->get();

        return [
            'date' => $date,
            'orders' => $orders->count(),
            'completed' => $orders->where('status', 'selesai')->count(),
            'cancelled' => $orders->where('status', 'dibatalkan')->count(),
            'pending' => $orders->whereIn('status', ['menunggu', 'diproses', 'siap'])->count(),
            'revenue' => (int) $valid->sum('total'),
            'top' => $top,
        ];
    }
}
