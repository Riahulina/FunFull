# Funfull — Admin, Seller, Pelanggan terpisah

## Instalasi Windows (PowerShell)
Ekstrak ZIP ke folder baru. Jangan menimpa proyek lama sebelum membuat backup. Gunakan PHP 8.2.12 dan Composer. Jalankan dari folder Funfull:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan funfull:account admin
php artisan funfull:account seller
php artisan serve
```

Perintah pembuatan akun menanyakan nama, email dan password (minimal 8 karakter). Gunakan email berbeda untuk masing-masing role. Login di http://127.0.0.1:8000/login; akun akan diarahkan ke panel masing-masing. Pelanggan mendaftar di /registrasi. Keluar terlebih dahulu untuk mencoba akun berbeda. Akses lintas role menghasilkan HTTP 403. Pengunjung belum login diarahkan ke login ketika membuka panel.

ZIP menggunakan SQLite bawaan yang sebelumnya tidak berisi akun. Jika ingin menggunakan database proyek lama, cadangkan database dan salin konfigurasi database dari .env lama; jangan menimpa APP_KEY lama untuk database yang sudah dipakai. Jalankan migrate, bukan migrate:fresh. Tidak perlu npm untuk preview awal karena public/build tersedia. Untuk mengedit aset Vite, gunakan npm ci dan npm run dev (Node yang memenuhi kebutuhan Vite 8). CSS khusus panel tersedia di public/css/panel.css.

## Perubahan
- Layout Admin dan Seller terpisah, sidebar dengan menu khusus tiap role; tombol pindah portal dihapus.
- Dashboard Admin minimal sesuai referensi; ringkasan lama tetap bisa dibuka melalui Laporan & Analitik > Ringkasan Platform. Dashboard Seller mempertahankan grafik, KPI, daftar menu dan pesanan.
- Autentikasi session, registrasi pelanggan, logout POST dengan CSRF, middleware role, migrasi role/phone, serta command pembuatan akun admin/seller.
- Tampilan pelanggan tetap memakai layout app sendiri; katalog tetap publik. Form login kini memakai backend, bukan simulasi.
- Dependency yang ada di lock dipertahankan: Laravel 12.74.0, Tinker 2.11.1, PHPUnit 11.5.58. Model User disesuaikan dengan properti fillable/hidden Laravel 12.
- Data pesanan, toko, statistik dan sebagian aksi masih dummy sebagaimana sumber; belum ada sistem database bisnis atau isolasi data antar toko yang sesungguhnya. Fitur reset password juga belum tersedia.
- .env asli, backup composer lama, vendor, node_modules, hot file dan cache lokal tidak disertakan. Database SQLite tanpa pengguna dipertahankan dengan session/cache dikosongkan.

## Uji
`php artisan test` (termasuk PanelAccessTest). Pemeriksaan sintaks PHP dilakukan. Pengujian Laravel penuh pada lingkungan penyuntingan tidak dapat dijalankan karena ekstensi mbstring, DOM, XMLWriter dan SQLite tidak tersedia; jalankan pengujian pada XAMPP lokal dengan ekstensi yang diperlukan.
