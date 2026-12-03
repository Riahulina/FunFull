@props([
    'eyebrow' => 'Ringkasan Hari Ini',
    'title' => 'Selamat Datang!',
    'subtitle' => '',
])

<section class="ds-banner">
    <div class="ds-banner-body">
        @if (!request()->is('admin', 'admin/dashboard', 'seller', 'seller/dashboard'))
            <span class="ds-banner-eyebrow">{{ $eyebrow }}</span>
        @endif
        <h2>{{ $title }}</h2>
        @if ($subtitle)
            <p>{{ $subtitle }}</p>
        @endif
    </div>

    @if (trim($slot) !== '')
        <div class="ds-banner-actions">
            {{ $slot }}
        </div>
    @endif

    {{-- Motif blob organik khas Funfull (hijau & kuning emas) --}}
    <svg class="ds-banner-blobs" viewBox="0 0 220 160" fill="none" aria-hidden="true">
        <path d="M168 18c26-6 46 14 42 40-3 22-8 42-28 52-22 11-50 4-57-20-6-23 14-65 43-72z" fill="#FFF7D6" opacity=".7"/>
        <path d="M92 54c22-14 52-4 58 22 5 22-4 49-28 57-24 8-52-6-55-31-3-22 6-36 25-48z" fill="#156137"/>
        <path d="M142 28c24-12 56-1 62 25 6 24-6 54-32 62-26 8-56-8-59-35-2-24 8-41 29-52z" fill="#E8B50A"/>
    </svg>
</section>
