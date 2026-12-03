@extends('layouts.admin')

@section('title', 'Ringkasan Admin - Funfull')
@section('page_title', 'Ringkasan Admin')
@section('page_subtitle', 'Pusat kendali seluruh aktivitas pengguna, toko, pesanan, dan transaksi Funfull')

@section('content')
@php
    // Data dari Admin\AdminPageController@summary
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
@endphp

{{-- WELCOME BANNER --}}
<x-dashboard.welcome-banner
    eyebrow="Admin Control Center"
    title="Selamat Datang, Admin!"
    subtitle="Seluruh aktivitas sistem Funfull, termasuk pengguna, toko, pesanan, dan transaksi"
>
    <a href="/admin/pengguna/seller" class="ds-btn ds-btn-green">Verifikasi Toko ({{ $stats['pending'] }})</a>
    <a href="/admin/laporan" class="ds-btn ds-btn-outline">Laporan Platform</a>
</x-dashboard.welcome-banner>

{{-- 4 KPI PLATFORM --}}
<section class="ds-stats" aria-label="Statistik Platform">
    <x-dashboard.stat-card :value="number_format($stats['users'], 0, ',', '.')" label="Total Pengguna" :trend="'+'.$stats['newUsers'].' pengguna baru (7 hari)'" tone="green">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card :value="$stats['stores']" label="Seller (Toko) Terdaftar" :trend="$stats['pending'].' menunggu verifikasi'" trendTone="warn" tone="orange">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card :value="number_format($stats['monthOrders'], 0, ',', '.')" label="Pesanan Bulan Ini" :trend="$stats['orderTrend']" tone="blue">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card :value="$stats['gmv']" label="Total Transaksi (GMV) Bulan Ini" :trend="$stats['products'].' produk tayang'" tone="yellow">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
        </svg>
    </x-dashboard.stat-card>
</section>

{{-- TREN TRANSAKSI & VERIFIKASI TOKO --}}
<section class="ds-grid-2">
    <x-dashboard.sales-chart
        id="adminPlatformChart"
        title="Tren Transaksi Platform"
        subtitle="7 Hari Terakhir (Ribu Rp)"
        :labels="$chart['labels']"
        :values="$chart['values']"
        :details="$chart['details']"
    >
        <a href="/admin/laporan" class="ds-btn ds-btn-outline ds-btn-sm">Analitik Detail</a>
    </x-dashboard.sales-chart>

    <div class="ds-card">
        <div class="ds-card-head">
            <div>
                <h3 class="ds-card-title">Menunggu Verifikasi Seller</h3>
                <p class="ds-card-sub">Pengajuan toko baru untuk ditinjau</p>
            </div>
            <a href="/admin/pengguna/seller" class="ds-btn ds-btn-outline ds-btn-sm">Lihat Semua</a>
        </div>

        <div class="ds-rank-list">
            @forelse ($pendingStores as $toko)
                <div class="ds-rank-item">
                    <div class="ds-ava">{{ strtoupper(mb_substr($toko->name, 0, 2)) }}</div>
                    <div class="ds-rank-info">
                        <strong>{{ $toko->name }}</strong>
                        <small>{{ $toko->owner_name }} · {{ $toko->main_category }} · {{ $toko->created_at->diffForHumans() }}</small>
                    </div>
                    <button type="button" class="ds-btn ds-btn-green ds-btn-sm" onclick="approveStore(this, 'S{{ $toko->id }}', @json($toko->name))">Setujui</button>
                </div>
            @empty
                <p class="ds-card-sub">Tidak ada toko yang menunggu verifikasi.</p>
            @endforelse
        </div>
    </div>
</section>

{{-- TOP SELLERS & PESANAN TERBARU --}}
<section class="ds-grid-equal">
    <div class="ds-card">
        <div class="ds-card-head">
            <div>
                <h3 class="ds-card-title">Performa Toko Teratas</h3>
                <p class="ds-card-sub">Seller dengan omzet tertinggi bulan ini</p>
            </div>
        </div>

        <div class="ds-rank-list">
            @forelse ($topSellers as $idx => $s)
                <div class="ds-rank-item">
                    <span class="ds-rank-num">{{ $idx + 1 }}</span>
                    <div class="ds-rank-info">
                        <strong>{{ $s->store?->name }}</strong>
                        <small>{{ $s->store?->main_category }} · {{ $s->c }} pesanan</small>
                    </div>
                    <span class="ds-price">{{ $rp($s->omzet) }}</span>
                </div>
            @empty
                <p class="ds-card-sub">Belum ada transaksi bulan ini.</p>
            @endforelse
        </div>
    </div>

    <div class="ds-card">
        <div class="ds-card-head">
            <div>
                <h3 class="ds-card-title">Pesanan Terbaru Lintas Toko</h3>
                <p class="ds-card-sub">Monitoring transaksi berjalan di seluruh mitra</p>
            </div>
            <a href="/admin/pesanan" class="ds-btn ds-btn-yellow ds-btn-sm">Semua Transaksi</a>
        </div>

        <div class="ds-table-wrap">
            <table class="ds-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Toko</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($latestOrders as $p)
                        <tr>
                            <td>
                                <p class="ds-cell-title">#{{ $p->code }}</p>
                                <p class="ds-cell-sub">{{ $p->customer_name }}</p>
                            </td>
                            <td>
                                <p class="ds-cell-title" style="font-weight:600;">{{ $p->store?->name }}</p>
                                <p class="ds-cell-sub">{{ \App\Models\Order::PAYMENT_METHODS[$p->payment_method] ?? $p->payment_method }}</p>
                            </td>
                            <td class="ds-price">{{ $rp($p->total) }}</td>
                            <td><span class="ds-pill is-{{ $p->statusTone() }}">{{ $p->statusLabel() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    function approveStore(btn, id, name) {
        const reason = prompt('Catatan persetujuan untuk ' + name + ':', 'Data toko lengkap dan valid.');
        if (!reason) return;
        btn.disabled = true;
        ff.request('/admin/api/seller/' + id + '/aksi', { method: 'POST', body: { action: 'Aktif', reason: reason } })
            .then(function (res) { btn.closest('.ds-rank-item').remove(); funfullToast('Toko ' + name + ' disetujui!'); })
            .catch(function (err) { btn.disabled = false; funfullToast(err.message); });
    }
</script>
@endpush
