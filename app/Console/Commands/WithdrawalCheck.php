<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class WithdrawalCheck extends Command
{
    protected $signature = 'withdrawal:check';
    protected $description = 'Cek pemetaan kolom di config/withdrawal.php terhadap database';

    public function handle(): int
    {
        $c = config('withdrawal.orders');
        $rows = [];
        foreach (['store_id', 'status', 'completed_at', 'payment_method', 'payment_status', 'subtotal', 'shipping', 'service_fee', 'store_discount', 'refund'] as $k) {
            $col = $c[$k];
            $rows[] = [$k, $col ?? '(tidak dipakai)', $col ? (Schema::hasColumn($c['table'], $col) ? 'OK' : 'TIDAK ADA') : '-'];
        }
        foreach (config('withdrawal.store_bank') as $k => $col) {
            $rows[] = ["stores.$k", $col, Schema::hasColumn('stores', $col) ? 'OK' : 'TIDAK ADA'];
        }
        $this->table(['Kunci', 'Kolom', 'Status'], $rows);
        return self::SUCCESS;
    }
}
