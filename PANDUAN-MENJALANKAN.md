# Cara Menjalankan Funfull di Laptop (Windows + Laragon)

ZIP ini sudah lengkap: `vendor`, `.env`, `artisan`, `composer.json`, dan `database/database.sqlite` yang sudah berisi data demo.

## 1. Ekstrak ke folder Laragon
- Ekstrak ke `C:\laragon\www\` sehingga hasilnya `C:\laragon\www\Funfull\artisan`.
  Pastikan tidak ada folder dobel seperti `Funfull\Funfull\artisan`.
- Jangan simpan di folder OneDrive (sering bikin error izin file).

## 2. Cek PHP & ekstensi (sekali saja)
Buka **Laragon → Terminal**, lalu:
```powershell
php -v
```
Harus **PHP 8.2 atau lebih baru**. Kalau masih 8.1/7.x: Laragon → menu → PHP → pilih versi 8.2+.

Aktifkan ekstensi (Laragon → menu → PHP → Extensions, centang): `pdo_sqlite`, `sqlite3`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`. Restart Laragon (Stop → Start All).

## 3. Masuk ke folder proyek
```powershell
cd C:\laragon\www\Funfull
```

## 4. Install / cek dependency
`vendor` sudah ada, tapi jalankan ini untuk memastikan cocok dengan PHP di laptopmu:
```powershell
composer install
```

## 5. Siapkan database
**Pilihan A — SQLite (paling cepat, sudah default di `.env`)**
```powershell
php artisan migrate:fresh --seed
```
(±20–60 detik. Perintah ini menghapus isi database lalu mengisi ulang data demo.)

**Pilihan B — MySQL Laragon**
1. Laragon → Database (HeidiSQL) → buat database baru `funfull`.
2. Ubah `.env`:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=funfull
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. `php artisan migrate:fresh --seed`

## 6. Persiapan akhir
```powershell
php artisan storage:link
php artisan optimize:clear
```
Kalau `storage:link` gagal ("A required privilege is not held"), buka Laragon/PowerShell **Run as Administrator** lalu ulangi.

## 7. Jalankan
Terminal 1:
```powershell
php artisan serve
```
Buka **http://127.0.0.1:8000**

Terminal 2 (untuk batal otomatis tagihan & email ringkasan harian):
```powershell
cd C:\laragon\www\Funfull
php artisan schedule:work
```

## 8. Akun untuk testing (password semua `password123`)
| Peran | Email |
| --- | --- |
| Super Admin | admin@funfull.test |
| Admin Moderator (tidak bisa kelola admin) | moderator@funfull.test |
| Seller | dita@funfull.test, bakery@funfull.test, seller4@funfull.test |
| Seller menunggu verifikasi | snack@funfull.test |
| Seller ditangguhkan | seller7@funfull.test |
| Pelanggan | alya@funfull.test, rizky@funfull.test |
| Pelanggan nonaktif | pelanggan45@funfull.test |

Voucher: `FUNFULL25` (semua toko, min Rp30.000), `CAKE20` (Sweet Bakery), `HEMAT6K` (Dita Kitchen, min Rp40.000).
Tips: pakai browser berbeda / jendela incognito untuk login sebagai pelanggan, seller, dan admin sekaligus.

## 9. Skenario testing
**Pelanggan (alya@funfull.test)**
1. Beranda → flash sale & ulasan platform tampil.
2. Katalog → filter kategori, cari menu, klik love (abu-abu → merah), filter "Favorit".
3. Tambah 2 menu dari toko berbeda → Keranjang → ubah jumlah.
4. Data Pemesanan → isi kode `FUNFULL25` → Pembayaran → pilih QRIS → Bayar.
5. Muncul halaman Tagihan (hitung mundur). Cek Riwayat & Lacak Pesanan.
6. Profil → ubah data, tulis ulasan Funfull, lihat notifikasi (ikon lonceng).

**Seller (dita@funfull.test)**
1. Pesanan Masuk → pesanan QRIS tadi berstatus "Menunggu bayar" → klik **Lunas** → **Terima** → **Siap** → **Selesaikan**.
2. Menu → tambah menu dengan upload foto, ubah ketersediaan.
3. Promo & Diskon → buat voucher & jadwalkan flash sale.
4. Refund & Pengaduan → putuskan refund, kirim pengaduan ke Admin.
5. Laporan → ganti periode, unduh CSV. Ulasan → balas ulasan.

**Pelanggan lagi** → pesanan yang sudah selesai → beri ulasan bintang & ajukan pengaduan dengan lampiran.

**Admin (admin@funfull.test)**
1. Manajemen Seller → filter "Menunggu" → setujui Snack Corner 99 → login snack@funfull.test, panel Seller sekarang terbuka.
2. Manajemen Pelanggan → nonaktifkan satu akun → akun itu tidak bisa login.
3. Moderasi Produk / Ulasan → sembunyikan, beri peringatan.
4. Master Kategori → nonaktifkan "Minuman" → menu minuman hilang dari katalog.
5. Promo Platform, Transaksi, Kelola Admin, Ringkasan, Laporan (CSV), Aktivitas Pengguna, Pengaturan Sistem.

**Lupa password**: halaman login → Lupa password → masukkan email → buka `storage\logs\laravel.log`, cari "reset-password", salin tautannya ke browser.

**Batal otomatis**: Admin → Pengaturan → isi batas waktu pembayaran `1` menit → buat pesanan QRIS → tunggu ±1–2 menit (Terminal 2 harus jalan) → pesanan otomatis dibatalkan.

**Email ringkasan harian**: `php artisan funfull:ringkasan-harian` lalu lihat `storage\logs\laravel.log`.

**Test otomatis**: `php artisan test` → harus 27 passed.

## 10. Kalau ada error
| Gejala | Solusi |
| --- | --- |
| `could not find driver` | Aktifkan `pdo_sqlite`/`pdo_mysql` (langkah 2), restart Laragon |
| `No application encryption key` | `php artisan key:generate` |
| `.env` tidak ada | `copy .env.example .env` lalu `php artisan key:generate` |
| 419 Page Expired | Muat ulang halaman / hapus cookie localhost, `php artisan optimize:clear` |
| Halaman error setelah update kode | `php artisan optimize:clear` |
| Foto upload tidak tampil | `php artisan storage:link` (Run as Administrator) |
| Foto contoh tidak tampil | Foto demo dari internet (Unsplash), pastikan online |
| "Too many attempts" saat login | Tunggu 1 menit atau `php artisan cache:clear` |
| `Vite manifest not found` | `npm install` lalu `npm run build` |
| Class tidak ditemukan | `composer dump-autoload` |
| Port 8000 dipakai | `php artisan serve --port=8080` |
