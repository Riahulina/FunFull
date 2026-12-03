# Funfull — Serah Terima Frontend Admin

Laravel 12 / PHP 8.2.12. Sembilan modul Admin telah disiapkan untuk integrasi backend. Seller ditambah halaman refund; halaman Seller lain dan pelanggan dipertahankan.

## Instalasi lokal (PowerShell)
Buka folder Funfull yang berisi artisan.

```powershell
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
php artisan migrate
php artisan funfull:account admin
php artisan serve
```
Jalankan key:generate hanya untuk instalasi baru. Default database SQLite. Buka /login lalu /admin. Build Vite bawaan disertakan; aset Admin dimuat langsung dari public.

## Berkas integrasi
- `public/js/admin-panel.js`: data awal, render modul, pencarian/filter/pagination, tindakan dan ekspor.
- `public/css/admin-panel.css`: gaya khusus Admin, termasuk tombol standar, primer dan tindakan berisiko.
- `resources/views/pages/admin/`: sembilan view aktif, atribut data-module menentukan halaman.
- `resources/views/components/dashboard/admin-sidebar.blade.php`: navigasi Admin.
- `routes/web.php`: rute yang sudah ada; middleware dan autentikasi tidak diubah.

## Kontrak integrasi yang perlu disepakati dengan backend
| Modul | Sumber data dan tindakan server yang diperlukan |
| --- | --- |
| Dashboard | Agregat akun, Seller aktif, produk publik, transaksi, deret waktu, aktivitas |
| Pelanggan | Daftar/detail, filter, perubahan status dengan alasan |
| Seller | Profil publik, kategori, status verifikasi (pantauan), penangguhan, peringatan |
| Produk | Katalog publik, laporan, visibilitas, peringatan Seller |
| Pengaduan | Daftar/detail, lampiran terotorisasi, status hanya baca untuk Admin; keputusan refund khusus Seller |
| Ulasan | Laporan, detail, moderasi visibilitas |
| Laporan | Agregat periode, kategori/toko populer, ekspor |
| Aktivitas | Audit server, termasuk login dan tindakan administratif |
| Pengaturan | Identitas, logo, kontak, kebijakan, profil Admin |

Data awal adalah fixture untuk pengembangan UI; perubahan hanya disimpan di sessionStorage, bukan database. Tidak ada API baru maupun refund nyata. Log lokal bukan audit login; audit harus berasal dari server. Foto contoh eksternal memerlukan internet. Bukti pengaduan saat ini berupa teks. Sebelum produksi, ganti fixture dan penyimpanan lokal dengan API terotorisasi, validasi server, perlindungan CSRF, pengelolaan unggahan, audit, dan penanganan loading/error. Jangan menyimpan data pribadi asli di fixture. Kebijakan platform harus diisi oleh pihak berwenang. Status perubahan lokal pada UI bukan bukti perubahan server.

Admin hanya menerima data yang diperlukan untuk pengawasan platform; jangan mengekspos HPP, bahan baku, resep, laba bersih, atau operasional internal Seller. Otorisasi wajib ditegakkan backend, bukan CSS/JavaScript.

## Pemeriksaan
Sintaks JavaScript dan PHP routing diperiksa; integritas ZIP dan perubahan file diverifikasi. Pengujian browser dan integrasi backend belum dilakukan.

## Refund Seller
`/seller/refund` menampilkan pengajuan toko sendiri. Persetujuan/penolakan memerlukan alasan dan status tampil pada Admin dalam sesi browser yang sama. Fixture Dita Kitchen adalah contoh, bukan data toko akun yang terautentikasi. Backend wajib mengganti fixture dengan API yang menyaring seller_id berdasarkan sesi server, memvalidasi status, nominal dan bukti, serta memproses pembayaran secara terpisah. Admin tidak memiliki tindakan keputusan refund atau verifikasi Seller pada UI ini. Tidak ada transfer dana.
