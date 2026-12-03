<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\PayoutSetting;
use App\Models\Store;
use App\Models\Withdrawal;
use App\Services\BalanceService;
use App\Services\WithdrawalNotifier;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WithdrawalController extends Controller
{
    public function index(BalanceService $balance)
    {
        $store = $this->currentStore();
        $bank = $this->bank($store);

        return view('pages.seller.withdrawals.index', [
            'store' => $store,
            'summary' => $balance->summary($store),
            'bank' => $bank,
            'bankComplete' => $bank['name'] && $bank['number'] && $bank['account'],
            'withdrawals' => $store->withdrawals()->latest()->paginate(10),
            'totalPaid' => (int) $store->withdrawals()->where('status', Withdrawal::TRANSFERRED)->sum('payout_amount'),
            'totalProcessing' => (int) $store->withdrawals()->where('status', Withdrawal::PENDING)->sum('payout_amount'),
            'hasPending' => $store->withdrawals()->where('status', Withdrawal::PENDING)->exists(),
        ]);
    }

    public function store(Request $request, BalanceService $balance)
    {
        $store = $this->currentStore();
        $request->validate([
            'mode' => ['required', 'in:all,custom'],
            'amount' => ['required_if:mode,custom', 'nullable', 'integer', 'min:1'],
        ], [
            'amount.required_if' => 'Isi nominal yang ingin ditarik.',
            'amount.integer' => 'Nominal harus berupa angka bulat.',
        ]);
        $mode = $request->input('mode');
        $requested = (int) $request->input('amount');

        $result = DB::transaction(function () use ($store, $mode, $requested, $balance) {
            // kunci baris toko agar dua klik bersamaan tidak lolos
            $locked = Store::whereKey($store->id)->lockForUpdate()->first();
            $bank = $this->bank($locked);

            if (! ($bank['name'] && $bank['number'] && $bank['account'])) {
                return 'Lengkapi data rekening di pengaturan toko dulu.';
            }
            if ($locked->withdrawals()->where('status', Withdrawal::PENDING)->exists()) {
                return 'Masih ada permintaan yang sedang diproses.';
            }

            $s = $balance->summary($locked);
            // "Tarik semua" dihitung di server, bukan dari angka kiriman browser
            $amount = $mode === 'all' ? $s['available'] : $requested;

            if ($amount < $s['min_amount']) {
                return 'Minimal penarikan Rp' . number_format($s['min_amount'], 0, ',', '.') . '.';
            }
            if ($amount > $s['available']) {
                return 'Jumlah melebihi saldo tersedia.';
            }

            // komisi dihitung dari persentase saat ini lalu disimpan di permintaan ini
            $percent = PayoutSetting::commissionPercent();
            $commission = (int) round($amount * $percent / 100);

            return Withdrawal::create([
                'store_id' => $locked->id,
                'amount' => $amount,
                'commission_percent' => $percent,
                'commission_amount' => $commission,
                'payout_amount' => $amount - $commission,
                'status' => Withdrawal::PENDING,
                'bank_name' => $bank['name'],
                'bank_account_number' => $bank['number'],
                'bank_account_name' => $bank['account'],
            ]);
        });

        if (is_string($result)) {
            return back()->withErrors(['amount' => $result])->withInput();
        }

        Activity::log('Ajukan pencairan', 'Pencairan #' . $result->id, 'Rp' . number_format($result->amount, 0, ',', '.') . ($mode === 'all' ? ' (tarik semua)' : ''), $result);
        WithdrawalNotifier::statusChanged($result->load('store'));
        WithdrawalNotifier::newRequestForAdmins($result);

        return back()->with('status', 'Permintaan penarikan dikirim. Menunggu Admin.');
    }

    private function currentStore(): Store
    {
        $user = Auth::user();
        abort_unless($user && $user->isSeller(), 403);

        $store = $user->store ?? abort(404, 'Toko belum dibuat.');
        abort_unless($store->status === 'aktif', 403, 'Toko belum aktif.');

        return $store;
    }

    private function bank(Store $store): array
    {
        $b = config('withdrawal.store_bank');
        return ['name' => $store->{$b['name']}, 'number' => $store->{$b['number']}, 'account' => $store->{$b['account']}];
    }
}
