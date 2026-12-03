<?php

/**
 * Pemetaan kolom tabel kalian. Kolom bernilai null / tidak ada di tabel
 * dianggap 0 (jalankan `php artisan withdrawal:check` untuk melihat statusnya).
 */
return [
    // Nilai awal (bisa diubah Admin di halaman Pencairan Dana)
    'commission_percent' => env('WITHDRAWAL_COMMISSION', 0),
    'hold_days'          => env('WITHDRAWAL_HOLD_DAYS', 0),
    'min_amount'         => 10000,

    'orders' => [
        'table'          => 'orders',
        'store_id'       => 'store_id',
        'status'         => 'status',
        'completed'      => ['selesai'],
        'cancelled'      => ['dibatalkan'],
        'completed_at'   => 'completed_at',
        'payment_method' => 'payment_method',
        'cod_values'     => ['cod'],
        'payment_status' => 'payment_status',
        'paid_values'    => ['lunas'],      // 'dikembalikan' & 'menunggu_refund' otomatis tidak dihitung

        // ===== PERLU DICEK dengan migration tabel orders =====
        'subtotal'       => 'subtotal',     // total harga produk
        'shipping'       => null,           // isi mis. 'delivery_fee' bila ongkir ikut ke Seller
        'service_fee'    => 'service_fee',  // biaya layanan Funfull
        'store_discount' => 'discount',     // diskon promo TOKO saja (bukan voucher platform)
        'refund'         => null,           // refund sebagian, isi bila ada kolomnya
    ],

    // Kolom rekening di tabel stores
    'store_bank' => [
        'name'    => 'bank_name',
        'number'  => 'bank_account',
        'account' => 'bank_holder',
    ],
];
