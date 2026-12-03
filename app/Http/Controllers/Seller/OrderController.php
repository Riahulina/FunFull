<?php

namespace App\Http\Controllers\Seller;

use App\Models\Order;
use App\Models\UserNotification;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use App\Support\Activity;
use Illuminate\Http\Request;

class OrderController extends SellerController
{
    public function index(Request $request)
    {
        $store = $this->shop($request);
        $orders = $store->orders()->with('items')->latest()->limit(300)->get();
        $counts = $orders->countBy('status');

        return view('pages.seller.pesanan', compact('orders', 'counts'));
    }

    /** Majukan status: menunggu → diproses → siap → selesai. */
    public function advance(Request $request, Order $order)
    {
        $this->own($request, $order);
        $next = Order::NEXT[$order->status] ?? null;
        if (! $next) {
            return back()->withErrors(['order' => 'Status pesanan ini tidak dapat diubah lagi.']);
        }
        if ($order->awaitingPayment()) {
            return back()->withErrors(['order' => 'Pesanan #'.$order->code.' belum dibayar pelanggan. Tunggu pembayaran lunas sebelum diproses.']);
        }

        $stamp = ['diproses' => 'accepted_at', 'siap' => 'ready_at', 'selesai' => 'completed_at'][$next];
        $order->forceFill(['status' => $next, $stamp => now()]);
        if ($next === 'selesai' && $order->payment_method === 'cod' && $order->payment_status !== 'lunas') {
            $order->forceFill(['payment_status' => 'lunas', 'paid_at' => now()]);
        }
        $order->save();

        $label = $order->statusLabel();
        Activity::log('Ubah status pesanan', '#'.$order->code, 'Menjadi '.$label, $order);
        UserNotification::send($order->user_id, 'Pesanan #'.$order->code.' '.strtolower($label), $next === 'selesai' ? 'Pesanan selesai. Yuk beri ulasan!' : 'Status pesananmu diperbarui oleh '.$order->store->name.'.', route('orders.track', $order));

        return $this->done($request, 'Pesanan '.$order->code.' diubah menjadi "'.$label.'"', ['status' => $next, 'label' => $label, 'tone' => $order->statusTone()]);
    }

    public function reject(Request $request, Order $order, CheckoutService $checkout, PaymentService $payments)
    {
        $this->own($request, $order);
        $data = $request->validate(['alasan' => 'required|string|max:255']);
        if (! in_array($order->status, ['menunggu', 'diproses'], true)) {
            return back()->withErrors(['order' => 'Pesanan yang sudah siap/selesai tidak dapat dibatalkan.']);
        }
        $order->load('items');
        $order->forceFill(['status' => 'dibatalkan', 'cancelled_at' => now(), 'cancel_reason' => 'Dibatalkan toko: '.$data['alasan']])->save();
        $checkout->restock($order);
        $payments->refundOrder($order, 'Pesanan dibatalkan toko: '.$data['alasan']);
        $payments->syncAfterCancel($order);

        Activity::log('Tolak pesanan', '#'.$order->code, $data['alasan'], $order);
        UserNotification::send($order->user_id, 'Pesanan #'.$order->code.' dibatalkan toko', $data['alasan'], route('orders.track', $order));

        return back()->with('status', 'Pesanan '.$order->code.' dibatalkan.');
    }

    /**
     * Konfirmasi lunas manual — HANYA aktif saat PAYMENT_DRIVER=manual.
     * Setelah gateway terpasang, status lunas datang otomatis dari webhook.
     */
    public function markPaid(Request $request, Order $order, PaymentService $payments)
    {
        $this->own($request, $order);
        abort_unless(PaymentService::isManual(), 403, 'Konfirmasi manual nonaktif: pembayaran diverifikasi payment gateway.');
        if ($order->status === 'dibatalkan' || $order->payment_status !== 'belum_bayar') {
            return back()->withErrors(['order' => 'Pembayaran pesanan ini tidak dapat dikonfirmasi.']);
        }
        $payments->markOrderPaidManually($order, $request->user());

        return back()->with('status', 'Pembayaran '.$order->code.' ditandai lunas.');
    }
}
