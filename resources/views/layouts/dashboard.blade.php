<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Funfull - Panel @yield('panel_name', 'Dashboard')">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard - Funfull')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    <link rel="stylesheet" href="{{ asset('css/panel.css') }}">
    @stack('styles')
</head>
<body class="ff-dash ff-panel-@yield('panel_role')">

    @yield('panel_sidebar')

    <div class="ds-sidebar-backdrop" id="dsSidebarBackdrop"></div>

    <div class="ds-main">
        {{-- TOPBAR --}}
        <header class="ds-topbar">
            <div class="ds-topbar-left">
                <button type="button" class="ds-menu-btn" id="dsMenuBtn" aria-label="Buka menu navigasi">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" width="20" height="20">
                        <path d="M4 7h16M4 12h16M4 17h16"/>
                    </svg>
                </button>

                <div class="ds-page-head">
                    <h1>@yield('page_title', 'Dashboard')</h1>
                    @hasSection('page_subtitle')
                        <p>@yield('page_subtitle')</p>
                    @endif
                </div>
            </div>

        </header>

        {{-- MAIN CONTENT --}}
        <main class="ds-content">
            @yield('content')
        </main>
    </div>

    {{-- TOAST CONTAINER --}}
    <div class="ds-toast-wrap" id="dsToastWrap" aria-live="polite"></div>

    <script>
        (function () {
            const sidebar = document.getElementById('dsSidebar');
            const backdrop = document.getElementById('dsSidebarBackdrop');
            const openBtn = document.getElementById('dsMenuBtn');
            const closeBtn = document.getElementById('dsSidebarClose');

            function setSidebar(open) {
                if (!sidebar || !backdrop) return;
                sidebar.classList.toggle('is-open', open);
                backdrop.classList.toggle('is-open', open);
                document.body.style.overflow = open ? 'hidden' : '';
            }

            if (openBtn) openBtn.addEventListener('click', () => setSidebar(true));
            if (closeBtn) closeBtn.addEventListener('click', () => setSidebar(false));
            if (backdrop) backdrop.addEventListener('click', () => setSidebar(false));

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    setSidebar(false);
                    document.querySelectorAll('.ds-modal:not([hidden])').forEach(m => m.hidden = true);
                }
            });

            // Accordion dropdown untuk sidebar Admin
            document.querySelectorAll('[data-ds-accordion]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const group = btn.closest('.ds-nav-group');
                    const sub = group ? group.querySelector('.ds-submenu') : null;
                    if (!group || !sub) return;
                    const willOpen = !group.classList.contains('is-open');
                    group.classList.toggle('is-open', willOpen);
                    sub.hidden = !willOpen;
                    btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                });
            });
        })();

        window.funfullToast = function (message) {
            const wrap = document.getElementById('dsToastWrap');
            if (!wrap) return;
            const el = document.createElement('div');
            el.className = 'ds-toast';
            el.innerHTML = '<span class="ds-toast-dot"></span><span></span>';
            el.querySelector('span:last-child').textContent = message;
            wrap.appendChild(el);
            setTimeout(() => el.remove(), 3200);
        };

        window.funfullOpenModal = function (id) {
            const modal = document.getElementById(id);
            if (modal) modal.hidden = false;
        };

        window.funfullCloseModal = function (id) {
            const modal = document.getElementById(id);
            if (modal) modal.hidden = true;
        };

        document.addEventListener('click', function (e) {
            if (e.target.classList && e.target.classList.contains('ds-modal')) {
                e.target.hidden = true;
            }
        });
    </script>

    <script src="{{ asset('js/funfull.js') }}"></script>
    @php
        $flashMessages = array_filter([session('status'), ...$errors->all()]);
    @endphp
    @if ($flashMessages)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                @foreach ($flashMessages as $msg)
                    window.funfullToast(@json($msg));
                @endforeach
            });
        </script>
    @endif

    @stack('scripts')
</body>
</html>
