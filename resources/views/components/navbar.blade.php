<nav class="funfull-navbar" id="funfullNavbar">
    <div class="navbar-container">

        <!-- LOGO -->
        <a href="/" class="navbar-logo" aria-label="Funfull - Beranda">
            <span class="logo-text"><b>Fun</b><i>full</i></span>
            <svg class="logo-swoosh" viewBox="0 0 100 14" fill="none" aria-hidden="true">
                <path d="M3 5c20 8 52 9 90-2" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
            </svg>
        </a>

        <!-- NAVIGATION MENU -->
        <div class="navbar-menu" id="navbarMenu">
            <a href="/" class="nav-link {{ request()->is('/') ? 'active' : '' }}"
               @if(request()->is('/')) aria-current="page" @endif>
                Beranda
            </a>

            <a href="/katalog-menu" class="nav-link {{ request()->is('katalog-menu*') ? 'active' : '' }}"
               @if(request()->is('katalog-menu*')) aria-current="page" @endif>
                Menu
            </a>

            <a href="/promo" class="nav-link {{ request()->is('promo*') ? 'active' : '' }}"
               @if(request()->is('promo*')) aria-current="page" @endif>
                Promo
            </a>

            <a href="/riwayat-pesanan" class="nav-link {{ request()->is('riwayat-pesanan*') ? 'active' : '' }}"
               @if(request()->is('riwayat-pesanan*')) aria-current="page" @endif>
                Pesanan Saya
            </a>
        </div>

        <!-- NAVBAR ACTIONS -->
        <div class="navbar-actions">

            <!-- KERANJANG -->
            <a href="/keranjang" class="navbar-icon" aria-label="Keranjang" title="Keranjang" style="position:relative">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M2 3.2c0-.6.5-1.1 1.1-1.1h1.6c.5 0 .9.3 1.1.8L6.4 5H21c.7 0 1.2.7 1 1.3l-2 7.6a2.2 2.2 0 01-2.1 1.6H8.7a2.2 2.2 0 01-2.1-1.7L4.2 4.3H3.1C2.5 4.3 2 3.8 2 3.2z"/>
                    <circle cx="9" cy="19.6" r="1.7"/><circle cx="17" cy="19.6" r="1.7"/>
                </svg>
                <span data-cart-count style="position:absolute;top:-4px;right:-6px;min-width:18px;height:18px;padding:0 5px;border-radius:999px;background:#D91E2A;color:#fff;font-size:11px;font-weight:800;display:grid;place-items:center" @if(!$navCartCount) hidden @endif>{{ $navCartCount }}</span>
            </a>

            <!-- NOTIFICATION -->
            <div class="fx-notif-wrap">
                <button type="button" class="navbar-icon notification-btn" aria-label="Notifikasi" data-notif-toggle data-auth="{{ auth()->check() ? '1' : '0' }}">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 2.5a1.5 1.5 0 0 1 1.5 1.5v.6A6.5 6.5 0 0 1 18.5 11v3.3c0 .5.2 1 .6 1.4l1 1c.9.9.3 2.3-1 2.3H4.9c-1.3 0-1.9-1.5-1-2.3l1-1c.4-.4.6-.9.6-1.4V11a6.5 6.5 0 0 1 5-6.4V4A1.5 1.5 0 0 1 12 2.5Z"/>
                        <path d="M9.5 20.5a2.5 2.5 0 0 0 5 0h-5Z"/>
                    </svg>
                    <span class="notification-dot" @if(!$navUnread) hidden @endif></span>
                </button>
                @auth
                <div class="fx-notif-panel" id="fxNotifPanel" hidden>
                    <header><span>Notifikasi</span><button type="button" data-notif-read>Tandai semua dibaca</button></header>
                    <div data-notif-list><div class="fx-notif-empty">Memuat…</div></div>
                </div>
                @endauth
            </div>

            <!-- USER PROFILE -->
            @auth
            <a href="{{ auth()->user()->isCustomer() ? route('profile') : route('dashboard') }}" class="navbar-profile" aria-label="Profil {{ auth()->user()->name }}" title="{{ auth()->user()->name }}">
            @else
            <a href="{{ route('login') }}" class="navbar-profile" aria-label="Masuk" title="Masuk">
            @endauth
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="9" r="3.6" fill="currentColor"/>
                    <path d="M5.2 19.2c.9-3 3.4-4.6 6.8-4.6s5.9 1.6 6.8 4.6" fill="currentColor"/>
                </svg>
            </a>

            <!-- MOBILE MENU BUTTON -->
            <button type="button" class="mobile-menu-toggle"
                id="mobileMenuToggle" aria-label="Buka menu navigasi"
                aria-expanded="false" aria-controls="navbarMenu">

                <svg class="ico-menu" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                    <path d="M4 7h16"/>
                    <path d="M4 12h16"/>
                    <path d="M4 17h16"/>
                </svg>

                <svg class="ico-close" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                    <path d="M6 6l12 12"/>
                    <path d="M18 6L6 18"/>
                </svg>

            </button>

        </div>

    </div>
</nav>

<!-- MOBILE NAVIGATION SCRIPT -->
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const navbar = document.getElementById('funfullNavbar');
        const toggle = document.getElementById('mobileMenuToggle');
        const menu = document.getElementById('navbarMenu');

        function setOpen(open) {
            menu.classList.toggle('show', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
        }

        if (toggle && menu) {
            toggle.addEventListener('click', function (e) {
                e.stopPropagation();
                setOpen(!menu.classList.contains('show'));
            });

            menu.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () { setOpen(false); });
            });

            document.addEventListener('click', function (e) {
                if (!menu.contains(e.target) && !toggle.contains(e.target)) setOpen(false);
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') setOpen(false);
            });

            window.addEventListener('resize', function () {
                if (window.innerWidth > 860) setOpen(false);
            });
        }

        /* bayangan menebal saat halaman di-scroll */
        if (navbar) {
            const onScroll = function () {
                navbar.classList.toggle('scrolled', window.scrollY > 8);
            };
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });
        }
    });
</script>
@endpush