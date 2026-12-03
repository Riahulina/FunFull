<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use App\Support\Activity;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /** Diambil per request (bukan via constructor) agar gateway aktif selalu yang terbaru. */
    private function payments(): PaymentService
    {
        return app(PaymentService::class);
    }

    /** Halaman tagihan pelanggan setelah checkout (non-COD). */
    public function show(Request $request, Payment $payment)
    {
        abort_unless($payment->user_id === $request->user()->id, 404);

        // kedaluwarsakan langsung bila sudah lewat batas (tanpa menunggu scheduler)
        if ($payment->isPending() && $payment->expires_at && $payment->expires_at->isPast()) {
            $this->payments()->expire($payment);
            $payment->refresh();
        }

        $payment->load('orders.store', 'orders.items');
        return view('pages.tagihan', ['payment' => $payment, 'manual' => PaymentService::isManual()]);
    }

    /** Tombol "Cek status pembayaran" — menanyakan langsung ke gateway bila didukung. */
    public function check(Request $request, Payment $payment)
    {
        abort_unless($payment->user_id === $request->user()->id, 404);
        if ($payment->isPending() && ($result = $this->payments()->gateway()->checkStatus($payment))) {
            $this->payments()->applyGatewayResult(['code' => $payment->code] + $result);
        }
        $payment->refresh();
        return back()->with('status', 'Status pembayaran: '.$payment->statusLabel().'.');
    }

    /**
     * Notifikasi server-to-server dari payment gateway (dikecualikan dari CSRF di bootstrap/app.php).
     * Verifikasi signature dilakukan di PaymentGateway::parseWebhook().
     */
    public function webhook(Request $request)
    {
        $result = $this->payments()->gateway()->parseWebhook($request);
        if ($result === null) {
            return response()->json(['message' => PaymentService::isManual() ? 'Payment gateway belum dikonfigurasi.' : 'Notifikasi tidak valid.'], PaymentService::isManual() ? 501 : 403);
        }

        $payment = $this->payments()->applyGatewayResult($result);
        if (! $payment) {
            return response()->json(['message' => 'Pembayaran tidak ditemukan.'], 404);
        }
        Activity::log('Webhook pembayaran', $payment->code, 'Status: '.$payment->statusLabel(), $payment, $payment->user);

        return response()->json(['message' => 'OK', 'status' => $payment->status]);
    }
}
