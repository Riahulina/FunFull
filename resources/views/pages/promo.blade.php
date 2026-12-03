@extends('layouts.app')

@section('title', 'Promo Spesial - Funfull')

@section('content')

@php
    // $products, $flashSales, $upcoming, $vouchers, $favoriteIds, $maxDiscount dari CatalogController@promo
    $tabs = [
        'semua' => 'Semua Promo',
        'murah' => 'Menu Murah',
        'paket' => 'Paket Hemat',
    ];

    $rupiah  = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $hitung  = fn ($key) => $key === 'semua'
        ? $products->count()
        : $products->where('promo_tipe', $key)->count();
    $isAuth = auth()->check() && auth()->user()->isCustomer();
@endphp

<div class="promo-page">
    <div class="pr-wrap">

        {{-- ================= BANNER ================= --}}
        <section class="pr-banner">
            <div class="pr-banner-text">
                <span class="pr-label">
                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 6.9H22l-6 4.6 2.3 7.1L12 16l-6.3 4.6L8 13.5 2 8.9h7.6z"/></svg>
                    Special Offer
                </span>

                <h1>Makin Seru dengan <span>Promo Funfull!</span></h1>

                <p>
                    Nikmati makanan favoritmu dengan harga lebih hemat.
                    Temukan penawaran spesial yang sudah kami siapkan
                    untuk membuat harimu semakin menyenangkan.
                </p>

                <a href="#daftar-promo" class="pr-btn">
                    Lihat Promo
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6l6 6-6 6"/></svg>
                </a>
            </div>

            <div class="pr-banner-visual" aria-hidden="true">
                <div class="pr-discount">
                    <small>Hemat hingga</small>
                    <strong>{{ $maxDiscount ?: 20 }}%</strong>
                    <span>OFF</span>
                </div>
            </div>
        </section>

        {{-- ================= FLASH SALE ================= --}}
        <section class="pr-section" id="flash-sale">
            <div class="fx-head">
                <div class="fx-flash-banner">
                    <span class="fx-flash-badge">⚡ FLASH SALE</span>
                    @if ($flashSales->isNotEmpty())
                        <span class="fx-muted">Berakhir dalam</span>
                        <span class="fx-countdown" data-countdown="{{ $flashSales->min('ends_at')->toIso8601String() }}"><b>00</b><b>00</b><b>00</b></span>
                    @else
                        <span class="fx-muted">Belum ada flash sale yang berlangsung.</span>
                    @endif
                </div>
            </div>
            @if ($flashSales->isNotEmpty())
                @include('components.flash-sale-grid', ['items' => $flashSales])
            @endif
            @if ($upcoming->isNotEmpty())
                <div class="fx-card" style="margin-top:16px">
                    <h3>Flash sale berikutnya</h3>
                    <ul class="fx-list" style="margin-top:10px">
                        @foreach ($upcoming as $up)
                            <li>
                                <span><strong>{{ $up->product->name }}</strong> · {{ $up->product->store->name }}</span>
                                <span>{{ $rupiah($up->flash_price) }} · mulai {{ $up->starts_at->translatedFormat('d M H.i') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        {{-- ================= VOUCHER TOKO ================= --}}
        @if ($vouchers->isNotEmpty())
            <section class="pr-section" id="voucher">
                <div class="fx-head">
                    <div>
                        <h2>Kode Voucher Toko</h2>
                        <p>Masukkan kode di halaman Data Pemesanan.</p>
                    </div>
                </div>
                <div class="fx-voucher-grid">
                    @foreach ($vouchers as $v)
                        <div class="fx-voucher">
                            <div class="fx-vval">{{ $v->valueLabel() }}</div>
                            <div style="display:grid;gap:4px">
                                <strong>{{ $v->title }}</strong>
                                <span class="fx-muted">{{ $v->isPlatform() ? 'Voucher Funfull · semua toko' : $v->store->name }} · s.d. {{ $v->ends_at->translatedFormat('d M Y') }}</span>
                                @if ($v->min_order)<span class="fx-muted">Min. belanja {{ $rupiah($v->min_order) }}</span>@endif
                                <span><code>{{ $v->code }}</code> <button type="button" class="fx-btn sm ghost" onclick="navigator.clipboard && navigator.clipboard.writeText('{{ $v->code }}'); window.ff.toast('Kode {{ $v->code }} disalin')">Salin</button></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- ================= TAB + DAFTAR PROMO ================= --}}
        <section class="pr-section" id="daftar-promo">

            <div class="pr-tabbar">
                <div class="pr-tabs" role="tablist">
                    @foreach($tabs as $key => $label)
                        <button type="button"
                                role="tab"
                                class="pr-tab {{ $loop->first ? 'on' : '' }}"
                                data-filter="{{ $key }}"
                                aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                            {{ $label }}
                            <em>{{ $hitung($key) }}</em>
                        </button>
                    @endforeach
                </div>

                <span class="pr-total"><b id="prCount">{{ $products->count() }}</b> Menu Promo</span>
            </div>

            <div class="pr-grid" id="prGrid">
                @foreach($products as $item)
                    @php $fav = in_array($item->id, $favoriteIds); $old = $item->displayComparePrice(); @endphp
                    <article class="pr-card" data-tipe="{{ $item->promo_tipe }}">

                        <div class="pr-media">
                            <a href="{{ route('menu.show', $item) }}"><img src="{{ $item->imageUrl() }}" alt="{{ $item->name }}" loading="lazy" onerror="this.remove()"></a>

                            <button type="button" class="pr-heart {{ $fav ? 'on' : '' }}" aria-label="Simpan ke favorit" aria-pressed="{{ $fav ? 'true' : 'false' }}" data-favorite="{{ $item->id }}" data-auth="{{ $isAuth ? '1' : '0' }}">
                                <svg class="heart-fill" viewBox="0 0 24 24" fill="currentColor"><path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z"/></svg>
                                <svg class="heart-line" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
                            </button>

                            @if ($item->discountPercent() > 0)
                                <span class="pr-badge">{{ $item->activeFlashSale ? '⚡ ' : '' }}-{{ $item->discountPercent() }}%</span>
                            @endif
                        </div>

                        <div class="pr-body">
                            <div class="pr-info">
                                <h3>{{ $item->name }}</h3>
                                <p class="pr-desc">{{ $item->store->name }} · {{ $item->description }}</p>

                                <div class="pr-price">
                                    <strong>{{ $rupiah($item->effectivePrice()) }}</strong>
                                    @if ($old)<del>{{ $rupiah($old) }}</del>@endif
                                </div>

                                <div class="pr-rating">
                                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.9 6.9 7.1.6-5.4 4.7 1.7 7.3L12 17.8 5.7 21.5l1.7-7.3L2 9.5l7.1-.6z"/></svg>
                                    {{ number_format($item->rating_avg, 1) }}
                                    <span>({{ number_format($item->rating_count, 0, ',', '.') }})</span>
                                </div>
                            </div>

                            <button type="button" class="pr-add" data-name="{{ $item->name }}" data-id="{{ $item->id }}" aria-label="Tambah {{ $item->name }}" @disabled(!$item->isOrderable())>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                            </button>
                        </div>

                    </article>
                @endforeach
            </div>

            <div class="pr-empty" id="prEmpty" hidden>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.25v8.25a1.5 1.5 0 01-1.5 1.5H4.5a1.5 1.5 0 01-1.5-1.5v-8.25M12 4.886c0-.75-.45-1.386-1.12-1.62C9.8 2.9 8.6 3.4 8.1 4.4c-.5 1 .1 2.1 1.2 2.35 1 .22 2.7.14 2.7.14zm0 0c0-.75.45-1.386 1.12-1.62 1.08-.366 2.28.134 2.78 1.134.5 1-.1 2.1-1.2 2.35-1 .22-2.7.14-2.7.14zM3 11.25h18a.75.75 0 00.75-.75V8.25a.75.75 0 00-.75-.75H3a.75.75 0 00-.75.75v2.25c0 .414.336.75.75.75z"/></svg>
                <strong>Belum ada promo di kategori ini</strong>
                <p>Coba pilih tab yang lain.</p>
            </div>

        </section>

    </div>

    <div class="pr-toast" id="prToast" role="status" aria-live="polite"></div>
</div>

<script>
(function () {
    var tabs  = document.querySelectorAll('.pr-tab');
    var cards = document.querySelectorAll('.pr-card');
    var count = document.getElementById('prCount');
    var empty = document.getElementById('prEmpty');

    /* Filter tab */
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            var key = tab.getAttribute('data-filter');
            var shown = 0;

            tabs.forEach(function (t) {
                var on = t === tab;
                t.classList.toggle('on', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
            });

            cards.forEach(function (card) {
                var ok = key === 'semua' || card.getAttribute('data-tipe') === key;
                card.hidden = !ok;
                if (ok) {
                    shown++;
                    card.classList.remove('enter');
                    void card.offsetWidth;
                    card.classList.add('enter');
                }
            });

            count.textContent = shown;
            empty.hidden = shown !== 0;
        });
    });

    /* Tombol hati: ditangani funfull.js (data-favorite), di sini hanya animasi */
    document.addEventListener('ff:favorite', function (e) {
        var btn = e.detail.button;
        if (!btn.classList.contains('pr-heart')) return;
        btn.classList.remove('pop');
        void btn.offsetWidth;
        btn.classList.add('pop');
    });

    /* Tombol tambah + notifikasi kecil */
    var toast = document.getElementById('prToast');
    var timer = null;

    function showToast(text) {
        toast.textContent = text;
        toast.classList.add('show');
        clearTimeout(timer);
        timer = setTimeout(function () { toast.classList.remove('show'); }, 1800);
    }

    document.querySelectorAll('.pr-add').forEach(function (btn) {
        btn.addEventListener('click', function () {
            btn.disabled = true;
            window.ff.cart.add(btn.getAttribute('data-id'), 1).then(function (res) {
                document.dispatchEvent(new CustomEvent('ff:cart', { detail: res }));
                btn.classList.remove('bump');
                void btn.offsetWidth;
                btn.classList.add('bump');
                showToast(btn.getAttribute('data-name') + ' ditambahkan');
            }).catch(function (err) {
                showToast(err.message);
            }).finally(function () {
                btn.disabled = false;
            });
        });
    });
})();
</script>

@endsection