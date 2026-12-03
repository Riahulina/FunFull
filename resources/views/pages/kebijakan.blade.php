@extends('layouts.app')

@section('title', $title.' - Funfull')

@section('content')
{{-- Isi diatur Admin di Pengaturan Sistem › Kebijakan platform --}}
<section class="fx-page">
    <div class="container" style="max-width:820px">
        <a href="/" class="fx-link">← Beranda</a>
        <h1 style="margin-top:12px">{{ $title }}</h1>
        <div class="fx-card" style="white-space:pre-line;line-height:1.7;font-size:15px">{{ $body ?: 'Konten '.$title.' belum diisi oleh Admin.' }}</div>
        <p class="fx-muted" style="margin-top:12px">Pertanyaan? Hubungi {{ $platform['email'] ?? '' }}</p>
    </div>
</section>
@endsection
