<?php

namespace App\Console\Commands;

use App\Services\PaymentService;
use Illuminate\Console\Command;

class ExpireUnpaidPayments extends Command
{
    protected $signature = 'funfull:kedaluwarsa-pembayaran';
    protected $description = 'Batalkan pesanan yang tidak dibayar melewati batas waktu (dijalankan scheduler tiap menit)';

    public function handle(PaymentService $payments): int
    {
        $n = $payments->expireOverdue();
        $this->info($n.' pembayaran dikedaluwarsakan.');
        return self::SUCCESS;
    }
}
