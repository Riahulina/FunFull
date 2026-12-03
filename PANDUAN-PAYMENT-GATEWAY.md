# Serah Terima: Integrasi Payment Gateway Funfull

Backend pembayaran sudah lengkap **kecuali komunikasi ke penyedia gateway**. Yang perlu dikerjakan hanya satu kelas + konfigurasi.

## Alur yang sudah berjalan
1. Checkout → `CheckoutService::place()` membuat pesanan **per toko** + **satu `payments`** per checkout (`checkout_group`).
2. `PaymentService::start()` memanggil `PaymentGateway::createTransaction()` → hasil (`payment_url`, `payment_token`, `provider_ref`) disimpan ke tabel `payments`.
3. Pelanggan diarahkan ke `/tagihan/{payments.code}`: tombol **Bayar Sekarang** otomatis muncul bila `payment_url` terisi (atau `payment_token` ditampilkan, mis. nomor VA).
4. Gateway mengirim notifikasi ke **`POST /pembayaran/webhook`** (sudah dikecualikan dari CSRF) → `PaymentGateway::parseWebhook()` → `PaymentService::applyGatewayResult()`:
   - `lunas` → semua pesanan lunas, notifikasi ke Seller & pelanggan, **terima otomatis QRIS** bila Seller mengaktifkannya.
   - `kedaluwarsa` / `gagal` → pesanan dibatalkan, stok, kuota flash sale & voucher dikembalikan.
5. Tombol **Cek Status** di halaman tagihan memanggil `PaymentGateway::checkStatus()`.
6. Batas waktu bayar: `payments.expires_at` (default 60 menit, Admin › Pengaturan). Scheduler `funfull:kedaluwarsa-pembayaran` membatalkan otomatis.
7. Refund: Seller menyetujui pengaduan atau menolak pesanan yang sudah lunas → `PaymentService` memanggil `PaymentGateway::refund()`. Bila `true` → status *Dana sudah dikembalikan*; bila `false` → *Menunggu diproses*.

## Yang perlu dibuat
1. `app/Payments/MidtransGateway.php` (atau Xendit, dll) yang `implements App\Payments\PaymentGateway`:
   - `name()` → `'midtrans'`
   - `createTransaction(Payment $p)` → buat Snap/Charge memakai `$p->code` sebagai order_id dan `$p->amount` sebagai gross_amount (rincian item bisa diambil dari `$p->orders`), kembalikan `['payment_url' => ..., 'payment_token' => ..., 'provider_ref' => ..., 'expires_at' => ...]`.
   - `parseWebhook(Request $r)` → **verifikasi signature** (Midtrans: `sha512(order_id.status_code.gross_amount.server_key)`), petakan status: `settlement`/`capture` → `lunas`, `expire` → `kedaluwarsa`, `deny`/`cancel`/`failure` → `gagal`, `pending` → `menunggu`. Kembalikan `['code' => order_id, 'status' => ..., 'provider_ref' => transaction_id, 'payload' => $r->all()]`, atau `null` bila tidak valid.
   - `checkStatus(Payment $p)` → panggil API status, format sama dengan `parseWebhook`.
   - `refund(Payment $p, int $amount, string $reason, string $reference)` → panggil API refund, `true` bila berhasil.
2. Daftarkan di `config/services.php` → `'payment.drivers' => ['manual' => ..., 'midtrans' => App\Payments\MidtransGateway::class]`.
3. `.env`: `PAYMENT_DRIVER=midtrans` + kunci API. Set URL notifikasi di dashboard gateway ke `https://domain-anda/pembayaran/webhook`.

Setelah `PAYMENT_DRIVER` bukan `manual`, tombol **"Lunas" manual** di panel Seller otomatis hilang dan rutenya menolak akses (403).

## Di luar cakupan backend (ikut ke gateway)
- Pencairan dana (payout) ke rekening Seller — data rekening sudah tersimpan di `stores.bank_*` (tidak terlihat Admin).

## Pengujian
`tests/Feature/PaymentAndAdminTest::test_webhook_with_fake_gateway_marks_paid_and_auto_accepts_qris` berisi contoh gateway palsu yang bisa dijadikan acuan.
