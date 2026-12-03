@php
    $icons = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
        'orders'    => '<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>',
        'menu'      => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
        'category'  => '<path d="M4 7h6v6H4zM14 7h6v6h-6zM4 17h6v4H4zM14 17h6v4h-6z" transform="translate(0 -2)"/>',
        'promo'     => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
        'report'    => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'review'    => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'users'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    ];

@endphp

<aside class="ds-sidebar" id="dsSidebar" aria-label="Navigasi {{ $isAdmin ? 'Admin' : 'Seller' }}">
    {{-- Brand --}}
    <div class="ds-brand-wrap">
        <a href="{{ $isAdmin ? '/admin' : '/seller' }}" class="ds-brand">
            <span class="ds-logo">
                <span class="ds-logo-text"><b>Fun</b><i>full</i></span>
                <svg class="ds-logo-swoosh" viewBox="0 0 100 14" fill="none" aria-hidden="true">
                    <path d="M3 5c20 8 52 9 90-2" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                </svg>
            </span>
        </a>

        <button type="button" class="ds-sidebar-close" id="dsSidebarClose" aria-label="Tutup menu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" width="18" height="18">
                <path d="M6 6l12 12M18 6L6 18"/>
            </svg>
        </button>
    </div>

    {{-- Menu Navigasi --}}
    <nav class="ds-nav">


        @foreach ($menuItems as $item)
            @php
                $isActive = request()->is(...($item['match'] ?? []));
                $hasChildren = !empty($item['children']);
                $isDefaultOpen = $isAdmin && request()->is('admin', 'admin/dashboard') && $item['label'] === 'Kelola Pengguna';
            @endphp

            @if ($hasChildren)
                <div class="ds-nav-group {{ $isActive ? 'is-open is-active' : ($isDefaultOpen ? 'is-open' : '') }}">
                    <button
                        type="button"
                        class="ds-nav-toggle"
                        data-ds-accordion
                        aria-expanded="{{ ($isActive || $isDefaultOpen) ? 'true' : 'false' }}"
                    >
                        <svg class="ds-nav-ico" viewBox="0 0 24 24">{!! $icons[$item['icon']] ?? '' !!}</svg>
                        <span class="ds-nav-label">{{ $item['label'] }}</span>
                        <svg class="ds-nav-chevron" viewBox="0 0 24 24">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </button>

                    <div class="ds-submenu" @if(!$isActive && !$isDefaultOpen) hidden @endif>
                        @foreach ($item['children'] as $child)
                            @php
                                $childActive = request()->is(...$child['match']);
                            @endphp
                            <a href="{{ $child['href'] }}" class="ds-sublink {{ $childActive ? 'is-active' : '' }}">
                                {{ $child['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @else
                <a href="{{ $item['href'] }}" class="ds-nav-link {{ $isActive ? 'is-active' : '' }}">
                    <svg class="ds-nav-ico" viewBox="0 0 24 24">{!! $icons[$item['icon']] ?? '' !!}</svg>
                    <span class="ds-nav-label">{{ $item['label'] }}</span>
                    @if (!empty($item['badge']))
                        <span class="ds-nav-badge">{{ $item['badge'] }}</span>
                    @endif
                </a>
            @endif
        @endforeach
    </nav>

    {{-- Footer Keluar --}}
    <div class="ds-sidebar-foot">
        <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="ds-logout-btn">
            <svg class="ds-nav-ico" viewBox="0 0 24 24">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
            <span>Keluar</span>
        </button>
        </form>
    </div>
</aside>
