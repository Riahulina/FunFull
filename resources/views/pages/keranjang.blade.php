@extends('layouts.app')

@section('title', 'Keranjang Belanja - Funfull')

@section('content')

@php
    // $keranjang (baris tervalidasi dari CartService), $summary dari CartController
    $jumlahItem = $summary['count'];
    $subtotal   = $summary['subtotal'];
    $fee        = $summary['service_fee'];
    $total      = $summary['total'];
@endphp

<section class="ff-page">
    <div class="container">

        {{-- STEPPER --}}
        <div class="ff-steps">
            <div class="ff-step is-on"><span class="ff-step-n">1</span> Keranjang</div>
            <div class="ff-step"><span class="ff-step-n">2</span> Data Pemesanan</div>
            <div class="ff-step"><span class="ff-step-n">3</span> Pembayaran</div>
        </div>

        <div class="ff-title-row">
            <span class="ff-title-star">
                <svg class="ff-ico" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            </span>
            <h1 class="ff-title">Keranjang Belanja</h1>
        </div>

        <div class="ff-layout">

            {{-- DAFTAR ITEM --}}
            <div>
                <div class="ff-card ff-cart-list" id="cartList">

                    @foreach ($keranjang as $item)
                        <div class="ff-cart-item"
                             data-id="{{ $item->id }}"
                             data-price="{{ $item->price }}"
                             data-qty="{{ $item->qty }}"
                             @unless($item->orderable) style="opacity:.55" @endunless>

                            <img src="{{ $item->image }}" alt="{{ $item->name }}">

                            <div class="ff-cart-info">
                                <h3 class="ff-cart-name">{{ $item->name }}</h3>
                                <p class="ff-cart-price">
                                    @if ($item->flash)⚡ @endif Rp{{ number_format($item->price, 0, ',', '.') }}
                                    @if ($item->flash)<del style="color:#A8A196;font-weight:500;margin-left:6px">Rp{{ number_format($item->normal_price, 0, ',', '.') }}</del>@endif
                                </p>
                                <p class="fx-muted">{{ $item->store->name }}@if ($item->issue) · <span style="color:#D91E2A">{{ $item->issue }}</span>@endif</p>
                            </div>

                            <div class="ff-qty">
                                <button type="button" data-act="minus" aria-label="Kurangi jumlah" {{ $item->qty <= 1 ? 'disabled' : '' }}>
                                    <svg class="ff-ico" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                                </button>
                                <span data-qty-text>{{ $item->qty }}</span>
                                <button type="button" data-act="plus" aria-label="Tambah jumlah" @disabled(!$item->orderable)>
                                    <svg class="ff-ico" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                                </button>
                            </div>

                            <button type="button" class="ff-del" data-act="remove" aria-label="Hapus {{ $item->name }}">
                                <svg class="ff-ico" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                            </button>
                        </div>
                    @endforeach

                    {{-- Keranjang kosong --}}
                    <div class="ff-empty" id="cartEmpty" hidden>
                        <div class="ff-empty-ico">
                            <svg class="ff-ico" viewBox="0 0 24 24"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        </div>
                        <h3>Keranjangmu masih kosong</h3>
                        <p>Yuk pilih menu favoritmu dulu.</p>
                        <a href="/katalog-menu" class="ff-cta">Lihat Menu</a>
                    </div>

                </div>

                <a href="/katalog-menu" class="ff-back">
                    <svg class="ff-ico" viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    Kembali ke Menu
                </a>
            </div>

            {{-- RINGKASAN BELANJA --}}
            <aside class="ff-card ff-sum">
                <div class="ff-sum-head">
                    <h2>Ringkasan Belanja</h2>
                </div>

                <div class="ff-sum-rows">
                    <div class="ff-row">
                        <span>Subtotal (<span id="sumCount">{{ $jumlahItem }}</span> item)</span>
                        <b id="sumSubtotal">Rp{{ number_format($subtotal, 0, ',', '.') }}</b>
                    </div>

                    <div class="ff-row">
                        <span>Biaya Layanan <small class="fx-muted">(Rp{{ number_format($biayaLayanan, 0, ',', '.') }}/toko)</small></span>
                        <b id="sumFee">Rp{{ number_format($fee, 0, ',', '.') }}</b>
                    </div>
                </div>

                <div class="ff-sum-total">
                    <span>Total Pembayaran</span>
                    <b id="sumTotal">Rp{{ number_format($total, 0, ',', '.') }}</b>
                </div>

                <a href="/data-pemesanan" class="ff-cta" id="cartCheckout">
                    Lanjut ke Pembayaran
                    <svg class="ff-ico" viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
            </aside>

        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const list = document.getElementById('cartList');
    const empty = document.getElementById('cartEmpty');
    const checkout = document.getElementById('cartCheckout');
    const rupiah = function (n) { return 'Rp' + Number(n).toLocaleString('id-ID'); };

    function paint(sum) {
        const byId = {};
        sum.items.forEach(function (it) { byId[it.id] = it; });

        list.querySelectorAll('.ff-cart-item').forEach(function (el) {
            const it = byId[el.dataset.id];
            if (!it) { el.remove(); return; }
            el.dataset.qty = it.qty;
            el.querySelector('[data-qty-text]').textContent = it.qty;
            el.querySelector('[data-act="minus"]').disabled = it.qty <= 1;
        });

        const orderable = sum.items.some(function (it) { return it.orderable; });
        document.getElementById('sumCount').textContent = sum.count;
        document.getElementById('sumSubtotal').textContent = rupiah(sum.subtotal);
        document.getElementById('sumFee').textContent = rupiah(sum.service_fee);
        document.getElementById('sumTotal').textContent = rupiah(sum.total);

        empty.hidden = sum.items.length > 0;
        checkout.style.pointerEvents = orderable ? '' : 'none';
        checkout.style.opacity = orderable ? '' : '.5';
        document.dispatchEvent(new CustomEvent('ff:cart', { detail: sum }));
    }

    list.addEventListener('click', function (event) {
        const btn = event.target.closest('[data-act]');
        if (!btn) return;
        const item = btn.closest('.ff-cart-item');
        if (!item) return;

        const id = item.dataset.id;
        const qty = parseInt(item.dataset.qty, 10);
        let req = null;

        if (btn.dataset.act === 'plus') req = window.ff.cart.set(id, qty + 1);
        if (btn.dataset.act === 'minus' && qty > 1) req = window.ff.cart.set(id, qty - 1);
        if (btn.dataset.act === 'remove') req = window.ff.cart.remove(id);
        if (!req) return;

        btn.disabled = true;
        req.then(paint).catch(function (err) { window.ff.toast(err.message, true); }).finally(function () { btn.disabled = false; });
    });

    paint(@json($summary));
});
</script>
@endpush
