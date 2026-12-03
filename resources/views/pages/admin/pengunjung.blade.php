@extends('layouts.admin')

@section('title', 'Analitik Pengunjung - Admin Funfull')
@section('page_title', 'Analitik Pengunjung')
@section('page_subtitle', 'Pantau pola kunjungan dan perilaku pengunjung di platform Funfull')

@section('content')
@php
    // $data (VisitorAnalytics::summary) dan $periods dari Admin\AdminVisitorController@index
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $period = $data['period'];
    $maxOf = fn (array $rows, string $key = 'count') => max(1, collect($rows)->max($key) ?: 1);
    $pct = fn ($v, $max) => $max > 0 ? max(2, round($v / $max * 100)) : 0;
    $totalAud = max(1, $data['audience']['login'] + $data['audience']['anonim']);
    $totalDev = max(1, collect($data['devices'])->sum('count'));
    $checkout = $data['funnel'][3] ?? ['count' => 0, 'of_total' => 0];
    $noData = $data['views'] === 0 && $data['unique'] === 0;
    $bar = 'height:10px;border-radius:999px;background:#E8B50A;';
    $track = 'background:var(--ds-cream-soft);border-radius:999px;overflow:hidden;';
@endphp

{{-- PILIH PERIODE --}}
<section class="ds-toolbar">
    <div class="ds-tabs" role="tablist">
        @foreach ($periods as $key => $label)
            <a href="{{ route('admin.visitors', ['periode' => $key]) }}" class="ds-tab {{ $period === (string) $key ? 'is-active' : '' }}" style="text-decoration:none;">{{ $label }}</a>
        @endforeach
    </div>
    <p class="ds-card-sub">Sejak {{ $data['from']->translatedFormat('d M Y') }} · admin & seller tidak dihitung · tanpa menyimpan IP</p>
</section>

@if ($noData)
    <div class="fx-alert info">Belum ada data kunjungan pada periode ini. Data terkumpul otomatis saat pengunjung membuka halaman Funfull.</div>
@endif

{{-- KPI --}}
<section class="ds-stats" aria-label="Ringkasan pengunjung">
    <x-dashboard.stat-card :value="$n($data['visits'])" label="Total Kunjungan" trend="Pengunjung per hari dihitung 1x" tone="green">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
    </x-dashboard.stat-card>
    <x-dashboard.stat-card :value="$n($data['unique'])" label="Pengunjung Unik" :trend="$n($data['audience']['login']).' login · '.$n($data['audience']['anonim']).' anonim'" tone="orange">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/></svg>
    </x-dashboard.stat-card>
    <x-dashboard.stat-card :value="$n($data['views'])" label="Halaman Dilihat (Page Views)" :trend="$data['unique'] > 0 ? number_format($data['views'] / $data['unique'], 1, ',', '.').' halaman per pengunjung' : '-'" tone="blue">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
    </x-dashboard.stat-card>
    <x-dashboard.stat-card :value="number_format($checkout['of_total'], 1, ',', '.').'%'" label="Lanjut ke Checkout" :trend="$n($checkout['count']).' dari '.$n($data['unique']).' pengunjung'" tone="yellow">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
    </x-dashboard.stat-card>
</section>

{{-- AKTIVITAS PER WAKTU --}}
<section class="ds-grid-2">
    <div class="ds-card">
        <div class="ds-card-head">
            <div><h3 class="ds-card-title">Aktivitas per Hari</h3><p class="ds-card-sub">Halaman dilihat (batang) dan pengunjung unik</p></div>
        </div>
        @php $dMax = $maxOf($data['daily'], 'views'); @endphp
        <div style="display:flex;align-items:flex-end;gap:{{ count($data['daily']) > 31 ? 1 : 4 }}px;height:190px;padding-top:8px;overflow-x:auto;">
            @foreach ($data['daily'] as $d)
                <div style="flex:1 0 {{ count($data['daily']) > 31 ? 6 : 18 }}px;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;gap:4px;"
                     title="{{ $d['label'] }}: {{ $n($d['views']) }} halaman dilihat, {{ $n($d['visitors']) }} pengunjung">
                    <div style="width:100%;border-radius:6px 6px 0 0;background:#E8B50A;height:{{ $d['views'] > 0 ? max(3, round($d['views'] / $dMax * 100)) : 0 }}%;"></div>
                </div>
            @endforeach
        </div>
        @if (count($data['daily']) <= 14)
            <div style="display:flex;gap:4px;margin-top:6px;font-size:11px;color:var(--ds-mut);">
                @foreach ($data['daily'] as $d)<span style="flex:1;text-align:center;">{{ $d['label'] }}</span>@endforeach
            </div>
        @endif
    </div>

    <div class="ds-card">
        <div class="ds-card-head">
            <div><h3 class="ds-card-title">Jam Paling Ramai</h3><p class="ds-card-sub">Halaman dilihat menurut jam (WIB)</p></div>
        </div>
        @php $hMax = $maxOf($data['hourly']); $peak = collect($data['hourly'])->sortByDesc('count')->first(); @endphp
        <div style="display:flex;align-items:flex-end;gap:3px;height:190px;padding-top:8px;">
            @foreach ($data['hourly'] as $h)
                <div style="flex:1;display:flex;flex-direction:column;justify-content:flex-end;height:100%;" title="Jam {{ $h['label'] }}.00: {{ $n($h['count']) }} halaman dilihat">
                    <div style="width:100%;border-radius:4px 4px 0 0;background:{{ $peak && $peak['count'] > 0 && $h['hour'] === $peak['hour'] ? '#E8731A' : '#F2D27A' }};height:{{ $h['count'] > 0 ? max(3, round($h['count'] / $hMax * 100)) : 0 }}%;"></div>
                </div>
            @endforeach
        </div>
        <div style="display:flex;justify-content:space-between;margin-top:6px;font-size:11px;color:var(--ds-mut);"><span>00</span><span>06</span><span>12</span><span>18</span><span>23</span></div>
        @if ($peak && $peak['count'] > 0)<p class="ds-card-sub" style="margin-top:8px;">Puncak ramai sekitar pukul <strong>{{ $peak['label'] }}.00</strong>.</p>@endif
    </div>
</section>

{{-- HALAMAN & MENU --}}
<section class="ds-grid-equal">
    <div class="ds-card">
        <div class="ds-card-head"><div><h3 class="ds-card-title">Halaman Paling Sering Dikunjungi</h3><p class="ds-card-sub">Berdasarkan jumlah halaman dilihat</p></div></div>
        @php $pMax = $maxOf($data['pages']); @endphp
        <div style="display:grid;gap:12px;">
            @forelse ($data['pages'] as $row)
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:4px;"><strong>{{ $loop->iteration }}. {{ $row['label'] }}</strong><span>{{ $n($row['count']) }}x <span class="ds-cell-sub">· {{ $n($row['visitors']) }} pengunjung</span></span></div>
                    <div style="{{ $track }}"><div style="{{ $bar }}width:{{ $pct($row['count'], $pMax) }}%;"></div></div>
                </div>
            @empty
                <p class="ds-card-sub">Belum ada data.</p>
            @endforelse
        </div>
    </div>

    <div class="ds-card">
        <div class="ds-card-head"><div><h3 class="ds-card-title">Menu Paling Sering Dilihat</h3><p class="ds-card-sub">Halaman detail menu · dan berapa kali masuk keranjang</p></div></div>
        <div class="ds-table-wrap">
            <table class="ds-table">
                <thead><tr><th>#</th><th>Menu</th><th>Dilihat</th><th>Ke keranjang</th></tr></thead>
                <tbody>
                    @forelse ($data['products'] as $p)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><strong>{{ $p['name'] }}</strong><br><span class="ds-cell-sub">{{ $p['store'] }}</span></td>
                            <td>{{ $n($p['views']) }}x</td>
                            <td>{{ $n($p['carts']) }}x</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="ds-cell-sub">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

{{-- PENCARIAN & PERANGKAT --}}
<section class="ds-grid-equal">
    <div class="ds-card">
        <div class="ds-card-head"><div><h3 class="ds-card-title">Kata Kunci Pencarian Populer</h3><p class="ds-card-sub">Yang diketik pengunjung di kolom cari Katalog</p></div></div>
        @php $kMax = $maxOf($data['keywords']); @endphp
        <div style="display:grid;gap:12px;">
            @forelse ($data['keywords'] as $row)
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:4px;"><strong>{{ $row['label'] }}</strong><span>{{ $n($row['count']) }}x</span></div>
                    <div style="{{ $track }}"><div style="{{ $bar }}width:{{ $pct($row['count'], $kMax) }}%;"></div></div>
                </div>
            @empty
                <p class="ds-card-sub">Belum ada pencarian.</p>
            @endforelse
        </div>
    </div>

    <div class="ds-card">
        <div class="ds-card-head"><div><h3 class="ds-card-title">Pengunjung & Perangkat</h3><p class="ds-card-sub">Login vs anonim, dan perangkat yang dipakai</p></div></div>
        <p class="ds-card-sub" style="margin-bottom:6px;">Status pengunjung</p>
        <div style="display:flex;height:14px;border-radius:999px;overflow:hidden;background:var(--ds-cream-soft);">
            <div style="width:{{ round($data['audience']['login'] / $totalAud * 100) }}%;background:#1E7B4A;" title="Login"></div>
            <div style="flex:1;background:#E8B50A;" title="Anonim"></div>
        </div>
        <div style="display:flex;gap:18px;margin:8px 0 18px;font-size:13.5px;flex-wrap:wrap;">
            <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#1E7B4A;"></span> Login <strong>{{ $n($data['audience']['login']) }}</strong> ({{ round($data['audience']['login'] / $totalAud * 100) }}%)</span>
            <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#E8B50A;"></span> Anonim <strong>{{ $n($data['audience']['anonim']) }}</strong> ({{ round($data['audience']['anonim'] / $totalAud * 100) }}%)</span>
        </div>
        <p class="ds-card-sub" style="margin-bottom:6px;">Perangkat</p>
        <div style="display:grid;gap:10px;">
            @foreach ($data['devices'] as $dev)
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:4px;"><strong>{{ $dev['label'] }}</strong><span>{{ $n($dev['count']) }} ({{ round($dev['count'] / $totalDev * 100) }}%)</span></div>
                    <div style="{{ $track }}"><div style="{{ $bar }}width:{{ $dev['count'] > 0 ? max(2, round($dev['count'] / $totalDev * 100)) : 0 }}%;"></div></div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- CORONG CHECKOUT --}}
<section class="ds-card">
    <div class="ds-card-head"><div><h3 class="ds-card-title">Dari Pengunjung sampai Memesan</h3><p class="ds-card-sub">Berapa pengunjung unik yang sampai di tiap tahap (persen dari seluruh pengunjung)</p></div></div>
    <div style="display:grid;gap:14px;">
        @foreach ($data['funnel'] as $stage)
            <div>
                <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px;font-size:14px;margin-bottom:4px;">
                    <strong>{{ $loop->iteration }}. {{ $stage['label'] }}</strong>
                    <span><strong>{{ $n($stage['count']) }}</strong> pengunjung · {{ number_format($stage['of_total'], 1, ',', '.') }}%
                        @if ($stage['of_prev'] !== null)<span class="ds-cell-sub">· {{ number_format($stage['of_prev'], 1, ',', '.') }}% dari tahap sebelumnya</span>@endif</span>
                </div>
                <div style="{{ $track }}height:16px;"><div style="height:16px;border-radius:999px;background:{{ $loop->last ? '#1E7B4A' : '#E8B50A' }};width:{{ $stage['count'] > 0 ? max(2, $stage['of_total']) : 0 }}%;"></div></div>
            </div>
        @endforeach
    </div>
</section>
@endsection
