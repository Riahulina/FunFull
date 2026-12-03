@extends('layouts.app')

@section('title', 'Status Toko - Funfull')

@section('content')
@php
    $status = $store?->status ?? 'menunggu';
    $map = [
        'menunggu' => ['⏳', 'Pendaftaran sedang diverifikasi', 'Admin Funfull sedang meninjau data tokomu. Kamu akan mendapat notifikasi setelah disetujui.'],
        'ditolak' => ['✖', 'Pendaftaran toko ditolak', 'Silakan hubungi layanan bantuan Funfull untuk informasi lebih lanjut.'],
        'ditangguhkan' => ['⚠', 'Toko ditangguhkan', 'Tokomu sementara tidak tampil di katalog dan panel Seller dikunci.'],
    ];
    [$icon, $title, $desc] = $map[$status] ?? $map['menunggu'];
@endphp
<section class="fx-center">
    <div class="fx-card">
        <div class="fx-status-ico">{{ $icon }}</div>
        <h2>{{ $title }}</h2>
        @if ($store)
            <p style="margin:8px 0"><strong>{{ $store->name }}</strong> · {{ $store->main_category }}</p>
        @endif
        <p class="fx-muted" style="font-size:14px">{{ $desc }}</p>
        @if ($store?->status_reason && $status !== 'menunggu')
            <div class="fx-alert info" style="margin-top:14px;text-align:left">Catatan Admin: {{ $store->status_reason }}</div>
        @endif
        <div style="display:flex;gap:10px;justify-content:center;margin-top:18px;flex-wrap:wrap">
            <a href="{{ route('seller.status') }}" class="fx-btn ghost">Cek ulang status</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="fx-btn">Keluar</button></form>
        </div>
    </div>
</section>
@endsection
