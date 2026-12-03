@extends('layouts.seller')

@section('title', 'Saldo & Pencairan - Seller Funfull')
@section('page_title', 'Saldo & Pencairan')
@section('page_subtitle', 'Pantau saldo toko dan ajukan penarikan ke rekening')

@section('content')
@php
    $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
    $canWithdraw = $bankComplete && ! $hasPending && $summary['available'] >= $summary['min_amount'];
@endphp

<style>
    .wd-field{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-top:14px}
    .wd-input{padding:11px 14px;border:1px solid rgba(0,0,0,.15);border-radius:12px;background:#fff;font:inherit;min-width:220px}
    .wd-bank{padding:12px 14px;border-radius:12px;background:rgba(0,0,0,.04);font-weight:600}
    .wd-hint{font-size:13px;opacity:.7;margin-top:10px}
    .wd-sub{font-size:12px;opacity:.7}
    .wd-preview{margin-top:14px;padding:14px 16px;border-radius:14px;background:rgba(0,0,0,.04);display:grid;gap:6px;max-width:420px}
    .wd-preview div{display:flex;justify-content:space-between;gap:16px}
    .wd-preview .wd-total{border-top:1px dashed rgba(0,0,0,.2);padding-top:8px;font-weight:800}
    .wd-options{display:flex;flex-wrap:wrap;gap:12px;margin-top:14px}
    .wd-option{display:flex;gap:10px;align-items:center;padding:12px 16px;border:2px solid rgba(0,0,0,.12);border-radius:14px;cursor:pointer;min-width:220px}
    .wd-option.is-on{border-color:#16a34a;background:rgba(22,163,74,.08)}
    .wd-option small{display:block;opacity:.7;font-size:12px}
    .wd-option input{accent-color:#16a34a}
    .wd-link{font-weight:700;text-decoration:underline}
</style>

<section class="ds-stats">
    <x-dashboard.stat-card :value="$rp($summary['available'])" label="Saldo Tersedia" trend="Siap ditarik" tone="green">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card :value="$rp($summary['held'])" label="Saldo Tertahan"
        :trend="'Pesanan belum selesai'.($summary['hold_days'] ? ' / masa tunggu '.$summary['hold_days'].' hari' : '')" trendTone="neutral" tone="yellow">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card :value="$rp($totalPaid)" label="Total Sudah Dicairkan"
        :trend="$totalProcessing > 0 ? 'Sedang diproses '.$rp($totalProcessing) : 'Setelah komisi platform'" trendTone="neutral" tone="blue">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <polyline points="20 6 9 17 4 12"/>
        </svg>
    </x-dashboard.stat-card>
</section>

<section class="ds-card">
    <div class="ds-card-head">
        <div>
            <h3 class="ds-card-title">Tarik Saldo</h3>
            <p class="ds-card-sub">Dana dikirim manual oleh Admin ke rekening toko</p>
        </div>
    </div>

    @if ($bankComplete)
        <div class="wd-bank">{{ $bank['name'] }} · {{ $bank['number'] }} · a.n. {{ $bank['account'] }}</div>
    @else
        <div class="wd-bank">Data rekening belum lengkap. <a class="wd-link" href="/seller/pengaturan">Lengkapi di Pengaturan</a></div>
    @endif

    @if ($hasPending)
        <p class="wd-hint">Masih ada permintaan yang sedang diproses. Kamu bisa mengajukan lagi setelah selesai.</p>
    @endif

    <form method="POST" action="{{ route('seller.withdrawals.store') }}" id="wdForm"
          onsubmit="return confirm(document.querySelector('input[name=mode]:checked').value === 'all'
              ? 'Tarik semua saldo tersedia ({{ $rp($summary['available']) }}) ke rekening di atas?'
              : 'Ajukan penarikan ke rekening di atas?')">
        @csrf

        <div class="wd-options">
            <label class="wd-option {{ old('mode', 'all') === 'all' ? 'is-on' : '' }}">
                <input type="radio" name="mode" value="all" {{ old('mode', 'all') === 'all' ? 'checked' : '' }} @disabled(! $canWithdraw)>
                <span><strong>Tarik semua</strong><small>{{ $rp($summary['available']) }}</small></span>
            </label>
            <label class="wd-option {{ old('mode') === 'custom' ? 'is-on' : '' }}">
                <input type="radio" name="mode" value="custom" {{ old('mode') === 'custom' ? 'checked' : '' }} @disabled(! $canWithdraw)>
                <span><strong>Tarik nominal</strong><small>Tentukan jumlah sendiri</small></span>
            </label>
        </div>

        <div class="wd-field" id="wdCustom" {{ old('mode') === 'custom' ? '' : 'hidden' }}>
            <input class="wd-input" type="number" name="amount" id="wdAmount" min="{{ $summary['min_amount'] }}" max="{{ $summary['available'] }}"
                   value="{{ old('amount') }}" placeholder="Jumlah penarikan (Rp)">
        </div>

        <div class="wd-preview" id="wdPreview" data-percent="{{ (float) $summary['commission_percent'] }}" data-available="{{ $summary['available'] }}">
            <div><span>Nominal diajukan</span><span id="pvAmount">Rp0</span></div>
            <div><span>Komisi platform (<span id="pvPercent">0</span>%)</span><span id="pvFee">Rp0</span></div>
            <div class="wd-total"><span>Total yang kamu terima</span><span id="pvNet">Rp0</span></div>
        </div>

        <div class="wd-field">
            <button type="submit" class="ds-btn ds-btn-green" @disabled(! $canWithdraw)>Ajukan Penarikan</button>
        </div>
    </form>

    <script>
        (function () {
            const radios = document.querySelectorAll('input[name=mode]');
            const custom = document.getElementById('wdCustom');
            const amount = document.getElementById('wdAmount');
            const pv = document.getElementById('wdPreview');
            const fmt = n => 'Rp' + Math.round(n).toLocaleString('id-ID');
            function preview() {
                const mode = document.querySelector('input[name=mode]:checked');
                const pct = parseFloat(pv.dataset.percent) || 0;
                const base = mode && mode.value === 'all' ? parseInt(pv.dataset.available) : (parseInt(amount.value) || 0);
                const fee = Math.round(base * pct / 100);
                document.getElementById('pvAmount').textContent = fmt(base);
                document.getElementById('pvPercent').textContent = pct;
                document.getElementById('pvFee').textContent = fmt(fee);
                document.getElementById('pvNet').textContent = fmt(base - fee);
            }
            amount.addEventListener('input', preview);
            function sync() {
                const mode = document.querySelector('input[name=mode]:checked');
                const isCustom = mode && mode.value === 'custom';
                custom.hidden = !isCustom;
                amount.required = isCustom;
                if (!isCustom) amount.value = '';
                document.querySelectorAll('.wd-option').forEach(l => l.classList.toggle('is-on', l.querySelector('input').checked));
                preview();
            }
            radios.forEach(r => r.addEventListener('change', sync));
            sync();
        })();
    </script>

    <p class="wd-hint">
        Minimal penarikan {{ $rp($summary['min_amount']) }}.
        Komisi platform {{ rtrim(rtrim(number_format($summary['commission_percent'], 2), '0'), '.') }}% dipotong dari nominal yang ditarik.
    </p>
</section>

<section class="ds-card">
    <div class="ds-card-head">
        <div>
            <h3 class="ds-card-title">Riwayat Permintaan</h3>
            <p class="ds-card-sub">Status setiap penarikan yang pernah diajukan</p>
        </div>
    </div>

    <div class="ds-table-wrap">
        <table class="ds-table">
            <thead>
                <tr><th>Tanggal</th><th>Diajukan</th><th>Komisi Platform</th><th>Total Diterima</th><th>Rekening</th><th>Status</th><th>Keterangan</th></tr>
            </thead>
            <tbody>
                @forelse ($withdrawals as $w)
                    @php $tone = ['pending' => 'orange', 'transferred' => 'green', 'rejected' => 'red'][$w->status] ?? 'yellow'; @endphp
                    <tr>
                        <td>{{ $w->created_at->translatedFormat('d M Y, H.i') }}</td>
                        <td>{{ $rp($w->amount) }}</td>
                        <td>{{ $rp($w->commission_amount) }}<br><span class="wd-sub">{{ rtrim(rtrim(number_format($w->commission_percent, 2), '0'), '.') }}%</span></td>
                        <td class="ds-price">{{ $rp($w->payout_amount ?: $w->amount) }}</td>
                        <td>{{ $w->bank_name }} · {{ $w->bank_account_number }}</td>
                        <td><span class="ds-pill is-{{ $tone }}">{{ $w->statusLabel() }}</span></td>
                        <td>
                            @if ($w->reference_number) Ref: {{ $w->reference_number }}<br>@endif
                            {{ $w->admin_note ?: '-' }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada permintaan penarikan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:16px">{{ $withdrawals->links() }}</div>
</section>
@endsection
