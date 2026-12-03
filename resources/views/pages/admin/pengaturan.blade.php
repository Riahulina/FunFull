@extends('layouts.admin')
@section('title', 'Pengaturan Sistem - Funfull')
@section('page_title', 'Pengaturan Sistem')
@section('page_subtitle', 'Identitas dan kebijakan platform')
@section('content')
<div id="ff-admin-app" data-module="pengaturan" data-admin="{{ auth()->user()->name }}"></div>
<noscript>Aktifkan JavaScript untuk menggunakan panel Admin.</noscript>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-panel.css') }}">
@endpush
@push('scripts')
<script src="{{ asset('js/admin-panel.js') }}" defer></script>
@endpush
