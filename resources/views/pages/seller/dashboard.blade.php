@extends('layouts.seller')

@section('title', 'Dashboard Seller - Funfull')
@section('page_title', 'Dashboard Seller')
@section('page_subtitle', 'Ringkasan aktivitas toko '.auth()->user()->store->name.' hari ini')

@section('content')
@php
    // Semua data dari Seller\DashboardController@index (khusus toko yang login)
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
@endphp

@if ($warnings->isNotEmpty() || $notifications->isNotEmpty())
    <section class="ds-card" style="border-left:5px solid #E8B50A">
        <div class="ds-card-head">
            <div>
                <h3 class="ds-card-title">Pemberitahuan</h3>
                <p class="ds-card-sub">Peringatan Admin dan notifikasi terbaru toko</p>
            </div>
            @if ($notifications->isNotEmpty())
                <form method="POST" action="{{ route('notifications.read') }}">@csrf<button class="ds-btn ds-btn-outline ds-btn-sm" type="submit">Tandai dibaca</button></form>
            @endif
        </div>
        <div style="display:grid;gap:8px">
            @foreach ($warnings as $w)
                <div style="padding:10px 12px;border-radius:12px;background:#FDEBEC;font-size:13.5px"><strong>⚠ Peringatan Admin</strong> · {{ $w->created_at->translatedFormat('d M Y') }}<br>{{ $w->reason }}</div>
            @endforeach
            @foreach ($notifications as $n)
                <a href="{{ $n->url ?: '#' }}" style="padding:10px 12px;border-radius:12px;background:var(--ds-cream-soft);font-size:13.5px;color:inherit;text-decoration:none"><strong>{{ $n->title }}</strong> · {{ $n->created_at->diffForHumans() }}@if ($n->body)<br>{{ $n->body }}@endif</a>
            @endforeach
        </div>
    </section>
@endif

{{-- WELCOME BANNER --}}
<x-dashboard.welcome-banner
    :eyebrow="'Seller Workspace · '.$store->name"
    :title="'Selamat Datang, '.auth()->user()->name.'!'"
    subtitle="Kelola pesanan, menu, dan penjualan toko Anda di sini."
/>

{{-- 4 KPI STAT CARDS --}}
<section class="ds-stats" aria-label="Statistik Hari Ini">
    <x-dashboard.stat-card
        :value="$todayCount"
        label="Pesanan Hari Ini"
        :trend="$todayTrend"
        tone="green"
    >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card
        :value="$todayRevenue"
        label="Pendapatan Hari Ini"
        :trend="$weekRevenue.' dalam 7 hari'"
        tone="yellow"
    >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="1" x2="12" y2="23"/>
            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card
        :value="$activeMenus"
        label="Menu Aktif"
        :trend="$categoryCount.' kategori tersedia'"
        trendTone="neutral"
        tone="orange"
    >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/>
            <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card
        :value="$processing"
        label="Pesanan Perlu Diproses"
        :trend="$processing ? 'Perlu perhatian cepat' : 'Semua pesanan tertangani'"
        trendTone="warn"
        tone="blue"
    >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/>
            <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/>
        </svg>
    </x-dashboard.stat-card>
</section>

{{-- GRAFIK PENJUALAN & MENU TERLARIS --}}
<section class="ds-grid-2">
    <x-dashboard.sales-chart
        id="sellerSalesChart"
        title="Grafik Penjualan"
        subtitle="7 Hari Terakhir"
        :labels="$chart['labels']"
        :values="$chart['values']"
        :details="$chart['details']"
    >
        <a href="/seller/laporan" class="ds-btn ds-btn-outline ds-btn-sm">Laporan Lengkap</a>
    </x-dashboard.sales-chart>

    <div class="ds-card">
        <div class="ds-card-head">
            <div>
                <h3 class="ds-card-title">Menu Terlaris</h3>
                <p class="ds-card-sub">Berdasarkan jumlah terjual minggu ini</p>
            </div>
            <a href="/seller/menu" class="ds-btn ds-btn-outline ds-btn-sm">Semua Menu</a>
        </div>

        <div class="ds-rank-list">
            @forelse ($topMenus as $idx => $item)
                @php $img = $item->image ? (str_starts_with($item->image, 'http') ? $item->image : asset('storage/'.$item->image)) : \App\Models\Product::PLACEHOLDER; @endphp
                <div class="ds-rank-item">
                    <span class="ds-rank-num">{{ $idx + 1 }}</span>
                    <img class="ds-thumb" src="{{ $img }}" alt="{{ $item->product_name }}" loading="lazy">
                    <div class="ds-rank-info">
                        <strong>{{ $item->product_name }}</strong>
                        <small>{{ $item->category_name ?? 'Menu' }} · {{ $rp($item->price) }}</small>
                    </div>
                    <span class="ds-rank-count">{{ $item->terjual }}</span>
                </div>
            @empty
                <p class="ds-card-sub">Belum ada penjualan minggu ini.</p>
            @endforelse
        </div>
    </div>
</section>

{{-- PESANAN TERBARU MASUK --}}
<section class="ds-card">
    <div class="ds-card-head">
        <div>
            <h3 class="ds-card-title">Pesanan Terbaru Masuk</h3>
            <p class="ds-card-sub">Pantau dan proses pesanan pelanggan secara langsung</p>
        </div>
        <a href="/seller/pesanan" class="ds-btn ds-btn-yellow ds-btn-sm">Kelola Semua Pesanan</a>
    </div>

    <div class="ds-table-wrap">
        <table class="ds-table">
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Ringkasan Menu</th>
                    <th>Tipe</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentOrders as $order)
                    <tr>
                        <td><strong>#{{ $order->code }}</strong></td>
                        <td>{{ $order->customer_name }}</td>
                        <td>{{ $order->itemsSummary() }}</td>
                        <td>{{ $order->typeLabel() }}</td>
                        <td class="ds-price">{{ $rp($order->total) }}</td>
                        <td><span class="ds-pill is-{{ $order->statusTone() }}">{{ $order->statusLabel() }}</span></td>
                        <td>
                            <div class="ds-actions">
                                @if (isset(\App\Models\Order::NEXT[$order->status]) && ! $order->awaitingPayment())
                                    <form method="POST" action="{{ route('seller.orders.advance', $order) }}">
                                        @csrf
                                        <button type="submit" class="ds-btn ds-btn-outline ds-btn-sm">Proses</button>
                                    </form>
                                @else
                                    <a href="/seller/pesanan" class="ds-btn ds-btn-outline ds-btn-sm">Detail</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada pesanan masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
