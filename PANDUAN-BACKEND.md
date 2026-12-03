# Funfull — Backend (semua fitur kecuali integrasi payment gateway)

## Pasang (PowerShell, dari folder Funfull)
```powershell
composer install
php artisan migrate:fresh --seed   # HAPUS data lama, isi data demo (± 20 detik)
php artisan storage:link           # foto menu/logo hasil upload
php artisan cache:clear            # wajib setelah update kode (cache kategori & pengaturan)
php artisan serve
php artisan schedule:work          # terminal kedua: batal otomatis tagihan + email ringkasan harian
```
Pakai `php artisan migrate` (tanpa fresh/seed) bila ingin mempertahankan data lama.
Sudah diuji di **SQLite** dan **MySQL/MariaDB** (mode strict Laravel). Untuk MySQL di Laragon: buat database `funfull`, isi `DB_CONNECTION=mysql`, `DB_DATABASE=funfull`, `DB_USERNAME=root`, `DB_PASSWORD=` di `.env`.

### Akun demo (password semua `password123`)
| Peran | Email |
| --- | --- |
| Super Admin | admin@funfull.test |
| Admin lain | moderator@ (Moderator Konten), operasional@, keuangan@, taufik@ (nonaktif) — semua @funfull.test |
| Seller aktif | dita@, bakery@, drink@, seller1–6@funfull.test |
| Seller menunggu verifikasi | snack@, seller8@funfull.test |
| Seller ditangguhkan | seller7@funfull.test |
| Pelanggan | alya@, rizky@, nadia@, pelanggan1–45@funfull.test (2 terakhir nonaktif) |

Data demo: 12 toko, 56 menu, 420 pesanan + 420 pembayaran (30 hari), ±400 ulasan, 16 ulasan platform, ±25 pengaduan (termasuk dari seller), 11 flash sale, 9 voucher toko + 3 voucher platform, 4 master kategori, ±100 favorit, ±290 log aktivitas.
Voucher demo: `FUNFULL25` (platform, min Rp30.000), `CAKE20` (Sweet Bakery), `HEMAT6K` (Dita Kitchen).

## Fitur
**Pelanggan** — registrasi/login/lupa password (email bahasa Indonesia), profil, katalog dari DB (kategori mengikuti Master Kategori), detail menu + ulasan + lapor menu, favorit (love abu-abu ↔ merah di katalog, promo, detail; filter Favorit), keranjang session, checkout per toko + voucher toko/platform, tagihan pembayaran (`/tagihan/{kode}`) dengan hitung mundur, lacak & batal pesanan, ulasan menu, pengaduan + refund + lampiran privat, ulasan platform, notifikasi, halaman Syarat & Ketentuan / Kebijakan Privasi.

**Seller** — pendaftaran (`/daftar-seller`) + verifikasi Admin; dashboard; pesanan (non-COD baru bisa diproses setelah lunas; terima → siap → selesai; tolak; cetak struk); refund pelanggan + **pengaduan ke Admin**; menu (upload foto), kategori (saran nama dari master), promo & **flash sale**, laporan + CSV, ulasan (balas/laporkan), pengaturan toko/rekening/notifikasi. Preferensi berfungsi: **suara notifikasi** (cek tiap 30 detik), **terima otomatis QRIS lunas**, **email ringkasan harian** (21.00).

**Admin** — dashboard, pelanggan, seller (setujui/tolak/tangguhkan/peringatan), **Transaksi** (pantau semua pesanan), moderasi produk, **Master Kategori**, **Promo Platform** (voucher lintas toko, potongan dibagi proporsional per toko), pengaduan (refund diputuskan Seller; pengaduan non-refund & dari Seller ditanggapi Admin), moderasi ulasan menu + platform, laporan + CSV + **Ringkasan Platform**, **aktivitas pengguna**, **Kelola Admin** (hanya Super Admin; minimal 1 Super Admin aktif), pengaturan (logo, biaya layanan, batas waktu bayar, media sosial, kebijakan).

## Pembayaran (siap dihubungkan ke gateway)
Lihat **PANDUAN-PAYMENT-GATEWAY.md**. Ringkasnya: semua logika bisnis sudah ada di `App\Services\PaymentService`; yang tersisa hanya membuat satu kelas gateway (mis. Midtrans) yang mengimplementasikan `App\Payments\PaymentGateway`.

## Perintah
| Perintah | Fungsi |
| --- | --- |
| `php artisan funfull:account admin` / `seller` | Buat akun lewat terminal |
| `php artisan funfull:kedaluwarsa-pembayaran` | Batalkan tagihan yang lewat batas waktu (scheduler tiap menit) |
| `php artisan funfull:ringkasan-harian [--tanggal=2026-12-01]` | Kirim email ringkasan ke Seller (scheduler 21.00) |
| `php artisan test` | 27 test |

Email: `MAIL_MAILER=log` → email ditulis ke `storage/logs/laravel.log`. Isi SMTP di `.env` untuk email sungguhan (contoh Gmail ada di `.env.example`).
