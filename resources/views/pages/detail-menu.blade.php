
@extends('layouts.app')

@section('title', 'Detail Menu - Funfull')

@section('content')

@php
    // $product, $reviews, $rekomendasi, $isFavorite, $reported dari CatalogController@show
    $flash = $product->activeFlashSale;
    $hargaLama = $product->displayComparePrice();
    $bisa = $product->isOrderable();
    $maxQty = max(1, min($product->stock, $flash ? min($flash->remaining(), $flash->max_per_order) : 50));
    $produkDetail = [
        'nama' => $product->name,
        'kategori' => $product->category?->name ?? 'Menu',
        'deskripsi' => $product->description ?: 'Menu pilihan dari '.$product->store->name.'.',
        'harga' => $product->effectivePrice(),
        'harga_lama' => $hargaLama,
        'gambar' => $product->imageUrl(),
        'badge' => $flash ? '⚡ Flash Sale' : ($product->badge ?: ($product->sold_count >= 50 ? 'Best Seller' : null)),
        'ketersediaan' => $bisa ? 'Tersedia · stok '.$product->stock.' porsi' : ($product->store->is_open ? 'Stok habis' : 'Toko sedang tutup'),
    ];
    $isCustomer = auth()->check() && auth()->user()->isCustomer();
@endphp

{{-- BREADCRUMB --}}
<section class="detail-breadcrumb">
    <div class="container">
        <a href="/">Beranda</a>
        <span>/</span>
        <a href="/katalog-menu">Katalog Menu</a>
        <span>/</span>
        <span class="breadcrumb-current">{{ $produkDetail['nama'] }}</span>
    </div>
</section>


{{-- PRODUCT DETAIL --}}
<section class="detail-section">
    <div class="container">

        <div class="detail-product-layout">

            {{-- PRODUCT IMAGE --}}
            <div class="detail-image-wrapper">

                <div class="detail-main-image">
                    <img
                        src="{{ $produkDetail['gambar'] }}"
                        alt="{{ $produkDetail['nama'] }}"
                    >

                    @if ($produkDetail['badge'])
                        <span class="detail-image-badge">
                            {{ $produkDetail['badge'] }}
                        </span>
                    @endif
                </div>

                <div class="detail-image-caption">
                    <span>✦</span>
                    Dibuat dengan pilihan bahan berkualitas
                </div>

            </div>


            {{-- PRODUCT INFORMATION --}}
            <div class="detail-product-info">

                <span class="detail-category">
                    {{ $produkDetail['kategori'] }}
                </span>

                <h1>{{ $produkDetail['nama'] }}</h1>

                <div class="detail-availability" @unless($bisa) style="color:#D91E2A" @endunless>
                    <span class="availability-dot" @unless($bisa) style="background:#D91E2A" @endunless></span>
                    {{ $produkDetail['ketersediaan'] }}
                </div>

                <p class="fx-muted" style="margin:-4px 0 10px">
                    Dijual oleh <strong>{{ $product->store->name }}</strong>
                    · ★ {{ number_format($product->rating_avg, 1) }} ({{ $product->rating_count }} ulasan)
                    · {{ $product->sold_count }} terjual
                </p>

                @if ($flash)
                    <div class="fx-flash-banner" style="margin-bottom:12px">
                        <span class="fx-flash-badge">⚡ FLASH SALE</span>
                        <span class="fx-countdown" data-countdown="{{ $flash->ends_at->toIso8601String() }}"><b>00</b><b>00</b><b>00</b></span>
                        <span class="fx-muted">Sisa {{ $flash->remaining() }} porsi · maks {{ $flash->max_per_order }}/pesanan</span>
                    </div>
                @endif

                <p class="detail-description">
                    {{ $produkDetail['deskripsi'] }}
                </p>

                <div class="detail-price-wrapper">
                    @if ($produkDetail['harga_lama'])
                        <span class="detail-old-price">
                            Rp{{ number_format($produkDetail['harga_lama'], 0, ',', '.') }}
                        </span>
                    @endif

                    <strong class="detail-price">
                        Rp{{ number_format($produkDetail['harga'], 0, ',', '.') }}
                    </strong>
                </div>

                <div class="detail-divider"></div>

                {{-- QUANTITY --}}
                <div class="detail-quantity">
                    <span>Jumlah Pesanan</span>

                    <div class="quantity-control" data-max="{{ $maxQty }}">
                        <button type="button" data-qty="-1" @disabled(!$bisa)>−</button>
                        <span id="detailQty">1</span>
                        <button type="button" data-qty="1" @disabled(!$bisa)>+</button>
                    </div>
                </div>

                {{-- ACTION --}}
                <div class="detail-actions">
                    <button type="button" class="btn btn-primary detail-add-button" data-add-cart="{{ $product->id }}" data-qty-from="#detailQty" @disabled(!$bisa) style="border:0;cursor:pointer">
                        <span>＋</span>
                        Tambah ke Keranjang
                    </button>

                    <button type="button" class="detail-back-button fx-fav-btn {{ $isFavorite ? 'on' : '' }}" data-favorite="{{ $product->id }}" data-auth="{{ $isCustomer ? '1' : '0' }}" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}">
                        <svg class="fx-heart" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z"/></svg>
                        <span data-fav-label>{{ $isFavorite ? 'Favorit' : 'Simpan' }}</span>
                    </button>

                    <a href="/katalog-menu" class="detail-back-button">
                        Kembali ke Menu
                    </a>
                </div>

                <div class="detail-note">
                    <span>♡</span>
                    <p>Temukan makanan favoritmu dan nikmati setiap rasanya!</p>
                </div>

                @if ($isCustomer)
                    <details class="fx-details" style="margin-top:14px">
                        <summary>{{ $reported ? '✓ Kamu sudah melaporkan menu ini' : 'Laporkan menu ini' }}</summary>
                        <form method="POST" action="{{ route('menu.report', $product) }}" class="fx-form" style="margin-top:10px">
                            @csrf
                            <textarea name="reason" class="fx-textarea" required minlength="5" maxlength="500" placeholder="Contoh: foto/deskripsi tidak sesuai, harga menyesatkan, dll."></textarea>
                            <button type="submit" class="fx-btn sm red" style="justify-self:start">Kirim laporan</button>
                        </form>
                    </details>
                @endif

            </div>

        </div>

    </div>
</section>


{{-- ULASAN MENU --}}
<section class="detail-recommendation section" style="padding-bottom:0">
    <div class="container">
        <div class="fx-head">
            <div>
                <h2>Ulasan Pelanggan</h2>
                <p>{{ $product->rating_count }} ulasan · rata-rata ★ {{ number_format($product->rating_avg, 1) }}</p>
            </div>
        </div>
        @if ($reviews->isEmpty())
            <p class="fx-muted">Belum ada ulasan untuk menu ini.</p>
        @else
            <div class="fx-review-grid">
                @foreach ($reviews as $rv)
                    <article class="fx-review">
                        <div class="fx-who">
                            <span class="fx-ava">{{ strtoupper(mb_substr($rv->user->name, 0, 2)) }}</span>
                            <div>
                                <strong>{{ $rv->user->name }}</strong>
                                <div class="fx-muted">{{ $rv->created_at->translatedFormat('d M Y') }}</div>
                            </div>
                        </div>
                        <span class="fx-stars">{{ str_repeat('★', $rv->rating) }}{{ str_repeat('☆', 5 - $rv->rating) }}</span>
                        @if ($rv->comment)<p>{{ $rv->comment }}</p>@endif
                        @if ($rv->reply)
                            <div class="fx-reply"><b>Balasan {{ $product->store->name }}:</b><br>{{ $rv->reply }}</div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- RECOMMENDATION --}}
<section class="detail-recommendation section">
    <div class="container">

        <div class="section-heading">
            <span class="detail-recommendation-eyebrow">
                YOU MAY ALSO LIKE
            </span>

            <h2>Menu Lainnya</h2>

            <p>Mungkin kamu juga akan menyukai menu berikut.</p>
        </div>

        <div class="catalog-product-grid">

            @foreach ($rekomendasi as $item)
                @include('components.kartu-produk', [
                    'href' => route('menu.show', $item),
                    'nama' => $item->name,
                    'kategori' => $item->category?->name ?? 'Menu',
                    'deskripsi' => $item->description,
                    'harga' => $item->effectivePrice(),
                    'harga_lama' => $item->displayComparePrice(),
                    'gambar' => $item->imageUrl(),
                    'badge' => $item->activeFlashSale ? 'Flash Sale' : $item->badge,
                ])
            @endforeach

        </div>

    </div>
</section>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var box = document.querySelector('.quantity-control[data-max]');
    if (!box) return;
    var max = parseInt(box.dataset.max, 10) || 1;
    var out = document.getElementById('detailQty');
    box.addEventListener('click', function (e) {
        var b = e.target.closest('[data-qty]');
        if (!b) return;
        var v = Math.min(max, Math.max(1, (parseInt(out.textContent, 10) || 1) + parseInt(b.dataset.qty, 10)));
        out.textContent = v;
    });
    document.addEventListener('ff:favorite', function (e) {
        var label = e.detail.button.querySelector('[data-fav-label]');
        if (label) label.textContent = e.detail.favorited ? 'Favorit' : 'Simpan';
    });
});
</script>
@endpush