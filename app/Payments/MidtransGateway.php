<?php

namespace App\Payments;

use App\Models\Payment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Integrasi Midtrans Snap untuk Funfull.
 *
 * Konfigurasi (.env): PAYMENT_DRIVER=midtrans, MIDTRANS_SERVER_KEY, MIDTRANS_CLIENT_KEY, MIDTRANS_IS_PRODUCTION.
 * Notification URL di dashboard Midtrans: https://domain-anda/pembayaran/webhook
 *
 * order_id yang dikirim ke Midtrans = payments.code (mis. PAY-261202ABC123).
 */
class MidtransGateway implements PaymentGateway
{
    /** Metode bayar Funfull → payment type Midtrans (membatasi pilihan di halaman Snap). */
    private const ENABLED_PAYMENTS = [
        'bca' => ['bca_va'],
        'bri' => ['bri_va'],
        'dana' => ['dana'],
        'shopeepay' => ['shopeepay'],
        'qris' => ['other_qris', 'gopay'],
    ];

    public function name(): string
    {
        return 'midtrans';
    }

    public function createTransaction(Payment $payment): array
    {
        $payment->loadMissing('orders.items', 'user');

        $body = [
            'transaction_details' => [
                'order_id' => $payment->code,
                'gross_amount' => (int) $payment->amount,
            ],
            'item_details' => $this->itemDetails($payment),
            // setelah bayar, pelanggan kembali ke halaman tagihan Funfull (bukan example.com bawaan Midtrans)
            'callbacks' => ['finish' => url('/tagihan/' . $payment->code)],
            'customer_details' => array_filter([
                'first_name' => Str::limit((string) $payment->user?->name, 50, ''),
                'email' => $payment->user?->email,
                'phone' => $payment->orders->first()?->customer_phone,
            ]),
        ];

        if ($methods = self::ENABLED_PAYMENTS[$payment->method] ?? null) {
            $body['enabled_payments'] = $methods;
        }

        if ($payment->expires_at) {
            $body['expiry'] = [
                'unit' => 'minute',
                'duration' => max(1, (int) ceil(now()->diffInSeconds($payment->expires_at, false) / 60)),
            ];
        }

        $res = $this->snap()->post('/snap/v1/transactions', $body);

        if (! $res->successful() || ! $res->json('token')) {
            Log::error('Midtrans: gagal membuat transaksi', ['payment' => $payment->code, 'status' => $res->status(), 'body' => $res->json()]);
            // payment tetap "menunggu" tanpa tautan; pelanggan bisa coba lagi / scheduler membatalkan bila lewat batas waktu
            return [];
        }

        return [
            'provider_ref' => $payment->code,
            'payment_url' => $res->json('redirect_url'),
            'payment_token' => $res->json('token'),
            'payload' => $res->json(),
        ];
    }

    public function parseWebhook(Request $request): ?array
    {
        $data = $request->all();
        $orderId = (string) ($data['order_id'] ?? '');
        $statusCode = (string) ($data['status_code'] ?? '');
        $gross = (string) ($data['gross_amount'] ?? '');
        $signature = (string) ($data['signature_key'] ?? '');

        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '' || $orderId === '' || $signature === '') {
            return null;
        }

        $expected = hash('sha512', $orderId . $statusCode . $gross . $serverKey);
        if (! hash_equals($expected, $signature)) {
            return null;
        }

        // Pastikan nominal dari Midtrans sama dengan tagihan kita
        $payment = $this->findPayment($orderId);
        if ($payment && (int) round((float) $gross) !== (int) $payment->amount) {
            Log::warning('Midtrans: nominal webhook tidak sama dengan tagihan', ['payment' => $orderId, 'gross' => $gross, 'amount' => $payment->amount]);
            return null;
        }

        return $this->format($data);
    }

    public function checkStatus(Payment $payment): ?array
    {
        $res = $this->api()->get('/v2/' . urlencode($payment->code) . '/status');

        // 404 = transaksi belum dibuat di Midtrans (pelanggan belum memilih metode bayar)
        if (! $res->successful() || ! $res->json('transaction_status')) {
            return null;
        }

        return $this->format($res->json());
    }

    public function refund(Payment $payment, int $amount, string $reason, string $reference): bool
    {
        $res = $this->api()->post('/v2/' . urlencode($payment->code) . '/refund', [
            'refund_key' => Str::limit($reference, 50, ''), // unik per refund → aman bila dipanggil ulang
            'amount' => $amount,
            'reason' => Str::limit($reason, 100, ''),
        ]);

        // Midtrans mengembalikan HTTP 200 dengan status_code "200" bila refund diterima.
        // Metode yang tidak mendukung refund langsung (mis. VA bank) → false → "Menunggu diproses" (dikembalikan manual).
        if ($res->successful() && (string) $res->json('status_code') === '200') {
            return true;
        }

        Log::warning('Midtrans: refund tidak berhasil', ['payment' => $payment->code, 'status' => $res->status(), 'body' => $res->json()]);
        return false;
    }

    // ------------------------------------------------------------------

    /** Pencarian tagihan; dipisah agar mudah diganti saat pengujian. */
    protected function findPayment(string $code): ?Payment
    {
        return Payment::where('code', $code)->first();
    }

    /** Petakan payload Midtrans (webhook / status API) ke format yang dipahami PaymentService. */
    private function format(array $data): array
    {
        $status = (string) ($data['transaction_status'] ?? '');
        $fraud = (string) ($data['fraud_status'] ?? '');

        $mapped = match (true) {
            $status === 'settlement' => 'lunas',
            $status === 'capture' => $fraud === 'accept' || $fraud === '' ? 'lunas' : 'menunggu', // challenge → tunggu review
            $status === 'expire' => 'kedaluwarsa',
            in_array($status, ['deny', 'cancel', 'failure'], true) => 'gagal',
            default => 'menunggu', // pending, refund, partial_refund, dll. tidak mengubah status tagihan
        };

        return [
            'code' => (string) ($data['order_id'] ?? ''),
            'status' => $mapped,
            'provider_ref' => $data['transaction_id'] ?? null,
            'payload' => $data,
        ];
    }

    /**
     * Rincian item untuk Snap. Jumlah semua item HARUS sama dengan gross_amount, jika tidak Midtrans menolak.
     * Diskon dikirim sebagai item bernilai negatif; biaya layanan sebagai item biasa.
     * Bila hasil hitung tidak cocok, jatuh ke satu baris per pesanan (total pesanan).
     */
    private function itemDetails(Payment $payment): array
    {
        $items = [];
        foreach ($payment->orders as $order) {
            foreach ($order->items as $i => $item) {
                $items[] = [
                    'id' => Str::limit('O' . $order->id . '-' . ($item->product_id ?? $i), 50, ''),
                    'name' => Str::limit((string) $item->product_name, 50, ''),
                    'price' => (int) $item->price,
                    'quantity' => (int) $item->qty,
                ];
            }
            if ((int) $order->discount > 0) {
                $items[] = ['id' => 'O' . $order->id . '-DISC', 'name' => 'Diskon #' . $order->code, 'price' => -(int) $order->discount, 'quantity' => 1];
            }
            if ((int) $order->service_fee > 0) {
                $items[] = ['id' => 'O' . $order->id . '-FEE', 'name' => 'Biaya layanan #' . $order->code, 'price' => (int) $order->service_fee, 'quantity' => 1];
            }
        }

        if ($items && $this->sum($items) === (int) $payment->amount) {
            return $items;
        }

        $fallback = $payment->orders->map(fn($o) => [
            'id' => 'O' . $o->id,
            'name' => Str::limit('Pesanan #' . $o->code, 50, ''),
            'price' => (int) $o->total,
            'quantity' => 1,
        ])->all();

        // Terakhir: satu baris untuk seluruh tagihan
        return $fallback && $this->sum($fallback) === (int) $payment->amount
            ? $fallback
            : [['id' => $payment->code, 'name' => 'Pembayaran ' . $payment->code, 'price' => (int) $payment->amount, 'quantity' => 1]];
    }

    private function sum(array $items): int
    {
        return (int) array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
    }

    private function baseUrl(string $type): string
    {
        $prod = (bool) config('services.midtrans.is_production');
        return match ($type) {
            'snap' => $prod ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com',
            default => $prod ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com',
        };
    }

    private function client(string $type): PendingRequest
    {
        return Http::baseUrl($this->baseUrl($type))
            ->withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()->asJson()->timeout(20)->retry(2, 300, throw: false);
    }

    private function snap(): PendingRequest
    {
        return $this->client('snap');
    }

    private function api(): PendingRequest
    {
        return $this->client('api');
    }
}
