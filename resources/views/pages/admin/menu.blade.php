@extends('layouts.admin')
@section('title', 'Moderasi Produk - Funfull')
@section('page_title', 'Moderasi Produk')
@section('page_subtitle', 'Pengawasan katalog publik')
@section('content')
<div id="ff-admin-app" data-module="produk" data-admin="{{ auth()->user()->name }}"></div>
<noscript>Aktifkan JavaScript untuk menggunakan panel Admin.</noscript>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-panel.css') }}">
@endpush
@push('scripts')
<script src="{{ asset('js/admin-panel.js') }}" defer></script>
@endpush
