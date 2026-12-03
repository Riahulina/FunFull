@extends('layouts.admin')
@section('title', 'Moderasi Ulasan - Funfull')
@section('page_title', 'Moderasi Ulasan')
@section('page_subtitle', 'Tinjau ulasan menu dan ulasan platform Funfull')
@section('content')
<div id="ff-admin-app" data-module="ulasan" data-admin="{{ auth()->user()->name }}"></div>
<noscript>Aktifkan JavaScript untuk menggunakan panel Admin.</noscript>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-panel.css') }}">
@endpush
@push('scripts')
<script src="{{ asset('js/admin-panel.js') }}" defer></script>
@endpush
