@extends('layouts.dashboard')
@section('panel_role', 'admin')
@section('panel_name', 'Admin')

@section('panel_sidebar')
    @include('components.dashboard.admin-sidebar')
@endsection

@section('title', 'Pencairan Dana - Admin Funfull')
@section('page_title', 'Pencairan Dana')
@section('page_subtitle', 'Proses permintaan penarikan saldo Seller secara manual')

@section('content')
@php
    $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
    $tabs = [
        '' => 'Semua',
        'pending' => 'Menunggu'.($pendingCount ? ' ('.$pendingCount.')' : ''),
        'transferred' => 'Ditransfer',
        'rejected' => 'Ditolak',
    ];
@endphp

<style>
    .wd-form-row{display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end}
    .wd-label{display:grid;gap:6px;font-size:13px;font-weight:700}
    .wd-input{padding:11px 14px;border:1px solid rgba(0,0,0,.15);border-radius:12px;background:#fff;font:inherit;min-width:200px}
    .wd-actions{display:grid;gap:14px;min-width:260px}
    .wd-actions form{display:grid;gap:8px}
    .wd-danger{background:#dc2626;color:#fff;border-color:#dc2626}
    .wd-danger:hover{background:#b91c1c}
    .wd-hint{font-size:13px;opacity:.7;margin-top:10px}
    .wd-sub{font-size:12px;opacity:.7}
</style>

<section class="ds-stats">
    <x-dashboard.stat-card :value="$rp($stats['holding'])" label="Dana Seller di Platform" trend="Belum ditransfer ke Seller" trendTone="neutral" tone="blue">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card :value="$rp($stats['pending_payout'])" label="Menunggu Ditransfer" :trend="$stats['pending_count'].' permintaan'" trendTone="neutral" tone="orange">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card :value="$rp($stats['paid_out'])" label="Sudah Ditransfer" trend="Total dibayarkan ke Seller" trendTone="neutral" tone="green">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <polyline points="20 6 9 17 4 12"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card :value="$rp($stats['commission'])" label="Komisi Platform" trend="Dari pencairan yang sudah ditransfer" trendTone="neutral" tone="yellow">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
        </svg>
    </x-dashboard.stat-card>
</section>

<div class="ds-toolbar">
    <div class="ds-tabs" role="tablist">
        @foreach ($tabs as $key => $label)
            <a href="{{ $key === '' ? route('admin.withdrawals.index') : '?status='.$key }}"
               class="ds-tab {{ (string) $status === (string) $key ? 'is-active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>

<section class="ds-card">
    <div class="ds-card-head">
        <div>
            <h3 class="ds-card-title">Pengaturan Pencairan</h3>
            <p class="ds-card-sub">Persentase komisi platform dan masa tunggu sebelum saldo bisa ditarik</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.withdrawals.settings') }}" class="wd-form-row">
        @csrf
        <label class="wd-label">Komisi platform (%)
            <input class="wd-input" type="number" step="0.01" min="0" max="100" name="commission_percent" value="{{ $commission }}">
        </label>
        <label class="wd-label">Masa tunggu setelah selesai (hari)
            <input class="wd-input" type="number" min="0" max="60" name="hold_days" value="{{ $holdDays }}">
        </label>
        <button type="submit" class="ds-btn ds-btn-green" @disabled(! auth()->user()->isSuperAdmin())>Simpan</button>
    </form>
    <p class="wd-hint">Komisi dihitung dari nominal yang ditarik Seller. Berlaku untuk pengajuan berikutnya; permintaan yang sudah diajukan tetap memakai persentase saat diajukan. Hanya Super Admin yang dapat mengubah.</p>
</section>

<section class="ds-card">
    <div class="ds-card-head">
        <div>
            <h3 class="ds-card-title">Daftar Permintaan</h3>
            <p class="ds-card-sub">Transfer sebesar kolom Total Ditransfer ke rekening tujuan, lalu tandai beserta nomor referensi</p>
        </div>
    </div>

    <div class="ds-table-wrap">
        <table class="ds-table">
            <thead>
                <tr><th>Tanggal</th><th>Toko</th><th>Nominal Diajukan</th><th>Komisi Platform</th><th>Total Ditransfer</th><th>Rekening Tujuan</th><th>Status</th><th>Aksi / Catatan</th></tr>
            </thead>
            <tbody>
                @forelse ($withdrawals as $w)
                    @php $tone = ['pending' => 'orange', 'transferred' => 'green', 'rejected' => 'red'][$w->status] ?? 'yellow'; @endphp
                    <tr>
                        <td>{{ $w->created_at->translatedFormat('d M Y, H.i') }}</td>
                        <td><strong>{{ $w->store->name ?? '-' }}</strong></td>
                        <td>{{ $rp($w->amount) }}</td>
                        <td>{{ $rp($w->commission_amount) }}<br><span class="wd-sub">{{ rtrim(rtrim(number_format($w->commission_percent, 2), '0'), '.') }}%</span></td>
                        <td class="ds-price">{{ $rp($w->payout_amount ?: $w->amount) }}</td>
                        <td>
                            {{ $w->bank_name }}<br>
                            <strong>{{ $w->bank_account_number }}</strong><br>
                            <span class="wd-sub">a.n. {{ $w->bank_account_name }}</span>
                        </td>
                        <td><span class="ds-pill is-{{ $tone }}">{{ $w->statusLabel() }}</span></td>
                        <td>
                            @if ($w->isPending())
                                <div class="wd-actions">
                                    <form method="POST" action="{{ route('admin.withdrawals.transfer', $w) }}"
                                          onsubmit="return confirm('Pastikan kamu sudah mentransfer {{ $rp($w->payout_amount ?: $w->amount) }} ke rekening tujuan. Lanjutkan?')">
                                        @csrf
                                        <input class="wd-input" name="reference_number" placeholder="No. referensi transfer" required>
                                        <input class="wd-input" name="admin_note" placeholder="Catatan (opsional)">
                                        <button type="submit" class="ds-btn ds-btn-green">Tandai sudah ditransfer</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.withdrawals.reject', $w) }}"
                                          onsubmit="return confirm('Tolak permintaan ini? Dana kembali ke saldo Seller.')">
                                        @csrf
                                        <input class="wd-input" name="admin_note" placeholder="Alasan penolakan" required>
                                        <button type="submit" class="ds-btn wd-danger">Tolak</button>
                                    </form>
                                </div>
                            @else
                                @if ($w->reference_number) Ref: <strong>{{ $w->reference_number }}</strong><br>@endif
                                {{ $w->admin_note ?: '-' }}<br>
                                <span class="wd-sub">{{ $w->processor->name ?? '' }}{{ $w->processed_at ? ' · '.$w->processed_at->translatedFormat('d M Y, H.i') : '' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8">Belum ada permintaan pencairan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:16px">{{ $withdrawals->links() }}</div>
</section>
@endsection
