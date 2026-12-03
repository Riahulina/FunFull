<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserNotification;
use App\Models\Withdrawal;

class WithdrawalNotifier
{
    public static function statusChanged(Withdrawal $w): void
    {
        $store = $w->store;
        if (! $store) {
            return;
        }

        $rp = 'Rp' . number_format($w->amount, 0, ',', '.');
        $net = 'Rp' . number_format($w->payout_amount ?: $w->amount, 0, ',', '.');
        $fee = $w->commission_amount > 0 ? ' (komisi platform Rp' . number_format($w->commission_amount, 0, ',', '.') . ')' : '';
        [$title, $body] = match ($w->status) {
            Withdrawal::TRANSFERRED => ['Pencairan berhasil', "$net sudah ditransfer ke rekening kamu." . ($w->reference_number ? " Ref: {$w->reference_number}." : '')],
            Withdrawal::REJECTED => ['Pencairan ditolak', "Penarikan $rp ditolak. Alasan: " . ($w->admin_note ?: '-') . '. Dana kembali ke saldo tersedia.'],
            default => ['Pencairan diajukan', "Penarikan $rp$fee sedang menunggu Admin. Kamu akan menerima $net."],
        };

        UserNotification::send($store->user_id, $title, $body, '/seller/saldo');
    }

    public static function newRequestForAdmins(Withdrawal $w): void
    {
        $rp = 'Rp' . number_format($w->payout_amount ?: $w->amount, 0, ',', '.');
        User::where('role', 'admin')->pluck('id')->each(fn ($id) =>
            UserNotification::send($id, 'Permintaan pencairan baru', ($w->store->name ?? 'Toko') . " mengajukan penarikan, total yang harus ditransfer $rp.", '/admin/pencairan')
        );
    }
}
