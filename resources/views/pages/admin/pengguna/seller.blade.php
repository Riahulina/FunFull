@extends('layouts.admin')
@section('title', 'Manajemen Seller - Funfull')
@section('page_title', 'Manajemen Seller')
@section('page_subtitle', 'Verifikasi pendaftaran dan pengawasan mitra toko')
@section('content')
<div id="ff-admin-app" data-module="seller" data-admin="{{ auth()->user()->name }}"></div>
<noscript>Aktifkan JavaScript untuk menggunakan panel Admin.</noscript>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-panel.css') }}">
@endpush
@push('scripts')
<script src="{{ asset('js/admin-panel.js') }}" defer></script>
@endpush
