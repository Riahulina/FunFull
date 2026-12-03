<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Payments\MidtransGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Tes MidtransGateway tanpa database & tanpa memanggil Midtrans sungguhan (Http::fake). */
class MidtransGatewayTest extends TestCase
{
    private const KEY = 'SB-Mid-server-test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server_key' => self::KEY, 'services.midtrans.is_production' => false]);
    }

    /** Gateway yang tidak menyentuh DB: tagihan dicari dari array. */
    private function gateway(?Payment $known = null): MidtransGateway
    {
        return new class($known) extends MidtransGateway {
            public function __construct(private ?Payment $known) {}
            protected function findPayment(string $code): ?Payment
            {
                return $this->known?->code === $code ? $this->known : null;
            }
        };
    }

    private function payment(int $amount = 21000): Payment
    {
        $payment = new Payment(['code' => 'PAY-261202ABC123', 'method' => 'qris', 'amount' => $amount]);
        $order = new Order(['code' => 'ORD1', 'customer_phone' => '081234567890', 'discount' => 0, 'service_fee' => 1000, 'total' => 21000]);
        $order->id = 1;
        $order->setRelation('items', collect([(object) ['product_id' => 7, 'product_name' => 'Nasi Goreng', 'price' => 20000, 'qty' => 1]]));
        $payment->setRelation('orders', collect([$order]));
        $payment->setRelation('user', (object) ['name' => 'Alya', 'email' => 'alya@funfull.test']);
        $payment->expires_at = now()->addMinutes(60);
        return $payment;
    }

    private function signed(array $d): array
    {
        $d += ['order_id' => 'PAY-261202ABC123', 'status_code' => '200', 'gross_amount' => '21000.00', 'transaction_id' => 'trx-1'];
        $d['signature_key'] = hash('sha512', $d['order_id'] . $d['status_code'] . $d['gross_amount'] . self::KEY);
        return $d;
    }

    private function webhook(MidtransGateway $g, array $d): ?array
    {
        return $g->parseWebhook(Request::create('/pembayaran/webhook', 'POST', $d));
    }

    public function test_create_transaction_sends_snap_request_and_returns_link(): void
    {
        Http::fake(['app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-token', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token'], 201)]);

        $data = $this->gateway()->createTransaction($this->payment());

        $this->assertSame('snap-token', $data['payment_token']);
        $this->assertStringContainsString('redirection/snap-token', $data['payment_url']);
        Http::assertSent(function ($r) {
            $b = $r->data();
            $sum = collect($b['item_details'])->sum(fn($i) => $i['price'] * $i['quantity']);
            return $r->hasHeader('Authorization', 'Basic ' . base64_encode(self::KEY . ':'))
                && $b['transaction_details'] === ['order_id' => 'PAY-261202ABC123', 'gross_amount' => 21000]
                && $sum === 21000 // jumlah item harus sama dengan gross_amount
                && $b['enabled_payments'] === ['other_qris', 'gopay']
                && ($b['expiry']['duration'] ?? 0) >= 59;
        });
    }

    public function test_discount_becomes_negative_item_and_sum_still_matches(): void
    {
        Http::fake(['*' => Http::response(['token' => 't', 'redirect_url' => 'u'], 201)]);
        $p = $this->payment(16000);
        $o = $p->orders->first();
        $o->discount = 5000;
        $o->total = 16000;

        $this->gateway()->createTransaction($p);

        Http::assertSent(fn($r) => collect($r->data()['item_details'])->contains(fn($i) => $i['price'] === -5000)
            && collect($r->data()['item_details'])->sum(fn($i) => $i['price'] * $i['quantity']) === 16000);
    }

    public function test_create_transaction_failure_returns_empty_array(): void
    {
        Http::fake(['*' => Http::response(['error_messages' => ['x']], 401)]);
        $this->assertSame([], $this->gateway()->createTransaction($this->payment()));
    }

    public function test_webhook_valid_signature_maps_status(): void
    {
        $g = $this->gateway($this->payment());

        $this->assertSame('lunas', $this->webhook($g, $this->signed(['transaction_status' => 'settlement']))['status']);
        $this->assertSame('lunas', $this->webhook($g, $this->signed(['transaction_status' => 'capture', 'fraud_status' => 'accept']))['status']);
        $this->assertSame('menunggu', $this->webhook($g, $this->signed(['transaction_status' => 'capture', 'fraud_status' => 'challenge']))['status']);
        $this->assertSame('menunggu', $this->webhook($g, $this->signed(['transaction_status' => 'pending']))['status']);
        $this->assertSame('kedaluwarsa', $this->webhook($g, $this->signed(['transaction_status' => 'expire']))['status']);
        foreach (['deny', 'cancel', 'failure'] as $s) {
            $this->assertSame('gagal', $this->webhook($g, $this->signed(['transaction_status' => $s]))['status']);
        }

        $r = $this->webhook($g, $this->signed(['transaction_status' => 'settlement']));
        $this->assertSame('PAY-261202ABC123', $r['code']);
        $this->assertSame('trx-1', $r['provider_ref']);
    }

    public function test_webhook_rejects_bad_signature_and_wrong_amount(): void
    {
        $g = $this->gateway($this->payment());

        $bad = $this->signed(['transaction_status' => 'settlement']);
        $bad['signature_key'] = 'palsu';
        $this->assertNull($this->webhook($g, $bad));

        $tampered = $this->signed(['transaction_status' => 'settlement']);
        $tampered['gross_amount'] = '1000.00'; // diubah setelah ditandatangani
        $this->assertNull($this->webhook($g, $tampered));

        // signature benar tapi nominal tidak sama dengan tagihan kita
        $this->assertNull($this->webhook($g, $this->signed(['transaction_status' => 'settlement', 'gross_amount' => '1000.00'])));

        $this->assertNull($this->webhook($g, []));
    }

    public function test_check_status_maps_settlement_to_paid(): void
    {
        Http::fake(['api.sandbox.midtrans.com/v2/PAY-261202ABC123/status' => Http::response(['order_id' => 'PAY-261202ABC123', 'transaction_status' => 'settlement', 'transaction_id' => 'trx-1'])]);

        $this->assertSame('lunas', $this->gateway()->checkStatus($this->payment())['status']);
    }

    public function test_check_status_returns_null_when_transaction_not_found(): void
    {
        Http::fake(['*' => Http::response(['status_code' => '404'], 404)]);

        $this->assertNull($this->gateway()->checkStatus($this->payment()));
    }

    public function test_refund_success(): void
    {
        Http::fake(['api.sandbox.midtrans.com/v2/PAY-261202ABC123/refund' => Http::response(['status_code' => '200'])]);

        $this->assertTrue($this->gateway()->refund($this->payment(), 5000, 'Menu tidak sesuai', 'CMP-1'));
        Http::assertSent(fn($r) => str_ends_with($r->url(), '/refund') && $r['refund_key'] === 'CMP-1' && $r['amount'] === 5000);
    }

    public function test_refund_rejected_by_midtrans_returns_false(): void
    {
        Http::fake(['*' => Http::response(['status_code' => '412', 'status_message' => 'Transaction status cannot be updated'], 200)]);

        $this->assertFalse($this->gateway()->refund($this->payment(), 5000, 'x', 'CMP-2'));
    }
}
