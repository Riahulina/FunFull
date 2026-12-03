<?php

namespace App\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * Kontrak payment gateway Funfull.
 *
 * Yang perlu dibuat untuk integrasi (mis. Midtrans/Xendit):
 *   1. Kelas baru yang implements interface ini, contoh App\Payments\MidtransGateway.
 *   2. Daftarkan di config/services.php → 'payment.drivers' lalu set PAYMENT_DRIVER di .env.
 * Semua logika bisnis (ubah status pesanan, batalkan, restok, notifikasi, log) SUDAH ada di
 * App\Services\PaymentService — gateway cukup mengurus komunikasi dengan pihak ketiga.
 */
interface PaymentGateway
{
    /** Nama provider yang disimpan di payments.provider (contoh: "midtrans"). */
    public function name(): string;

    /**
     * Membuat transaksi di gateway. Kembalikan data yang mau disimpan ke tabel payments:
     * ['provider_ref' => ..., 'payment_url' => ..., 'payment_token' => ..., 'expires_at' => Carbon|null, 'payload' => [...]]
     * Kembalikan [] bila gateway tidak membuat transaksi (mode manual).
     */
    public function createTransaction(Payment $payment): array;

    /**
     * Membaca & MEMVERIFIKASI notifikasi webhook (cek signature/server key di sini).
     * Kembalikan null bila tidak valid. Bila valid:
     * ['code' => kode payments.code, 'status' => 'lunas'|'kedaluwarsa'|'gagal'|'menunggu', 'provider_ref' => ..., 'payload' => [...]]
     */
    public function parseWebhook(Request $request): ?array;

    /** Cek status langsung ke gateway (tombol "Cek status"). Format sama seperti parseWebhook, null bila tidak didukung. */
    public function checkStatus(Payment $payment): ?array;

    /**
     * Kembalikan dana ke pelanggan (refund pengaduan yang disetujui Seller, atau pesanan lunas yang ditolak toko).
     * $reference unik per refund (kode pengaduan / kode pesanan). true bila berhasil diajukan ke gateway.
     */
    public function refund(Payment $payment, int $amount, string $reason, string $reference): bool;
}
