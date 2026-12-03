@extends('layouts.app')

@section('title', 'Riwayat Pesanan - Funfull')

@section('content')

@php
    // $orders milik pelanggan yang login (OrderController@index)
@endphp

<section class="ff-page">
    <div class="container">

        <h1 class="ff-title">Riwayat Pesanan</h1>

        @if (session('order_success'))
            <div class="fx-alert ok">
                Pesanan berhasil dibuat: <strong>#{{ implode(', #', session('order_success')) }}</strong>.
                Pantau statusnya di halaman lacak pesanan.
            </div>
        @endif

        {{-- FILTER STATUS --}}
        <div class="ff-tabs" role="tablist">
            <button type="button" class="ff-tab is-active" data-filter="all" role="tab">Semua</button>
            <button type="button" class="ff-tab" data-filter="processing" role="tab">Diproses</button>
            <button type="button" class="ff-tab" data-filter="completed" role="tab">Selesai</button>
            <button type="button" class="ff-tab" data-filter="cancelled" role="tab">Dibatalkan</button>
        </div>

        {{-- DAFTAR PESANAN --}}
        <div class="ff-card ff-orders" id="orderList">

            @foreach ($orders as $order)
                <a href="{{ route('orders.track', $order) }}" class="ff-order" data-status="{{ $order->customerClass() }}">

                    <span class="ff-order-ico">
                        <svg class="ff-ico" viewBox="0 0 24 24"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/><path d="M8.5 11l1 1 2-2M14 11h2M8.5 16l1 1 2-2M14 16h2"/></svg>
                    </span>

                    <div class="ff-order-info">
                        <p class="ff-order-code">#{{ $order->code }} · {{ $order->store->name }}</p>
                        <p class="ff-order-meta">{{ $order->items->sum('qty') }} item - {{ $order->created_at->translatedFormat('d M Y, H.i') }}</p>
                    </div>

                    <span class="ff-pill {{ $order->customerClass() }}">{{ $order->awaitingPayment() ? 'Belum Dibayar' : $order->statusLabel() }}</span>

                    <span class="ff-order-price">Rp{{ number_format($order->total, 0, ',', '.') }}</span>

                    <svg class="ff-ico" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            @endforeach

            {{-- Kosong --}}
            <div class="ff-empty" id="historyEmpty" @if($orders->isNotEmpty()) hidden @endif>
                <div class="ff-empty-ico">
                    <svg class="ff-ico" viewBox="0 0 24 24"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/></svg>
                </div>
                <h3>Belum Ada Pesanan</h3>
                <p>Tidak ada pesanan dengan status yang dipilih.</p>
                <a href="/katalog-menu" class="ff-cta" style="margin-top:12px">Pesan Sekarang</a>
            </div>

        </div>

    </div>
</section>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabs = document.querySelectorAll('.ff-tab');
    const rows = document.querySelectorAll('.ff-order');
    const empty = document.getElementById('historyEmpty');

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            const filter = tab.dataset.filter;
            let visible = 0;

            tabs.forEach(function (t) { t.classList.remove('is-active'); });
            tab.classList.add('is-active');

            rows.forEach(function (row) {
                const show = filter === 'all' || row.dataset.status === filter;
                row.hidden = !show;
                if (show) visible++;
            });

            empty.hidden = visible > 0;
        });
    });
});
</script>
@endpush