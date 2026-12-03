<?php

namespace App\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * Mode sementara sebelum payment gateway terpasang (PAYMENT_DRIVER=manual).
 * Tidak ada transaksi online: pesanan non-COD dikonfirmasi lunas manual oleh Seller,
 * refund yang disetujui tercatat "menunggu diproses".
 */
class ManualGateway implements PaymentGateway
{
    public function name(): string { return 'manual'; }

    public function createTransaction(Payment $payment): array { return []; }

    public function parseWebhook(Request $request): ?array { return null; }

    public function checkStatus(Payment $payment): ?array { return null; }

    public function refund(Payment $payment, int $amount, string $reason, string $reference): bool { return false; }
}
