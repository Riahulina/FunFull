@php
    $pendingSellers = \App\Models\Store::where('status', 'menunggu')->count();
    $pendingWithdrawals = \App\Models\Withdrawal::where('status', 'pending')->count();
    $adminMenu = [
        ['label' => 'Dashboard', 'href' => '/admin', 'match' => ['admin', 'admin/dashboard'], 'icon' => 'dashboard'],
        [
            'label' => 'Manajemen Pelanggan',
            'href' => '/admin/pengguna/pelanggan',
            'match' => ['admin/pengguna/pelanggan*'],
            'icon' => 'users',
        ],
        [
            'label' => 'Manajemen Seller',
            'href' => '/admin/pengguna/seller',
            'match' => ['admin/pengguna/seller*'],
            'icon' => 'users',
            'badge' => $pendingSellers ?: null,
        ],
        ['label' => 'Transaksi', 'href' => '/admin/pesanan', 'match' => ['admin/pesanan*'], 'icon' => 'orders'],
        [
            'label' => 'Pencairan Dana',
            'href' => '/admin/pencairan',
            'match' => ['admin/pencairan*'],
            'icon' => 'report',
            'badge' => $pendingWithdrawals ?: null,
        ],
        ['label' => 'Moderasi Produk', 'href' => '/admin/menu', 'match' => ['admin/menu*'], 'icon' => 'menu'],
        [
            'label' => 'Master Kategori',
            'href' => '/admin/kategori',
            'match' => ['admin/kategori*'],
            'icon' => 'category',
        ],
        ['label' => 'Promo Platform', 'href' => '/admin/promo', 'match' => ['admin/promo*'], 'icon' => 'promo'],
        [
            'label' => 'Pengaduan & Sengketa',
            'href' => '/admin/pengaduan',
            'match' => ['admin/pengaduan*'],
            'icon' => 'orders',
        ],
        ['label' => 'Moderasi Ulasan', 'href' => '/admin/ulasan', 'match' => ['admin/ulasan*'], 'icon' => 'review'],
        [
            'label' => 'Laporan & Analitik',
            'href' => '/admin/laporan',
            'match' => ['admin/laporan*', 'admin/ringkasan*'],
            'icon' => 'report',
        ],
        [
            'label' => 'Analitik Pengunjung',
            'href' => '/admin/pengunjung',
            'match' => ['admin/pengunjung*'],
            'icon' => 'users',
        ],
        [
            'label' => 'Aktivitas Pengguna',
            'href' => '/admin/aktivitas',
            'match' => ['admin/aktivitas*'],
            'icon' => 'report',
        ],
        [
            'label' => 'Kelola Admin',
            'href' => '/admin/pengguna/admin',
            'match' => ['admin/pengguna/admin*'],
            'icon' => 'users',
        ],
        [
            'label' => 'Pengaturan Sistem',
            'href' => '/admin/pengaturan',
            'match' => ['admin/pengaturan*'],
            'icon' => 'settings',
        ],
    ];
@endphp
@include('components.dashboard.sidebar', ['isAdmin' => true, 'menuItems' => $adminMenu])
