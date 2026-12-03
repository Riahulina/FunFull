@extends('layouts.dashboard')
@section('panel_role', 'admin')
@section('panel_name', 'Admin')

@section('panel_sidebar')
    @include('components.dashboard.admin-sidebar')
@endsection
