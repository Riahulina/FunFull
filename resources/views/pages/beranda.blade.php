@extends('layouts.app')

@section('title', 'Beranda - Funfull')

@section('content')

<script>document.documentElement.classList.add('hm-js');</script>

@php
    $linkMenu = route('catalog');

    // Kartu kategori diarahkan ke filter katalog
    $kategori = [
        ['nama' => 'Sweet', 'href' => '/katalog-menu?kategori=camilan', 'deskripsi' => 'Menawarkan cita rasa manis yang memanjakan lidah.'],
        ['nama' => 'Tasty', 'href' => '/katalog-menu?kategori=makanan-utama', 'deskripsi' => 'Menghadirkan rasa lezat yang bikin ketagihan.'],
        ['nama' => 'Drink', 'href' => '/katalog-menu?kategori=minuman', 'deskripsi' => 'Menyajikan minuman segar untuk menemani setiap suasana.'],
    ];
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
@endphp

<div class="home-page">
    <div class="hm-wrap">

        {{-- ================= HERO ================= --}}
        <section class="hm-hero">

            <div class="hm-hero-text">
                <h1>Pesan Makanan Favoritmu dengan Mudah</h1>

                <p>Pilih menu lezat, pesan sekarang, dan nikmati di tempat atau dibawa pulang.</p>

                <a href="{{ $linkMenu }}" class="hm-btn">
                    Pesan Sekarang
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6l6 6-6 6"/></svg>
                </a>
            </div>

            <div class="hm-hero-media">
                <img
                    src="https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=1000&auto=format&fit=crop&q=85"
                    alt="Makanan lezat Funfull"
                    onerror="this.remove()"
                >
            </div>

        </section>

        {{-- ================= KATEGORI ================= --}}
        <section class="hm-section" id="kategori">

            <h2 class="hm-title">Kuliner sesuai seleramu</h2>

            <div class="hm-grid">
                @foreach($kategori as $item)
                    <x-kartu-kategori
                        :nama="$item['nama']"
                        :deskripsi="$item['deskripsi']"
                        :href="$item['href']"
                        :delay="$loop->index * 0.12"
                    />
                @endforeach
            </div>

        </section>

        {{-- ================= FLASH SALE ================= --}}
        @if ($flashSales->isNotEmpty())
            <section class="fx-section" id="flash-sale">
                <div class="fx-head">
                    <div class="fx-flash-banner">
                        <span class="fx-flash-badge">⚡ FLASH SALE</span>
                        <span class="fx-muted">Berakhir dalam</span>
                        <span class="fx-countdown" data-countdown="{{ $flashSales->min('ends_at')->toIso8601String() }}"><b>00</b><b>00</b><b>00</b></span>
                    </div>
                    <a href="/promo#flash-sale" class="fx-link">Lihat semua →</a>
                </div>
                @include('components.flash-sale-grid', ['items' => $flashSales->take(4)])
            </section>
        @endif

        {{-- ================= MENU POPULER ================= --}}
        @if ($popular->isNotEmpty())
            <section class="fx-section">
                <div class="fx-head">
                    <div>
                        <h2>Menu paling laris</h2>
                        <p>Pilihan favorit pelanggan Funfull minggu ini.</p>
                    </div>
                    <a href="{{ $linkMenu }}" class="fx-link">Semua menu →</a>
                </div>
                <div class="fx-flash-grid">
                    @foreach ($popular as $p)
                        <a href="{{ route('menu.show', $p) }}" class="fx-fcard" style="text-decoration:none">
                            <div class="fx-fcard-img">
                                <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" loading="lazy" onerror="this.remove()">
                                @if ($p->discountPercent() > 0)<span class="fx-off">-{{ $p->discountPercent() }}%</span>@endif
                            </div>
                            <div class="fx-fcard-body">
                                <h3>{{ $p->name }}</h3>
                                <span class="fx-store">{{ $p->store->name }} · ★ {{ number_format($p->rating_avg, 1) }}</span>
                                <div class="fx-price">
                                    <strong style="color:var(--fx-ink)">{{ $rp($p->effectivePrice()) }}</strong>
                                    @if ($p->displayComparePrice())<del>{{ $rp($p->displayComparePrice()) }}</del>@endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- ================= ULASAN PLATFORM ================= --}}
        <section class="fx-section" id="ulasan-platform">
            <div class="fx-head">
                <div>
                    <h2>Kata mereka tentang Funfull</h2>
                    @if ($platformStats && $platformStats->c > 0)
                        <div class="fx-rating-sum" style="margin-top:6px">
                            <strong>{{ number_format($platformStats->a, 1) }}</strong>
                            <span class="fx-stars">{{ str_repeat('★', (int) round($platformStats->a)) }}</span>
                            <span class="fx-muted">dari {{ $platformStats->c }} ulasan</span>
                        </div>
                    @else
                        <p>Jadilah yang pertama memberi ulasan untuk Funfull.</p>
                    @endif
                </div>
                @auth
                    @unless (auth()->user()->isAdmin())
                        <a href="/profil#ulasan-platform" class="fx-btn sm">Tulis ulasan</a>
                    @endunless
                @else
                    <a href="{{ route('login') }}" class="fx-btn sm">Masuk untuk mengulas</a>
                @endauth
            </div>

            @if ($platformReviews->isNotEmpty())
                <div class="fx-review-grid">
                    @foreach ($platformReviews as $rv)
                        <article class="fx-review">
                            <div class="fx-who">
                                <span class="fx-ava">{{ strtoupper(mb_substr($rv->user->name, 0, 2)) }}</span>
                                <div>
                                    <strong>{{ $rv->user->name }}</strong>
                                    <div class="fx-muted">{{ $rv->user->roleLabel() }} · {{ $rv->created_at->translatedFormat('d M Y') }}</div>
                                </div>
                            </div>
                            <span class="fx-stars">{{ str_repeat('★', $rv->rating) }}{{ str_repeat('☆', 5 - $rv->rating) }}</span>
                            @if ($rv->title)<strong>{{ $rv->title }}</strong>@endif
                            <p>{{ $rv->comment }}</p>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- ================= AJAKAN SELLER ================= --}}
        @guest
            <section class="fx-section">
                <div class="fx-card" style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;background:#FFF7D6">
                    <div>
                        <h2>Punya usaha kuliner?</h2>
                        <p class="fx-muted" style="font-size:14px">Daftarkan tokomu di Funfull dan jangkau lebih banyak pelanggan.</p>
                    </div>
                    <a href="{{ route('seller.register') }}" class="fx-btn green">Daftar jadi Seller</a>
                </div>
            </section>
        @endguest

    </div>
</div>

<script>
(function () {
    var items = document.querySelectorAll('.hm-reveal');
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!('IntersectionObserver' in window) || reduce) {
        items.forEach(function (el) { el.classList.add('in'); });
        return;
    }

    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
            if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
        });
    }, { threshold: 0.2 });

    items.forEach(function (el) { io.observe(el); });
})();
</script>

@endsection