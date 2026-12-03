@extends('layouts.admin')

@php
    // $orders, $counts, $presetTab dari Admin\AdminPageController@orders
    $titles = ['semua' => 'Semua Transaksi', 'aktif' => 'Transaksi Berjalan', 'riwayat' => 'Riwayat Transaksi'];
    $pageTitle = $titles[$presetTab] ?? 'Transaksi';
    $groupOf = fn ($o) => in_array($o->status, ['selesai', 'dibatalkan']) ? 'riwayat' : 'aktif';
@endphp

@section('title', $pageTitle . ' - Admin Funfull')
@section('page_title', 'Transaksi')
@section('page_subtitle', 'Pantau seluruh transaksi pesanan pelanggan di semua toko mitra Funfull')

@section('content')
<p class="ds-card-sub">Admin memantau transaksi (maks. 500 terbaru); pemrosesan pesanan dilakukan Seller.</p>
<section class="ds-card">
    <div class="ds-toolbar" style="margin-bottom:18px;">
        <div class="ds-tabs" role="tablist">
            @foreach ($titles as $key => $label)
                <button type="button" class="ds-tab {{ $presetTab === $key ? 'is-active' : '' }}" data-adm-order-tab="{{ $key }}">{{ $label }} <span class="ds-tab-count">{{ $counts[$key] }}</span></button>
            @endforeach
        </div>

        <div class="ds-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="search" id="admOrderSearch" placeholder="Cari kode, nama pelanggan, atau toko...">
        </div>
    </div>

    <div class="ds-table-wrap">
        <table class="ds-table" id="admOrdersTable">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Toko (Seller)</th>
                    <th>Ringkasan Item</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $o)
                    @php
                        $group = $groupOf($o);
                        $hideInit = $presetTab !== 'semua' && $group !== $presetTab;
                        $hasIssue = $o->complaints->isNotEmpty();
                        $detail = [
                            'kode' => '#'.$o->code, 'waktu' => $o->created_at->translatedFormat('d M Y, H.i'),
                            'pelanggan' => $o->customer_name, 'toko' => $o->store?->name, 'layanan' => $o->typeLabel(),
                            'item' => $o->itemsSummary(), 'subtotal' => $o->subtotal, 'diskon' => $o->discount, 'biaya' => $o->service_fee, 'total' => $o->total,
                            'bayar' => $o->paymentLabel(), 'kodeBayar' => $o->payment?->code, 'status' => $o->statusLabel(),
                            'timeline' => array_values(array_filter([
                                'Dibuat '.$o->created_at->format('d/m H.i'),
                                $o->paid_at ? 'Dibayar '.$o->paid_at->format('d/m H.i') : null,
                                $o->accepted_at ? 'Diterima toko '.$o->accepted_at->format('d/m H.i') : null,
                                $o->ready_at ? 'Siap '.$o->ready_at->format('d/m H.i') : null,
                                $o->completed_at ? 'Selesai '.$o->completed_at->format('d/m H.i') : null,
                                $o->cancelled_at ? 'Dibatalkan '.$o->cancelled_at->format('d/m H.i').' — '.$o->cancel_reason : null,
                            ])),
                            'pengaduan' => $o->complaints->map(fn ($c) => $c->code.' · '.$c->statusLabel())->implode(', '),
                        ];
                    @endphp
                    <tr data-group="{{ $group }}" data-search="{{ strtolower($o->code . ' ' . $o->customer_name . ' ' . $o->store?->name) }}" @if($hideInit) hidden @endif>
                        <td>
                            <p class="ds-cell-title">#{{ $o->code }}</p>
                            <p class="ds-cell-sub">{{ $o->created_at->translatedFormat('d M, H.i') }}</p>
                        </td>
                        <td>{{ $o->customer_name }}</td>
                        <td><strong>{{ $o->store?->name }}</strong></td>
                        <td>{{ \Illuminate\Support\Str::limit($o->itemsSummary(), 60) }}</td>
                        <td class="ds-price">Rp{{ number_format($o->total, 0, ',', '.') }} <span class="ds-cell-sub" style="display:block;font-weight:500;">{{ $o->paymentLabel() }}</span></td>
                        <td><span class="ds-pill is-{{ $hasIssue ? 'red' : $o->statusTone() }}">{{ $hasIssue ? 'Ada Pengaduan' : $o->statusLabel() }}</span></td>
                        <td>
                            <div class="ds-actions">
                                <button type="button" class="ds-btn ds-btn-outline ds-btn-sm" onclick="showAdminOrder({{ json_encode($detail) }})">Pantau</button>
                                @if ($hasIssue)
                                    <a href="/admin/pengaduan" class="ds-btn ds-btn-primary ds-btn-sm">Tinjau kendala</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada transaksi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="ds-modal" id="admOrderModal" hidden>
    <div class="ds-modal-dialog">
        <div class="ds-modal-head">
            <h3 id="admOrderTitle">Detail Transaksi</h3>
            <button type="button" class="ds-btn ds-btn-outline ds-btn-icon" onclick="funfullCloseModal('admOrderModal')">✕</button>
        </div>
        <div id="admOrderBody" style="display:grid;gap:8px;font-size:14px"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function showAdminOrder(o) {
        const rp = (n) => 'Rp' + Number(n).toLocaleString('id-ID');
        const rows = [
            ['Waktu', o.waktu], ['Pelanggan', o.pelanggan], ['Toko', o.toko], ['Layanan', o.layanan], ['Item', o.item],
            ['Subtotal', rp(o.subtotal)], ['Diskon', o.diskon ? '-' + rp(o.diskon) : '-'], ['Biaya layanan', rp(o.biaya)], ['Total', rp(o.total)],
            ['Pembayaran', o.bayar + (o.kodeBayar ? ' (' + o.kodeBayar + ')' : '')], ['Status', o.status], ['Pengaduan', o.pengaduan || '-'],
            ['Riwayat', o.timeline.join(' → ')],
        ];
        const body = document.getElementById('admOrderBody');
        body.replaceChildren();
        rows.forEach(([k, v]) => {
            const p = document.createElement('p');
            const b = document.createElement('strong');
            b.textContent = k + ': ';
            p.append(b, document.createTextNode(v));
            body.append(p);
        });
        document.getElementById('admOrderTitle').textContent = 'Transaksi ' + o.kode;
        funfullOpenModal('admOrderModal');
    }

    (function () {
        let active = @json($presetTab);
        const search = document.getElementById('admOrderSearch');
        const rows = document.querySelectorAll('#admOrdersTable tbody tr[data-group]');

        function apply() {
            const q = (search.value || '').trim().toLowerCase();
            rows.forEach(r => {
                const okTab = active === 'semua' || r.dataset.group === active;
                const okQ = !q || r.dataset.search.includes(q);
                r.hidden = !(okTab && okQ);
            });
        }

        document.querySelectorAll('[data-adm-order-tab]').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-adm-order-tab]').forEach(b => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                active = btn.dataset.admOrderTab;
                apply();
            });
        });
        if (search) search.addEventListener('input', apply);
    })();
</script>
@endpush
