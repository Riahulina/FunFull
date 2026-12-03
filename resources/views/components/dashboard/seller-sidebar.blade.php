@php
    $sellerMenu = [
        ['label' => 'Dashboard', 'href' => '/seller', 'match' => ['seller', 'seller/dashboard'], 'icon' => 'dashboard'],
        ['label' => 'Pesanan Masuk', 'href' => '/seller/pesanan', 'match' => ['seller/pesanan*'], 'icon' => 'orders', 'badge' => ($pendingOrders ?? 0) ?: null],
        ['label' => 'Saldo & Pencairan', 'href' => '/seller/saldo', 'match' => ['seller/saldo*'], 'icon' => 'report'],
        ['label' => 'Refund & Pengaduan', 'href' => '/seller/refund', 'match' => ['seller/refund*'], 'icon' => 'orders'],
        ['label' => 'Manajemen Menu', 'href' => '/seller/menu', 'match' => ['seller/menu*'], 'icon' => 'menu'],
        ['label' => 'Kategori', 'href' => '/seller/kategori', 'match' => ['seller/kategori*'], 'icon' => 'category'],
        ['label' => 'Promo & Diskon', 'href' => '/seller/promo', 'match' => ['seller/promo*'], 'icon' => 'promo'],
        ['label' => 'Laporan Penjualan', 'href' => '/seller/laporan', 'match' => ['seller/laporan*'], 'icon' => 'report'],
        ['label' => 'Ulasan Pelanggan', 'href' => '/seller/ulasan', 'match' => ['seller/ulasan*'], 'icon' => 'review'],
        ['label' => 'Pengaturan', 'href' => '/seller/pengaturan', 'match' => ['seller/pengaturan*'], 'icon' => 'settings'],
    ];
@endphp
@include('components.dashboard.sidebar', ['isAdmin' => false, 'menuItems' => $sellerMenu])
