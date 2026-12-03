<?php

use App\Http\Controllers\Admin\AdminApiController;
use App\Http\Controllers\Admin\AdminPageController;
use App\Http\Controllers\Admin\AdminVisitorController;
use App\Http\Controllers\Admin\WithdrawalController as AdminWithdrawalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\EngagementController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Seller;
use App\Http\Controllers\SellerRegistrationController;
use App\Http\Controllers\TrackController;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureStoreIsActive;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIK
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/katalog-menu', [CatalogController::class, 'index'])->name('catalog');
Route::get('/menu/{product:slug}', [CatalogController::class, 'show'])->name('menu.show');
Route::redirect('/detail-menu', '/katalog-menu');
Route::get('/promo', [CatalogController::class, 'promo'])->name('promo');
Route::get('/syarat-ketentuan', fn() => view('pages.kebijakan', ['title' => 'Syarat & Ketentuan', 'body' => \App\Models\Setting::get('syarat')]))->name('terms');
Route::get('/kebijakan-privasi', fn() => view('pages.kebijakan', ['title' => 'Kebijakan Privasi', 'body' => \App\Models\Setting::get('privasi')]))->name('privacy');

// Notifikasi server-to-server payment gateway (tanpa CSRF, diverifikasi di PaymentGateway::parseWebhook)
Route::post('/pembayaran/webhook', [PaymentController::class, 'webhook'])->name('payments.webhook')->middleware('throttle:120,1');

// Analitik pengunjung: kata kunci pencarian Katalog (diketik di browser) dikirim lewat sini
Route::post('/track/search', [TrackController::class, 'search'])->name('track.search')->middleware('throttle:30,1');

// Keranjang berbasis session, boleh dipakai tamu
Route::get('/keranjang', [CartController::class, 'index'])->name('cart');
Route::get('/keranjang/data', [CartController::class, 'data'])->name('cart.data');
Route::post('/keranjang/items', [CartController::class, 'add'])->name('cart.add')->middleware('throttle:60,1');
Route::patch('/keranjang/items/{product}', [CartController::class, 'update'])->whereNumber('product')->name('cart.update');
Route::delete('/keranjang/items/{product}', [CartController::class, 'destroy'])->whereNumber('product')->name('cart.remove');

/*
|--------------------------------------------------------------------------
| AUTENTIKASI
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::view('/login', 'pages.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store')->middleware('throttle:6,1');
    Route::view('/registrasi', 'pages.registrasi')->name('registrasi');
    Route::post('/registrasi', [AuthController::class, 'register'])->name('registrasi.store')->middleware('throttle:6,1');

    Route::get('/lupa-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'email'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update')->middleware('throttle:6,1');

    // Pendaftaran Seller (akun baru role seller, toko menunggu verifikasi Admin)
    Route::get('/daftar-seller', [SellerRegistrationController::class, 'create'])->name('seller.register');
    Route::post('/daftar-seller', [SellerRegistrationController::class, 'store'])->name('seller.register.store')->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [AuthController::class, 'home'])->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'password'])->name('profile.password');

    Route::get('/notifikasi', [EngagementController::class, 'notifications'])->name('notifications');
    Route::post('/notifikasi/baca', [EngagementController::class, 'readNotifications'])->name('notifications.read');

    // Ulasan untuk platform Funfull (pelanggan & seller)
    Route::post('/ulasan-platform', [EngagementController::class, 'platformReview'])->name('platform-review.store')->middleware('throttle:10,1');

    // Lampiran pengaduan (privat): pelapor, seller terkait, admin
    Route::get('/pengaduan/{complaint}/bukti', [OrderController::class, 'evidence'])->name('complaints.evidence');

    // Status pendaftaran seller (sebelum disetujui / saat ditangguhkan)
    Route::get('/seller/status', [SellerRegistrationController::class, 'status'])->name('seller.status')->middleware(EnsureRole::class . ':seller');
});

/*
|--------------------------------------------------------------------------
| PELANGGAN
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', EnsureRole::class . ':customer'])->group(function () {
    Route::get('/data-pemesanan', [CheckoutController::class, 'details'])->name('checkout.details');
    Route::post('/data-pemesanan', [CheckoutController::class, 'storeDetails'])->name('checkout.details.store');
    Route::get('/pembayaran', [CheckoutController::class, 'payment'])->name('checkout.payment');
    Route::post('/pembayaran', [CheckoutController::class, 'place'])->name('checkout.place')->middleware('throttle:10,1');
    Route::get('/tagihan/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('/tagihan/{payment}/cek', [PaymentController::class, 'check'])->name('payments.check')->middleware('throttle:20,1');

    Route::get('/riwayat-pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/lacak-pesanan', [OrderController::class, 'latest'])->name('orders.latest');
    Route::get('/lacak-pesanan/{order:code}', [OrderController::class, 'show'])->name('orders.track');
    Route::post('/pesanan/{order:code}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/pesanan/{order:code}/ulasan', [OrderController::class, 'review'])->name('orders.review');
    Route::post('/pesanan/{order:code}/pengaduan', [OrderController::class, 'complain'])->name('orders.complain')->middleware('throttle:10,1');

    Route::post('/favorit/{product}', [EngagementController::class, 'toggleFavorite'])->name('favorites.toggle');
    Route::post('/menu/{product:slug}/laporkan', [CatalogController::class, 'report'])->name('menu.report')->middleware('throttle:10,1');
});

/*
|--------------------------------------------------------------------------
| SELLER PANEL ROUTES
|--------------------------------------------------------------------------
*/
Route::prefix('seller')->name('seller.')->middleware(['auth', EnsureRole::class . ':seller', EnsureStoreIsActive::class])->group(function () {
    Route::get('/', [Seller\DashboardController::class, 'index']);
    Route::get('/dashboard', [Seller\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/pesanan', [Seller\OrderController::class, 'index'])->name('orders');
    Route::post('/pesanan/{order}/status', [Seller\OrderController::class, 'advance'])->name('orders.advance');
    Route::post('/pesanan/{order}/tolak', [Seller\OrderController::class, 'reject'])->name('orders.reject');
    Route::post('/pesanan/{order}/lunas', [Seller\OrderController::class, 'markPaid'])->name('orders.paid');

    Route::get('/refund', [Seller\RefundController::class, 'index'])->name('refund');
    Route::get('/refund/data', [Seller\RefundController::class, 'data'])->name('refund.data');
    Route::post('/refund/{code}', [Seller\RefundController::class, 'decide'])->name('refund.decide');
    Route::post('/pengaduan', [Seller\ComplaintController::class, 'store'])->name('complaints.store')->middleware('throttle:10,1');

    Route::get('/menu', [Seller\ProductController::class, 'index'])->name('menu');
    Route::post('/menu', [Seller\ProductController::class, 'store'])->name('menu.store');
    Route::put('/menu/{product}', [Seller\ProductController::class, 'update'])->name('menu.update');
    Route::patch('/menu/{product}/ketersediaan', [Seller\ProductController::class, 'toggle'])->name('menu.toggle');
    Route::delete('/menu/{product}', [Seller\ProductController::class, 'destroy'])->name('menu.destroy');

    Route::get('/kategori', [Seller\CategoryController::class, 'index'])->name('categories');
    Route::post('/kategori', [Seller\CategoryController::class, 'store'])->name('categories.store');
    Route::put('/kategori/{category}', [Seller\CategoryController::class, 'update'])->name('categories.update');
    Route::patch('/kategori/{category}/tampil', [Seller\CategoryController::class, 'toggle'])->name('categories.toggle');
    Route::delete('/kategori/{category}', [Seller\CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/promo', [Seller\PromoController::class, 'index'])->name('promo');
    Route::post('/promo', [Seller\PromoController::class, 'store'])->name('promo.store');
    Route::put('/promo/{promo}', [Seller\PromoController::class, 'update'])->name('promo.update');
    Route::patch('/promo/{promo}/status', [Seller\PromoController::class, 'toggle'])->name('promo.toggle');
    Route::delete('/promo/{promo}', [Seller\PromoController::class, 'destroy'])->name('promo.destroy');
    Route::post('/flash-sale', [Seller\PromoController::class, 'storeFlash'])->name('flash.store');
    Route::put('/flash-sale/{flashSale}', [Seller\PromoController::class, 'updateFlash'])->name('flash.update');
    Route::patch('/flash-sale/{flashSale}/status', [Seller\PromoController::class, 'toggleFlash'])->name('flash.toggle');
    Route::delete('/flash-sale/{flashSale}', [Seller\PromoController::class, 'destroyFlash'])->name('flash.destroy');

    Route::get('/laporan', [Seller\ReportController::class, 'index'])->name('report');
    Route::get('/laporan/export', [Seller\ReportController::class, 'export'])->name('report.export');

    // Saldo & Pencairan
    Route::get('/saldo', [Seller\WithdrawalController::class, 'index'])->name('withdrawals.index');
    Route::post('/saldo/tarik', [Seller\WithdrawalController::class, 'store'])->name('withdrawals.store');

    Route::get('/ulasan', [Seller\ReviewController::class, 'index'])->name('reviews');
    Route::post('/ulasan/{review}/balas', [Seller\ReviewController::class, 'reply'])->name('reviews.reply');
    Route::post('/ulasan/{review}/laporkan', [Seller\ReviewController::class, 'report'])->name('reviews.report');

    Route::get('/pengaturan', [Seller\SettingController::class, 'index'])->name('settings');
    Route::put('/pengaturan/profil', [Seller\SettingController::class, 'profile'])->name('settings.profile');
    Route::put('/pengaturan/rekening', [Seller\SettingController::class, 'bank'])->name('settings.bank');
    Route::patch('/pengaturan/buka', [Seller\SettingController::class, 'toggleOpen'])->name('settings.open');
    Route::patch('/pengaturan/notifikasi', [Seller\SettingController::class, 'prefs'])->name('settings.prefs');
});

/*
|--------------------------------------------------------------------------
| ADMIN PANEL ROUTES
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->middleware(['auth', EnsureRole::class . ':admin'])->group(function () {
    Route::view('/', 'pages.admin.dashboard');
    Route::view('/dashboard', 'pages.admin.dashboard');
    Route::get('/ringkasan', [AdminPageController::class, 'summary'])->name('admin.summary');
    Route::get('/pesanan', [AdminPageController::class, 'orders'])->name('admin.orders');

    // Pencairan Dana
    Route::get('/pencairan', [AdminWithdrawalController::class, 'index'])->name('admin.withdrawals.index');
    Route::post('/pencairan/pengaturan', [AdminWithdrawalController::class, 'settings'])->name('admin.withdrawals.settings');
    Route::post('/pencairan/{withdrawal}/transfer', [AdminWithdrawalController::class, 'transfer'])->name('admin.withdrawals.transfer');
    Route::post('/pencairan/{withdrawal}/tolak', [AdminWithdrawalController::class, 'reject'])->name('admin.withdrawals.reject');

    Route::get('/kategori', [AdminPageController::class, 'categories'])->name('admin.categories');
    Route::post('/kategori', [AdminPageController::class, 'storeCategory'])->name('admin.categories.store');
    Route::put('/kategori/{category}', [AdminPageController::class, 'updateCategory'])->name('admin.categories.update');
    Route::patch('/kategori/{category}/status', [AdminPageController::class, 'toggleCategory'])->name('admin.categories.toggle');
    Route::delete('/kategori/{category}', [AdminPageController::class, 'destroyCategory'])->name('admin.categories.destroy');

    Route::get('/promo', [AdminPageController::class, 'promos'])->name('admin.promos');
    Route::post('/promo', [AdminPageController::class, 'storePromo'])->name('admin.promos.store');
    Route::put('/promo/{promo}', [AdminPageController::class, 'updatePromo'])->name('admin.promos.update');
    Route::patch('/promo/{promo}/status', [AdminPageController::class, 'togglePromo'])->name('admin.promos.toggle');
    Route::post('/promo/{promo}/akhiri', [AdminPageController::class, 'endPromo'])->name('admin.promos.end');
    Route::view('/pengaduan', 'pages.admin.pengaduan');
    Route::view('/aktivitas', 'pages.admin.aktivitas');
    Route::get('/pengunjung', [AdminVisitorController::class, 'index'])->name('admin.visitors');

    Route::prefix('pengguna')->group(function () {
        Route::view('/pelanggan', 'pages.admin.pengguna.pelanggan');
        Route::view('/seller', 'pages.admin.pengguna.seller');
        Route::get('/admin', [AdminPageController::class, 'admins'])->name('admin.admins');
        Route::post('/admin', [AdminPageController::class, 'storeAdmin'])->name('admin.admins.store');
        Route::put('/admin/{admin}', [AdminPageController::class, 'updateAdmin'])->name('admin.admins.update');
        Route::patch('/admin/{admin}/status', [AdminPageController::class, 'toggleAdmin'])->name('admin.admins.toggle');
    });

    Route::view('/menu', 'pages.admin.menu');
    Route::view('/ulasan', 'pages.admin.ulasan');
    Route::view('/laporan', 'pages.admin.laporan');
    Route::view('/pengaturan', 'pages.admin.pengaturan');

    // API JSON untuk public/js/admin-panel.js
    Route::get('/api/{module}', [AdminApiController::class, 'module'])->name('admin.api');
    Route::post('/api/pengaturan', [AdminApiController::class, 'saveSettings'])->name('admin.settings.save');
    Route::post('/api/{module}/{id}/aksi', [AdminApiController::class, 'action'])->name('admin.action');
    Route::get('/laporan/export', [AdminApiController::class, 'export'])->name('admin.report.export');
});
