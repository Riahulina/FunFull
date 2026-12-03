@extends('layouts.admin')
@section('title', 'Log Aktivitas - Funfull')
@section('page_title', 'Aktivitas Pengguna')
@section('page_subtitle', 'Audit aktivitas seluruh pengguna: login, transaksi, ulasan, moderasi')
@section('content')
    <div id="ff-admin-app" data-module="aktivitas" data-admin="{{ auth()->user()->name }}"></div>
    <noscript>Aktifkan JavaScript untuk menggunakan panel Admin.</noscript>
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-panel.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/admin-panel.js') }}" defer></script>
@endpush
