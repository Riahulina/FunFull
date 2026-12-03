@extends('layouts.seller')

@section('title', 'Laporan Penjualan - Seller Funfull')
@section('page_title', 'Laporan Penjualan')
@section('page_subtitle', 'Analisis omzet, jumlah pesanan, dan riwayat transaksi toko')

@section('content')
@php
    // Data dari Seller\ReportController@index (periode: ?periode=hari-ini|7-hari|bulan-ini)
    $periods = \App\Http\Controllers\Seller\ReportController::PERIODS;
@endphp

<div class="ds-toolbar">
    <div class="ds-tabs" role="tablist">
        @foreach ($periods as $key => $label)
            <a href="?periode={{ $key }}" class="ds-tab {{ $period === $key ? 'is-active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    <a href="{{ route('seller.report.export', ['periode' => $period]) }}" class="ds-btn ds-btn-green">
        Unduh Laporan CSV
    </a>
</div>

<section class="ds-stats">
    <x-dashboard.stat-card :value="$omzet" :label="'Total Omzet ('.$periodLabel.')'" :trend="$omzetTrend" tone="green">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card :value="$success" label="Pesanan Selesai" :trend="$successRate" tone="yellow">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card :value="$aov" label="Rata-rata Nilai Order" trend="Tidak termasuk pesanan batal" tone="orange">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card :value="$topMethod" label="Metode Bayar Terpopuler" :trend="$methodNote" trendTone="neutral" tone="blue">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
        </svg>
    </x-dashboard.stat-card>
</section>

<section class="ds-grid-2">
    <x-dashboard.sales-chart
        id="sellerReportChart"
        title="Tren Jumlah Pesanan"
        :subtitle="count($series['labels']).' Hari Terakhir'"
        :labels="$series['labels']"
        :values="$series['values']"
        :details="$series['details']"
    />

    <div class="ds-card">
        <div class="ds-card-head">
            <div>
                <h3 class="ds-card-title">Kontribusi Kategori</h3>
                <p class="ds-card-sub">Porsi penjualan per kategori</p>
            </div>
        </div>

        <div style="display:grid;gap:14px;">
            @forelse ($categories as $row)
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;margin-bottom:6px;">
                        <span>{{ $row['nama'] }}</span>
                        <span>{{ $row['omzet'] }} ({{ $row['pct'] }}%)</span>
                    </div>
                    <div class="ds-progress"><span style="width:{{ $row['pct'] }}%"></span></div>
                </div>
            @empty
                <p class="ds-card-sub">Belum ada penjualan pada periode ini.</p>
            @endforelse
        </div>
    </div>
</section>

<section class="ds-card">
    <div class="ds-card-head">
        <div>
            <h3 class="ds-card-title">Rincian Transaksi Penjualan</h3>
            <p class="ds-card-sub">Catatan transaksi {{ strtolower($periodLabel) }} di {{ $store->name }} (maks. 50 terbaru, lengkapnya di CSV)</p>
        </div>
    </div>

    <div class="ds-table-wrap">
        <table class="ds-table">
            <thead>
                <tr>
                    <th>ID Transaksi</th>
                    <th>Tanggal</th>
                    <th>Menu Terjual</th>
                    <th>Metode Bayar</th>
                    <th>Nominal</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksi as $trx)
                    <tr>
                        <td><strong>#{{ $trx->code }}</strong></td>
                        <td>{{ $trx->created_at->translatedFormat('d M Y, H.i') }}</td>
                        <td>{{ $trx->itemsSummary() }}</td>
                        <td>{{ \App\Models\Order::PAYMENT_METHODS[$trx->payment_method] ?? $trx->payment_method }}</td>
                        <td class="ds-price">Rp{{ number_format($trx->total, 0, ',', '.') }}</td>
                        <td><span class="ds-pill is-{{ $trx->statusTone() }}">{{ $trx->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada transaksi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
