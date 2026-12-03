<x-mail::message>
# Halo, {{ $store->owner_name ?: $store->name }}!

Berikut ringkasan penjualan **{{ $store->name }}** pada **{{ $summary['date']->translatedFormat('l, d F Y') }}**.

<x-mail::table>
| Ringkasan | Jumlah |
| :-- | --: |
| Total pesanan | {{ $summary['orders'] }} |
| Selesai | {{ $summary['completed'] }} |
| Masih berjalan | {{ $summary['pending'] }} |
| Dibatalkan | {{ $summary['cancelled'] }} |
| **Omzet** | **Rp{{ number_format($summary['revenue'], 0, ',', '.') }}** |
</x-mail::table>

@if ($summary['top']->isNotEmpty())
**Menu terlaris hari ini**

@foreach ($summary['top'] as $row)
- {{ $row->product_name }} — {{ $row->qty }} porsi
@endforeach
@else
Belum ada penjualan hari ini. Coba buat flash sale untuk menarik pembeli!
@endif

<x-mail::button :url="url('/seller/laporan')">
Buka Laporan Lengkap
</x-mail::button>

Email ini dikirim karena preferensi "Ringkasan penjualan harian via email" aktif di Pengaturan toko.

Salam,<br>
Tim {{ \App\Models\Setting::get('nama', 'Funfull') }}
</x-mail::message>
