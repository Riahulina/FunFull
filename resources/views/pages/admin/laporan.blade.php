@extends('layouts.admin')
@section('title', 'Laporan & Analitik - Funfull')
@section('page_title', 'Laporan & Analitik')
@section('page_subtitle', 'Evaluasi perkembangan marketplace')
@section('content')
<div id="ff-admin-app" data-module="laporan" data-admin="{{ auth()->user()->name }}"></div>
<noscript>Aktifkan JavaScript untuk menggunakan panel Admin.</noscript>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-panel.css') }}">
@endpush
@push('scripts')
<script src="{{ asset('js/admin-panel.js') }}" defer></script>
@endpush
