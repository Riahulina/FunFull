<?php

use App\Http\Controllers\Admin\WithdrawalController as AdminWithdrawal;
use App\Http\Controllers\Seller\WithdrawalController as SellerWithdrawal;
use Illuminate\Support\Facades\Route;

// Tambahkan di routes/web.php:  require __DIR__.'/withdrawals.php';

Route::middleware('auth')->group(function () {
    Route::get('/seller/saldo', [SellerWithdrawal::class, 'index'])->name('seller.withdrawals.index');
    Route::post('/seller/saldo/tarik', [SellerWithdrawal::class, 'store'])->name('seller.withdrawals.store');

    Route::get('/admin/pencairan', [AdminWithdrawal::class, 'index'])->name('admin.withdrawals.index');
    Route::post('/admin/pencairan/pengaturan', [AdminWithdrawal::class, 'settings'])->name('admin.withdrawals.settings');
    Route::post('/admin/pencairan/{withdrawal}/transfer', [AdminWithdrawal::class, 'transfer'])->name('admin.withdrawals.transfer');
    Route::post('/admin/pencairan/{withdrawal}/tolak', [AdminWithdrawal::class, 'reject'])->name('admin.withdrawals.reject');
});
