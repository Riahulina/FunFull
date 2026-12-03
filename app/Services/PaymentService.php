<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserNotification;
use App\Payments\PaymentGateway;
use App\Support\Activity;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seluruh logika bisnis pembayaran Funfull (tidak bergantung pada provider).
 * Provider (Midtrans/Xendit/...) cukup mengimplementasikan App\Payments\PaymentGateway.
 *
 * Status pesanan (orders.payment_status): belum_bayar | lunas | menunggu_refund | dikembalikan
 */
class PaymentService
{
    public function __construct(private PaymentGateway $gateway) {}

    public function gateway(): PaymentGateway { return $this->gateway; }

    public static function isManual(): bool { return config('services.payment.driver', 'manual') === 'manual'; }

    /** Batas waktu bayar (menit). 0 = tanpa batas. Bisa diubah Admin di Pengaturan Sistem. */
    public static function expireMinutes(): int
    {
        return max(0, (int) Setting::get('batas_bayar_menit', config('services.payment.expire_minutes', 60)));
    }

    /** Dipanggil CheckoutService setelah pesanan dibuat. */
    public function start(Collection $orders, User $user, string $method): Payment
    {
        $isCod = $method === 'cod';
        $minutes = self::expireMinutes();

        $payment = Payment::create([
            'code' => $this->newCode(),
            'checkout_group' => $orders->first()->checkout_group,
            'user_id' => $user->id,
            'method' => $method,
            'amount' => (int) $orders->sum('total'),
            'status' => $isCod ? 'cod' : 'menunggu',
            'provider' => $isCod ? null : $this->gateway->name(),
            'expires_at' => ! $isCod && $minutes > 0 ? now()->addMinutes($minutes) : null,
        ]);
        Order::whereIn('id', $orders->pluck('id'))->update(['payment_id' => $payment->id]);

        if (! $isCod) {
            $data = $this->gateway->createTransaction($payment);
            if ($data) {
                $payment->fill(array_intersect_key($data, array_flip(['provider_ref', 'payment_url', 'payment_token', 'expires_at', 'payload'])))->save();
            }
        }

        return $payment;
    }

    /** Hasil webhook / cek status dari gateway. */
    public function applyGatewayResult(array $result): ?Payment
    {
        $payment = Payment::where('code', $result['code'] ?? '')->first();
        if (! $payment) return null;

        $payment->forceFill(array_filter([
            'provider_ref' => $result['provider_ref'] ?? null,
            'payload' => $result['payload'] ?? null,
        ]))->save();

        match ($result['status'] ?? null) {
            'lunas' => $this->markPaid($payment),
            'kedaluwarsa', 'gagal' => $this->expire($payment, $result['status']),
            default => null,
        };

        return $payment->fresh();
    }

    /** Pembayaran diterima untuk seluruh checkout. */
    public function markPaid(Payment $payment, ?User $actor = null): void
    {
        if ($payment->status === 'lunas') return;

        $orders = DB::transaction(function () use ($payment) {
            $payment->forceFill(['status' => 'lunas', 'paid_at' => now()])->save();
            $orders = $payment->orders()->with('store')->where('status', '!=', 'dibatalkan')->get();
            foreach ($orders as $order) {
                $this->payOrder($order);
            }
            return $orders;
        });

        Activity::log('Pembayaran lunas', $payment->code, $payment->methodLabel().' · Rp'.number_format($payment->amount, 0, ',', '.'), $payment, $actor ?? $payment->user);
        UserNotification::send($payment->user_id, 'Pembayaran diterima', 'Pembayaran '.$payment->code.' berhasil. Pesanan diteruskan ke toko.', '/riwayat-pesanan');
        foreach ($orders as $order) {
            UserNotification::send($order->store->user_id, 'Pesanan #'.$order->code.' sudah dibayar', $order->status === 'diproses' ? 'Diterima otomatis, silakan siapkan pesanan.' : 'Silakan terima dan proses pesanan.', '/seller/pesanan');
        }
    }

    /**
     * Konfirmasi lunas manual oleh Seller untuk SATU pesanan (hanya mode manual / sebelum gateway aktif).
     * Bila semua pesanan dalam checkout sudah lunas, status payment ikut lunas.
     */
    public function markOrderPaidManually(Order $order, User $seller): void
    {
        DB::transaction(function () use ($order) {
            $this->payOrder($order->loadMissing('store'));
            $payment = $order->payment;
            if ($payment && $payment->isPending() && ! $payment->orders()->where('status', '!=', 'dibatalkan')->where('payment_status', 'belum_bayar')->exists()) {
                $payment->forceFill(['status' => 'lunas', 'paid_at' => now(), 'provider' => 'manual'])->save();
            }
        });
        Activity::log('Konfirmasi pembayaran', '#'.$order->code, 'Ditandai lunas manual oleh Seller', $order, $seller);
        UserNotification::send($order->user_id, 'Pembayaran #'.$order->code.' dikonfirmasi', 'Toko sudah mengonfirmasi pembayaranmu.', route('orders.track', $order));
    }

    /** Pembayaran kedaluwarsa / gagal: batalkan pesanan yang belum diproses & kembalikan stok. */
    public function expire(Payment $payment, string $status = 'kedaluwarsa'): void
    {
        if (! $payment->isPending()) return;

        $cancelled = DB::transaction(function () use ($payment, $status) {
            $payment->forceFill(['status' => $status])->save();
            $orders = $payment->orders()->with('items', 'store')->where('status', 'menunggu')->where('payment_status', 'belum_bayar')->get();
            foreach ($orders as $order) {
                $order->forceFill([
                    'status' => 'dibatalkan', 'cancelled_at' => now(),
                    'cancel_reason' => $status === 'gagal' ? 'Pembayaran gagal.' : 'Pembayaran tidak diterima sebelum batas waktu.',
                ])->save();
                app(CheckoutService::class)->restock($order);
            }
            return $orders;
        });

        Activity::log('Pembayaran '.$status, $payment->code, $cancelled->count().' pesanan dibatalkan otomatis', $payment, $payment->user);
        UserNotification::send($payment->user_id, 'Pembayaran '.$payment->code.' '.$status, 'Pesanan dibatalkan otomatis. Silakan pesan ulang.', '/riwayat-pesanan');
        foreach ($cancelled as $order) {
            UserNotification::send($order->store->user_id, 'Pesanan #'.$order->code.' dibatalkan', 'Pelanggan tidak menyelesaikan pembayaran.', '/seller/pesanan');
        }
    }

    /** Dijalankan scheduler setiap menit: kedaluwarsakan pembayaran yang lewat batas waktu. */
    public function expireOverdue(): int
    {
        $count = 0;
        Payment::where('status', 'menunggu')->whereNotNull('expires_at')->where('expires_at', '<', now())
            ->orderBy('id')->each(function (Payment $p) use (&$count) {
                $this->expire($p);
                $count++;
            });
        return $count;
    }

    /** Setelah pelanggan membatalkan pesanan: tutup payment bila semua pesanannya batal. */
    public function syncAfterCancel(Order $order): void
    {
        $payment = $order->payment;
        if ($payment && in_array($payment->status, ['menunggu', 'cod'], true) && ! $payment->orders()->where('status', '!=', 'dibatalkan')->exists()) {
            $payment->forceFill(['status' => 'dibatalkan'])->save();
        }
    }

    /** Refund pengaduan yang disetujui Seller. */
    public function refundComplaint(Complaint $complaint): void
    {
        $order = $complaint->order;
        if (! $order || $complaint->refund_amount <= 0) return;

        $ok = $order->payment && $order->payment_status === 'lunas' && $order->payment_method !== 'cod'
            && $this->gateway->refund($order->payment, $complaint->refund_amount, $complaint->title, $complaint->code);

        $complaint->forceFill(['refund_status' => $ok ? 'diproses' : 'menunggu_proses', 'refund_processed_at' => $ok ? now() : null])->save();
        $order->forceFill(['payment_status' => $ok ? 'dikembalikan' : 'menunggu_refund'])->save();
    }

    /** Pesanan yang sudah lunas lalu ditolak/dibatalkan toko → dana dikembalikan penuh. */
    public function refundOrder(Order $order, string $reason): void
    {
        if ($order->payment_status !== 'lunas' || $order->payment_method === 'cod') return;
        $ok = $order->payment && $this->gateway->refund($order->payment, $order->total, $reason, $order->code);
        $order->forceFill(['payment_status' => $ok ? 'dikembalikan' : 'menunggu_refund'])->save();
    }

    private function payOrder(Order $order): void
    {
        if ($order->payment_status === 'lunas') return;
        $order->forceFill(['payment_status' => 'lunas', 'paid_at' => now()]);

        // Preferensi Seller "Terima otomatis pesanan QRIS lunas"
        if ($order->status === 'menunggu' && $order->payment_method === 'qris' && $order->store?->pref('auto_accept')) {
            $order->forceFill(['status' => 'diproses', 'accepted_at' => now()]);
        }
        $order->save();
    }

    private function newCode(): string
    {
        do { $code = 'PAY-'.now()->format('ymd').strtoupper(Str::random(6)); } while (Payment::where('code', $code)->exists());
        return $code;
    }
}
