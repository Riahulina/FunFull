@extends('layouts.admin')
@section('title', 'Pengaduan & Sengketa - Funfull')
@section('page_title', 'Pengaduan & Sengketa')
@section('page_subtitle', 'Pantau pengaduan dan status refund yang ditangani Seller')
@section('content')
<div id="ff-admin-app" data-module="pengaduan" data-admin="{{ auth()->user()->name }}"></div>
<noscript>Aktifkan JavaScript untuk menggunakan panel Admin.</noscript>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-panel.css') }}">
@endpush
@push('scripts')
<script src="{{ asset('js/admin-panel.js') }}" defer></script>
@endpush
