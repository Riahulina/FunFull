<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PayoutSetting;
use App\Models\Store;
use App\Models\Withdrawal;
use App\Services\BalanceService;
use App\Services\WithdrawalNotifier;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WithdrawalController extends Controller
{
    public function index(Request $request, BalanceService $balance)
    {
        $this->authorizeAdmin();
        $status = $request->query('status');

        $withdrawals = Withdrawal::with('store')
            ->when(in_array($status, [Withdrawal::PENDING, Withdrawal::TRANSFERRED, Withdrawal::REJECTED], true), fn ($q) => $q->where('status', $status))
            ->orderByRaw("status = 'pending' desc")
            ->latest()
            ->paginate(15)->withQueryString();

        // Ringkasan dana: uang pembeli yang masih dipegang platform sampai ditransfer ke Seller
        $owed = 0; // saldo Seller yang belum diajukan (tersedia + tertahan)
        Store::query()->each(function ($s) use ($balance, &$owed) {
            $x = $balance->summary($s);
            $owed += $x['available'] + $x['held'];
        });
        $pending = Withdrawal::where('status', Withdrawal::PENDING);
        $transferred = Withdrawal::where('status', Withdrawal::TRANSFERRED);
        $stats = [
            'holding' => $owed + (int) (clone $pending)->sum('amount'),   // belum ditransfer ke Seller
            'pending_payout' => (int) (clone $pending)->sum('payout_amount'),
            'pending_count' => (clone $pending)->count(),
            'paid_out' => (int) (clone $transferred)->sum('payout_amount'),
            'commission' => (int) (clone $transferred)->sum('commission_amount'),
        ];

        return view('pages.admin.withdrawals.index', [
            'stats' => $stats,
            'withdrawals' => $withdrawals,
            'status' => $status,
            'pendingCount' => Withdrawal::where('status', Withdrawal::PENDING)->count(),
            'commission' => PayoutSetting::commissionPercent(),
            'holdDays' => PayoutSetting::holdDays(),
        ]);
    }

    public function transfer(Request $request, Withdrawal $withdrawal)
    {
        $this->authorizeAdmin();
        $data = $request->validate([
            'reference_number' => ['required', 'string', 'max:100'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);
        return $this->finish($withdrawal, Withdrawal::TRANSFERRED, $data, 'Tandai ditransfer');
    }

    public function reject(Request $request, Withdrawal $withdrawal)
    {
        $this->authorizeAdmin();
        $data = $request->validate(['admin_note' => ['required', 'string', 'max:500']]);
        return $this->finish($withdrawal, Withdrawal::REJECTED, $data, 'Tolak pencairan');
    }

    public function settings(Request $request)
    {
        $this->authorizeAdmin();
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'hold_days' => ['required', 'integer', 'min:0', 'max:60'],
        ]);
        PayoutSetting::setValue('commission_percent', $data['commission_percent']);
        PayoutSetting::setValue('hold_days', $data['hold_days']);
        Activity::log('Ubah pengaturan pencairan', 'Pengaturan', "Komisi {$data['commission_percent']}%, tunggu {$data['hold_days']} hari");

        return back()->with('status', 'Pengaturan disimpan.');
    }

    private function finish(Withdrawal $withdrawal, string $newStatus, array $data, string $label)
    {
        $done = DB::transaction(function () use ($withdrawal, $newStatus, $data) {
            $w = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->first();
            if (! $w->isPending()) {
                return null;
            }
            $w->update([
                'status' => $newStatus,
                'reference_number' => $data['reference_number'] ?? null,
                'admin_note' => $data['admin_note'] ?? null,
                'processed_by' => auth()->id(),
                'processed_at' => now(),
            ]);
            return $w;
        });

        if (! $done) {
            return back()->withErrors(['status' => 'Permintaan ini sudah diproses.']);
        }

        Activity::log($label, 'Pencairan #' . $done->id, 'Rp' . number_format($done->amount, 0, ',', '.'), $done);
        WithdrawalNotifier::statusChanged($done->load('store'));

        return back()->with('status', 'Status pencairan diperbarui.');
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }
}
