
@extends('layouts.app')

@section('title', 'Katalog Menu - Funfull')

@section('content')

@php
    $linkPesan = '/keranjang';

    // $kategori, $produk, $favoriteIds dikirim dari CatalogController
    $icons = [
        'plate' => '<circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="3.2"/><path d="M3 4v5a1.5 1.5 0 003 0V4M4.5 4v16"/><path d="M21 4c-1.5 1-2 3-2 6h2v10"/>',
        'snack' => '<path d="M6 4h12l-.8 16H6.8L6 4z"/><path d="M6 7h12"/><circle cx="12" cy="13.5" r="2.5"/>',
        'drink' => '<path d="M6.5 8h11l-1.2 11.2a2 2 0 01-2 1.8H9.7a2 2 0 01-2-1.8L6.5 8z"/><path d="M5.5 8h13"/><path d="M13 8l1.6-5.5 2.4-.5"/>',
        'gift'  => '<rect x="4" y="9" width="16" height="11" rx="1.5"/><path d="M12 9v11M3 9h18"/><path d="M12 9c-1-3-5-3.5-5-1.2C7 9 12 9 12 9zM12 9c1-3 5-3.5 5-1.2C17 9 12 9 12 9z"/>',
        'tag'   => '<path d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/><path d="M6 6h.008v.008H6V6z"/>',
    ];

    $rupiah = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $isAuth = auth()->check() && auth()->user()->isCustomer();
@endphp

@push('styles')
<style>
    /* Tombol tutup sidebar desktop */
    .mn-burger-side {
        position: absolute;
        top: 50%;
        right: -18px;
        transform: translateY(-50%);
        width: 36px;
        height: 36px;
        padding: 0;
        border: 1px solid #e8c21a;
        border-radius: 50%;
        background: #fff;
        color: #cba600;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 20;
        box-shadow: 0 3px 10px rgba(0,0,0,.12);
    }

    .mn-burger-side svg {
        width: 19px;
        height: 19px;
    }

    .mn-open-side {
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    /* Sidebar disembunyikan pada desktop */
    .menu-page.sidebar-hidden .mn-side {
        width: 0 !important;
        min-width: 0 !important;
        flex: 0 0 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        border: 0 !important;
        overflow: hidden !important;
    }

    .menu-page.sidebar-hidden .mn-side > * {
        visibility: hidden;
    }

    .menu-page.sidebar-hidden .mn-main {
        flex: 1 1 100%;
        width: 100%;
        min-width: 0;
    }

    .menu-page.sidebar-hidden .mn-open-side {
        display: flex !important;
    }

    .menu-page:not(.sidebar-hidden) .mn-open-side {
        display: none;
    }

    /* Ikon love: abu-abu = belum favorit, merah = favorit (warna diatur di funfull-extra.css) */
    .mn-favorite-mark {
        position: absolute;
        top: 12px;
        right: 12px;
        width: 34px;
        height: 34px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #fff;
        color: #ed3d55;
        box-shadow: 0 2px 8px rgba(0,0,0,.12);
        z-index: 2;
    }

    .mn-favorite-mark svg {
        width: 19px;
        height: 19px;
    }

    @media (max-width: 900px) {
        .mn-burger-side {
            display: none !important;
        }

        .menu-page .mn-open-side {
            display: flex !important;
        }

        .menu-page.sidebar-hidden .mn-side {
            width: auto !important;
            min-width: initial !important;
            flex: initial !important;
        }

        .menu-page.sidebar-hidden .mn-side > * {
            visibility: visible;
        }
    }
</style>
@endpush

<div class="menu-page" id="menuPage">

    {{-- SIDEBAR KATEGORI --}}
    <aside class="mn-side" id="mnSide" aria-label="Kategori menu">

        <button type="button"
                class="mn-burger-side"
                id="mnSideToggle"
                aria-label="Tutup sidebar"
                title="Tutup sidebar">
            <svg viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
                <path d="M15 18l-6-6 6-6"/>
            </svg>
        </button>

        <h2 class="mn-cat-title">Kategori</h2>

        <nav class="mn-cat-list">

            <button type="button"
                    class="mn-cat-item mn-fav-item"
                    id="mnFavFilter"
                    title="Favorit"
                    aria-pressed="false">

                <span class="mn-cat-ico" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.7"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20.8 4.6a5.5 5.5 0 00-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 00-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 00-.1-7.8z"/>
                    </svg>
                </span>

                <span class="mn-cat-label">Favorit</span>
            </button>

            @foreach($kategori as $cat)
                <button type="button"
                        class="mn-cat-item"
                        data-cat="{{ $cat['slug'] }}"
                        title="{{ $cat['nama'] }}"
                        aria-pressed="false">

                    <span class="mn-cat-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.7"
                             stroke-linecap="round" stroke-linejoin="round">
                            {!! $icons[$cat['icon']] !!}
                        </svg>
                    </span>

                    <span class="mn-cat-label">{{ $cat['nama'] }}</span>
                </button>
            @endforeach

        </nav>
    </aside>

    {{-- KONTEN UTAMA --}}
    <main class="mn-main">

        <div class="mn-toolbar">

            <button type="button"
                    class="mn-open-side"
                    id="mnOpenSide"
                    aria-label="Buka kategori"
                    title="Buka kategori">
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.2"
                     stroke-linecap="round">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>

            <label class="mn-search">
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="M20 20l-3.5-3.5"/>
                </svg>

                <input type="text"
                       id="mnSearch"
                       value="{{ $initialSearch }}"
                       placeholder="Cari menu makanan..."
                       aria-label="Cari menu"
                       autocomplete="off">
            </label>

            <button type="button"
                    class="mn-cart-btn"
                    id="mnCartBtn"
                    aria-label="Buka keranjang">
                <svg viewBox="0 0 24 24" fill="currentColor">
                    <path d="M2 3.2c0-.6.5-1.1 1.1-1.1h1.6c.5 0 .9.3 1.1.8L6.4 5H21c.7 0 1.2.7 1 1.3l-2 7.6a2.2 2.2 0 01-2.1 1.6H8.7a2.2 2.2 0 01-2.1-1.7L4.2 4.3H3.1C2.5 4.3 2 3.8 2 3.2z"/>
                    <circle cx="9" cy="19.6" r="1.7"/>
                    <circle cx="17" cy="19.6" r="1.7"/>
                </svg>

                <span class="mn-cart-count" id="mnCartCount" hidden>0</span>
            </button>

        </div>

        <div class="mn-status">
            <p>
                <strong id="mnTitle">Semua Menu</strong>
                <span><b id="mnCount">{{ $produk->count() }}</b> menu</span>
            </p>

            <button type="button" class="mn-reset" id="mnReset" hidden>
                Reset filter
            </button>
        </div>

        {{-- DAFTAR PRODUK --}}
        <div class="mn-grid" id="mnGrid">

            @foreach($produk as $item)
                @php
                    $persen = $item->discountPercent();
                    $hargaLama = $item->displayComparePrice();
                    $fav = in_array($item->id, $favoriteIds);
                    $bisa = $item->isOrderable();
                    $flash = $item->activeFlashSale;
                @endphp

                <article class="mn-card {{ $bisa ? '' : 'is-off' }}"
                         data-cat="{{ $item->category?->slug }}"
                         data-cari="{{ strtolower($item->name.' '.$item->description.' '.($item->category?->name ?? '').' '.$item->store->name) }}"
                         data-id="{{ $item->id }}"
                         data-name="{{ $item->name }}"
                         data-price="{{ $item->effectivePrice() }}"
                         data-img="{{ $item->imageUrl() }}"
                         data-favorit="{{ $fav ? 'true' : 'false' }}">

                    <div class="mn-media">

                        <a href="{{ route('menu.show', $item) }}" aria-label="Detail {{ $item->name }}">
                            <img src="{{ $item->imageUrl() }}"
                                 alt="{{ $item->name }}"
                                 loading="lazy"
                                 onerror="this.remove()">
                        </a>

                        <button type="button"
                                class="mn-favorite-mark {{ $fav ? 'on' : '' }}"
                                title="Favorit"
                                aria-label="Favorit {{ $item->name }}"
                                aria-pressed="{{ $fav ? 'true' : 'false' }}"
                                data-favorite="{{ $item->id }}"
                                data-auth="{{ $isAuth ? '1' : '0' }}">
                            <svg viewBox="0 0 24 24" fill="currentColor">
                                <path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z"/>
                            </svg>
                        </button>

                        @if($flash)
                            <span class="mn-badge">⚡ -{{ $persen }}%</span>
                        @elseif($persen > 0)
                            <span class="mn-badge">-{{ $persen }}%</span>
                        @endif

                        @unless($bisa)
                            <span class="mn-sold-out">{{ $item->store->is_open ? 'Habis' : 'Toko tutup' }}</span>
                        @endunless

                    </div>

                    <div class="mn-body">

                        <div class="mn-info">
                            <a class="mn-link" href="{{ route('menu.show', $item) }}"><h3>{{ $item->name }}</h3></a>
                            <span class="mn-store">{{ $item->store->name }}</span>

                            <div class="mn-price">
                                <strong>{{ $rupiah($item->effectivePrice()) }}</strong>

                                @if($hargaLama)
                                    <del>{{ $rupiah($hargaLama) }}</del>
                                @endif
                            </div>

                            <div class="mn-rating">
                                <svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 2l2.9 6.9 7.1.6-5.4 4.7 1.7 7.3L12 17.8 5.7 21.5l1.7-7.3L2 9.5l7.1-.6z"/>
                                </svg>

                                {{ number_format($item->rating_avg, 1) }}
                                <span>({{ number_format($item->rating_count, 0, ',', '.') }})</span>
                            </div>
                        </div>

                        <button type="button"
                                class="mn-add"
                                aria-label="Tambah {{ $item->name }}"
                                @disabled(!$bisa)>
                            <svg viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="3"
                                 stroke-linecap="round">
                                <path d="M12 5v14M5 12h14"/>
                            </svg>
                        </button>

                    </div>
                </article>
            @endforeach

        </div>

        <div class="mn-empty" id="mnEmpty" hidden>
            <svg viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="1.5"
                 stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="7"/>
                <path d="M20 20l-3.5-3.5"/>
            </svg>

            <strong>Menu tidak ditemukan</strong>
            <p>Coba kata kunci lain atau pilih kategori yang berbeda.</p>
        </div>

    </main>

    {{-- OVERLAY --}}
    <div class="mn-overlay" id="mnOverlay"></div>

    {{-- PANEL KERANJANG --}}
    <aside class="mn-cart" id="mnCart" aria-label="Keranjang" aria-hidden="true">

        <div class="mn-cart-head">
            <h2>Keranjang</h2>

            <button type="button"
                    class="mn-cart-close"
                    id="mnCartClose"
                    aria-label="Tutup keranjang">
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.2"
                     stroke-linecap="round">
                    <path d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </div>

        <ul class="mn-cart-list" id="mnCartList"></ul>

        <div class="mn-cart-empty" id="mnCartEmpty">
            <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M2 3.2c0-.6.5-1.1 1.1-1.1h1.6c.5 0 .9.3 1.1.8L6.4 5H21c.7 0 1.2.7 1 1.3l-2 7.6a2.2 2.2 0 01-2.1 1.6H8.7a2.2 2.2 0 01-2.1-1.7L4.2 4.3H3.1C2.5 4.3 2 3.8 2 3.2z"/>
                <circle cx="9" cy="19.6" r="1.7"/>
                <circle cx="17" cy="19.6" r="1.7"/>
            </svg>

            <strong>Keranjang masih kosong</strong>
            <p>Tekan tombol + pada menu untuk menambahkannya.</p>
        </div>

        <div class="mn-cart-foot">
            <div class="mn-cart-total">
                <span>Total</span>
                <strong id="mnCartTotal">Rp0</strong>
            </div>

            <a href="{{ $linkPesan }}"
               class="mn-checkout disabled"
               id="mnCheckout">
                Pesan Sekarang

                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 12h16m-6-6l6 6-6 6"/>
                </svg>
            </a>
        </div>

    </aside>

    <div class="mn-toast" id="mnToast" role="status" aria-live="polite"></div>

</div>

<script>
(function () {

    var page = document.getElementById('menuPage');

    if (!page) return;

    var cards = [].slice.call(page.querySelectorAll('.mn-card'));

    var catBtns = [].slice.call(
        page.querySelectorAll('.mn-cat-item:not(.mn-fav-item)')
    );

    var search = document.getElementById('mnSearch');
    var count = document.getElementById('mnCount');
    var title = document.getElementById('mnTitle');
    var empty = document.getElementById('mnEmpty');
    var resetB = document.getElementById('mnReset');
    var favFilter = document.getElementById('mnFavFilter');

    var sideToggle = document.getElementById('mnSideToggle');
    var openSide = document.getElementById('mnOpenSide');

    var cartBtn = document.getElementById('mnCartBtn');
    var cartPanel = document.getElementById('mnCart');
    var cartList = document.getElementById('mnCartList');
    var cartEmpty = document.getElementById('mnCartEmpty');
    var cartBadge = document.getElementById('mnCartCount');
    var cartTotal = document.getElementById('mnCartTotal');
    var checkout = document.getElementById('mnCheckout');
    var toast = document.getElementById('mnToast');

    var state = {
        cat: '',
        q: '',
        fav: false
    };

    function isMobile() {
        return window.matchMedia('(max-width: 900px)').matches;
    }

    /* ---------- FILTER PRODUK ---------- */
    function apply(animate) {

        var q = state.q.trim().toLowerCase();
        var shown = 0;

        cards.forEach(function (card) {

            var isFavorite = card.getAttribute('data-favorit') === 'true';

            var ok = (!state.cat || card.getAttribute('data-cat') === state.cat)
                  && (!q || card.getAttribute('data-cari').indexOf(q) !== -1)
                  && (!state.fav || isFavorite);

            card.hidden = !ok;

            if (ok) {
                shown++;

                if (animate) {
                    card.classList.remove('enter');
                    void card.offsetWidth;
                    card.classList.add('enter');
                }
            }
        });

        var activeBtn = catBtns.filter(function (b) {
            return b.getAttribute('data-cat') === state.cat;
        })[0];

        if (state.fav) {
            title.textContent = 'Menu Favorit';
        } else if (activeBtn) {
            title.textContent = activeBtn.getAttribute('title');
        } else {
            title.textContent = 'Semua Menu';
        }

        count.textContent = shown;
        empty.hidden = shown !== 0;

        resetB.hidden = !state.cat && !state.q && !state.fav;
    }

    /* ---------- PILIH KATEGORI ---------- */
    catBtns.forEach(function (btn) {

        btn.addEventListener('click', function () {

            var slug = btn.getAttribute('data-cat');

            state.cat = state.cat === slug ? '' : slug;
            state.fav = false;

            favFilter.classList.remove('on');
            favFilter.setAttribute('aria-pressed', 'false');

            catBtns.forEach(function (b) {

                var on = b.getAttribute('data-cat') === state.cat;

                b.classList.toggle('on', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });

            apply(true);

            if (isMobile()) {
                closeAll();
            }
        });
    });

    /* ---------- FILTER FAVORIT ---------- */
    favFilter.addEventListener('click', function () {

        state.fav = !state.fav;
        state.cat = '';

        catBtns.forEach(function (b) {
            b.classList.remove('on');
            b.setAttribute('aria-pressed', 'false');
        });

        favFilter.classList.toggle('on', state.fav);
        favFilter.setAttribute('aria-pressed', state.fav ? 'true' : 'false');

        apply(true);

        if (isMobile()) {
            closeAll();
        }
    });

    /* ---------- PENCARIAN ---------- */
    search.addEventListener('input', function () {
        state.q = search.value;
        apply(false);
    });

    /* ---------- RESET FILTER ---------- */
    resetB.addEventListener('click', function () {

        state.cat = '';
        state.q = '';
        state.fav = false;

        search.value = '';

        favFilter.classList.remove('on');
        favFilter.setAttribute('aria-pressed', 'false');

        catBtns.forEach(function (b) {
            b.classList.remove('on');
            b.setAttribute('aria-pressed', 'false');
        });

        apply(true);
    });

    /* ---------- SIDEBAR ---------- */
    openSide.addEventListener('click', function () {

        if (isMobile()) {
            closeAll();
            page.classList.add('side-open');
        } else {
            page.classList.remove('sidebar-hidden');
        }
    });

    sideToggle.addEventListener('click', function () {

        if (isMobile()) {
            closeAll();
        } else {
            page.classList.add('sidebar-hidden');
        }
    });

    /* ---------- KERANJANG (disimpan di server / session) ---------- */
    var cart = { items: [], count: 0, total: 0 };
    var timer = null;

    function rupiah(n) {
        return 'Rp' + Number(n).toLocaleString('id-ID');
    }

    function make(tag, cls, text) {

        var el = document.createElement(tag);

        if (cls) {
            el.className = cls;
        }

        if (text !== undefined) {
            el.textContent = text;
        }

        return el;
    }

    function renderCart(data) {

        if (data) {
            cart = data;
            document.dispatchEvent(new CustomEvent('ff:cart', { detail: data }));
        }

        cartList.innerHTML = '';

        cart.items.forEach(function (it) {

            var li = make('li', 'mn-ci');
            var thumb = make('div', 'mn-ci-img');

            if (it.img) {

                var im = document.createElement('img');

                im.src = it.img;
                im.alt = '';

                im.onerror = function () {
                    im.remove();
                };

                thumb.appendChild(im);
            }

            var info = make('div', 'mn-ci-info');

            info.appendChild(make('strong', '', it.name));
            info.appendChild(make('span', '', (it.flash ? '⚡ ' : '') + rupiah(it.price) + (it.issue ? ' · ' + it.issue : '')));

            var step = make('div', 'mn-ci-step');

            var minus = make('button', '', '−');
            minus.type = 'button';
            minus.setAttribute('data-act', 'minus');
            minus.setAttribute('data-k', it.id);
            minus.setAttribute('aria-label', 'Kurangi');

            var num = make('b', '', String(it.qty));

            var plus = make('button', '', '+');
            plus.type = 'button';
            plus.setAttribute('data-act', 'plus');
            plus.setAttribute('data-k', it.id);
            plus.setAttribute('aria-label', 'Tambah');

            step.appendChild(minus);
            step.appendChild(num);
            step.appendChild(plus);

            var del = make('button', 'mn-ci-del', '×');

            del.type = 'button';
            del.setAttribute('data-act', 'del');
            del.setAttribute('data-k', it.id);
            del.setAttribute('aria-label', 'Hapus ' + it.name);

            li.appendChild(thumb);
            li.appendChild(info);
            li.appendChild(step);
            li.appendChild(del);

            cartList.appendChild(li);
        });

        cartBadge.textContent = cart.count;
        cartBadge.hidden = cart.count === 0;

        cartTotal.textContent = rupiah(cart.subtotal || 0);
        cartEmpty.hidden = cart.items.length !== 0;

        checkout.classList.toggle('disabled', cart.items.length === 0);
    }

    function showToast(text) {

        toast.textContent = text;
        toast.classList.add('show');

        clearTimeout(timer);

        timer = setTimeout(function () {
            toast.classList.remove('show');
        }, 1800);
    }

    function fail(err) {
        showToast(err.message || 'Gagal memperbarui keranjang');
    }

    /* ---------- TAMBAH PRODUK KE KERANJANG ---------- */
    cards.forEach(function (card) {

        card.querySelector('.mn-add').addEventListener('click', function (e) {

            var btn = e.currentTarget;
            var k = card.getAttribute('data-id');

            btn.disabled = true;

            window.ff.cart.add(k, 1).then(function (res) {

                renderCart(res);

                btn.classList.remove('bump');
                void btn.offsetWidth;
                btn.classList.add('bump');

                cartBtn.classList.remove('bump');
                void cartBtn.offsetWidth;
                cartBtn.classList.add('bump');

                showToast(card.getAttribute('data-name') + ' ditambahkan');
            }).catch(fail).finally(function () {
                btn.disabled = false;
            });
        });
    });

    /* ---------- UBAH JUMLAH DAN HAPUS KERANJANG ---------- */
    cartList.addEventListener('click', function (e) {

        var b = e.target.closest('[data-act]');

        if (!b) return;

        var k = b.getAttribute('data-k');
        var act = b.getAttribute('data-act');
        var it = cart.items.filter(function (x) { return String(x.id) === String(k); })[0];

        if (!it) return;

        var req;

        if (act === 'plus') req = window.ff.cart.set(k, it.qty + 1);
        if (act === 'minus') req = window.ff.cart.set(k, it.qty - 1);
        if (act === 'del') req = window.ff.cart.remove(k);

        if (req) req.then(renderCart).catch(fail);
    });

    /* ---------- CHECKOUT ---------- */
    checkout.addEventListener('click', function (e) {

        if (checkout.classList.contains('disabled')) {
            e.preventDefault();
        }
    });

    /* ---------- PANEL KERANJANG ---------- */
    function openCart() {

        closeAll();

        page.classList.add('cart-open');
        cartPanel.setAttribute('aria-hidden', 'false');
    }

    function closeAll() {

        page.classList.remove('side-open', 'cart-open');

        cartPanel.setAttribute('aria-hidden', 'true');
    }

    cartBtn.addEventListener('click', openCart);

    document.getElementById('mnCartClose').addEventListener('click', closeAll);
    document.getElementById('mnOverlay').addEventListener('click', closeAll);

    document.addEventListener('keydown', function (e) {

        if (e.key === 'Escape') {
            closeAll();
        }
    });

    window.addEventListener('resize', function () {

        if (!isMobile()) {
            page.classList.remove('side-open');
        }
    });

    // filter awal dari URL (?kategori=...&q=...)
    var initialCat = @json($initialCategory);
    if (initialCat) {
        var initBtn = catBtns.filter(function (b) { return b.getAttribute('data-cat') === initialCat; })[0];
        if (initBtn) {
            state.cat = initialCat;
            initBtn.classList.add('on');
            initBtn.setAttribute('aria-pressed', 'true');
        }
    }
    state.q = search.value || '';

    // saat love diklik ketika filter "Favorit" aktif, kartu yang batal difavoritkan langsung hilang
    document.addEventListener('ff:favorite', function () {
        apply(false);
    });

    window.ff.cart.get().then(renderCart).catch(function () { renderCart(); });
    apply(false);

})();
</script>

@endsection
