<?php

namespace App\Services;

use App\Models\PayoutSetting;
use App\Models\Store;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BalanceService
{
    /**
     * @return array{available:int, held:int, locked:int, earned:int, commission_percent:float, hold_days:int, min_amount:int}
     */
    public function summary(Store $store): array
    {
        $c = $this->columns();
        $rate = PayoutSetting::commissionPercent();
        $holdDays = PayoutSetting::holdDays();
        $table = $c['table'];

        $hasCompletedAt = $c['completed_at'] && Schema::hasColumn($table, $c['completed_at']);
        $dateCol = $hasCompletedAt ? $c['completed_at'] : 'updated_at';
        $releaseBefore = now()->subDays($holdDays);

        $released = 0; // sudah selesai & lewat masa tunggu
        $held = 0;     // belum selesai atau masih masa tunggu

        DB::table($table)
            ->where($c['store_id'], $store->id)
            ->whereNotIn($c['payment_method'], $c['cod_values'])
            ->whereIn($c['payment_status'], $c['paid_values'])
            ->whereNotIn($c['status'], $c['cancelled'])
            ->orderBy('id')
            ->chunk(500, function ($orders) use ($c, $rate, $dateCol, $releaseBefore, &$released, &$held) {
                foreach ($orders as $o) {
                    $net = $this->netAmount($o, $c, $rate);
                    $isDone = in_array($o->{$c['status']}, $c['completed'], true);
                    $doneAt = $o->{$dateCol} ? \Illuminate\Support\Carbon::parse($o->{$dateCol}) : null;

                    if ($isDone && $doneAt && $doneAt->lte($releaseBefore)) {
                        $released += $net;
                    } else {
                        $held += $net;
                    }
                }
            });

        $locked = (int) Withdrawal::where('store_id', $store->id)
            ->whereIn('status', [Withdrawal::PENDING, Withdrawal::TRANSFERRED])
            ->sum('amount');

        return [
            'available' => max(0, $released - $locked),
            'held' => $held,
            'locked' => $locked,
            'earned' => $released,
            'commission_percent' => $rate,
            'hold_days' => $holdDays,
            'min_amount' => (int) config('withdrawal.min_amount'),
        ];
    }

    /** Kolom nominal yang tidak ada di tabel dianggap tidak dipakai (null). */
    private function columns(): array
    {
        $c = config('withdrawal.orders');
        foreach (['subtotal', 'shipping', 'service_fee', 'store_discount', 'refund'] as $k) {
            if ($c[$k] && ! Schema::hasColumn($c['table'], $c[$k])) {
                $c[$k] = null;
            }
        }
        return $c;
    }

    /** Bersih satu pesanan untuk Seller (voucher platform tidak mengurangi). */
    private function netAmount(object $o, array $c, float $rate): int
    {
        $val = fn (string $k) => $c[$k] ? (int) ($o->{$c[$k]} ?? 0) : 0;
        $subtotal = $val('subtotal');
        $shipping = $val('shipping');
        $storeDisc = $val('store_discount');
        $fee = $val('service_fee');
        $refund = $val('refund');

        $productBase = max(0, $subtotal - $storeDisc);

        // komisi platform TIDAK dipotong di sini; dihitung saat Seller mengajukan penarikan
        return max(0, $productBase + $shipping - $fee - $refund);
    }
}
