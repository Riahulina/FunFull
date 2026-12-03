@props([
    'nama',
    'deskripsi' => '',
    'href'      => '#',
    'icon'      => null,
    'delay'     => 0,
    'gambar'    => null,
    'warna'     => '',
])

@php
    $paths = [
        'sweet' => '<path d="M6.5 11a5.5 5.5 0 1111 0z"/><path d="M7.5 11l4.5 10 4.5-10"/><circle cx="12" cy="3.2" r="1"/>',
        'tasty' => '<path d="M4.5 11a7.5 5.5 0 0115 0z"/><path d="M3.5 14.5c1.5 1 2.5 1 4 0s2.5-1 4 0 2.5 1 4 0 2.5-1 4 0"/><path d="M4.5 17.5h15a2.5 2.5 0 01-2.5 2.5H7a2.5 2.5 0 01-2.5-2.5z"/>',
        'drink' => '<path d="M6.5 8h11l-1.2 11.2a2 2 0 01-2 1.8H9.7a2 2 0 01-2-1.8L6.5 8z"/><path d="M5.5 8h13"/><path d="M13 8l1.6-5.5 2.4-.5"/>',
        'other' => '<path d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/><path d="M6 6h.008v.008H6V6z"/>',
    ];

    $key = $icon ?? strtolower((string) $nama);
    $svg = $paths[$key] ?? $paths['other'];
@endphp

<a href="{{ $href }}"
   class="hm-card hm-reveal {{ $warna }}"
   style="--d: {{ $delay }}s"
   aria-label="Kategori {{ $nama }}">

    <h3>{{ $nama }}</h3>

    <span class="hm-card-ico" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">{!! $svg !!}</svg>
    </span>

    <p>{{ $deskripsi }}</p>
</a>