@extends('layouts.admin')
@section('title', 'Dashboard - Funfull')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Ringkasan aktivitas marketplace')
@section('content')
<div id="ff-admin-app" data-module="dashboard" data-admin="{{ auth()->user()->name }}"></div>
<noscript>Aktifkan JavaScript untuk menggunakan panel Admin.</noscript>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-panel.css') }}">
@endpush
@push('scripts')
<script src="{{ asset('js/admin-panel.js') }}" defer></script>
@endpush
