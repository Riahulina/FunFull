
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Funfull - Pesan makanan favoritmu dengan mudah.">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', ($platform['nama'] ?? 'Funfull').' - Food Ordering')</title>

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Global CSS -->
    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    <link rel="stylesheet" href="{{ asset('css/funfull-extra.css') }}">
    <script src="{{ asset('js/funfull.js') }}"></script>

    <!-- Additional CSS -->
    @stack('styles')
</head>
<body>

    <!-- Navbar -->
    @if (!request()->is(
        'login',
        'registrasi',
        'keranjang',
        'data-pemesanan',
        'pembayaran'
    ))
        @include('components.navbar')
    @endif

    <!-- Pesan status / error dari server -->
    @include('components.flash')

    <!-- Main Content -->
    <main>
        @yield('content')
    </main>

    <!-- Footer -->
    @include('components.footer')

    <!-- Additional JavaScript -->
    @stack('scripts')

</body>
</html>
