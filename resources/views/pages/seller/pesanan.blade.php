@extends('layouts.seller')

@section('title', 'Pesanan Masuk - Seller Funfull')
@section('page_title', 'Pesanan Masuk')
@section('page_subtitle', 'Terima, proses, dan selesaikan pesanan pelanggan secara real-time')

@section('content')
@php
    // $orders & $counts dari Seller\OrderController@index (hanya pesanan toko ini)
    $tabs = ['semua' => 'Semua', 'menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'siap' => 'Siap Diambil', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
    $nextLabel = ['menunggu' => ['Terima', 'ds-btn-green'], 'diproses' => ['Siap', 'ds-btn-primary'], 'siap' => ['Selesaikan', 'ds-btn-green']];
    // tombol "Lunas" manual hanya muncul selama PAYMENT_DRIVER=manual (belum ada payment gateway)
    $manualPayment = \App\Services\PaymentService::isManual();
@endphp

<section class="ds-card">
    <div class="ds-toolbar" style="margin-bottom: 18px;">
        <div class="ds-tabs" role="tablist">
            @foreach ($tabs as $key => $label)
                <button type="button" class="ds-tab {{ $loop->first ? 'is-active' : '' }}" data-order-tab="{{ $key }}">
                    {{ $label }} <span class="ds-tab-count">{{ $key === 'semua' ? $orders->count() : ($counts[$key] ?? 0) }}</span>
                </button>
            @endforeach
        </div>

        <div class="ds-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="search" id="sellerOrderSearch" placeholder="Cari kode pesanan atau nama pelanggan...">
        </div>
    </div>

    <div class="ds-table-wrap">
        <table class="ds-table" id="sellerOrdersTable">
            <thead>
                <tr>
                    <th>Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Daftar Item</th>
                    <th>Layanan & Bayar</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    @php
                        $detail = [
                            'kode' => '#'.$order->code,
                            'pelanggan' => $order->customer_name,
                            'hp' => $order->customer_phone,
                            'tipe' => $order->typeLabel().($order->address ? ' · '.$order->address : ''),
                            'bayar' => $order->paymentLabel(),
                            'items' => $order->itemsSummary(),
                            'catatan' => $order->note ?: '-',
                            'total' => $order->total,
                            'diskon' => $order->discount,
                            'promo' => $order->promo_code,
                            'waktu' => $order->created_at->translatedFormat('d M Y, H.i'),
                            'status' => $order->statusLabel(),
                        ];
                    @endphp
                    <tr data-status="{{ $order->status }}" data-search="{{ strtolower($order->code . ' ' . $order->customer_name . ' ' . $order->itemsSummary()) }}">
                        <td>
                            <p class="ds-cell-title">#{{ $order->code }}</p>
                            <p class="ds-cell-sub">{{ $order->created_at->translatedFormat('d M, H.i') }} WIB</p>
                        </td>
                        <td>
                            <p class="ds-cell-title">{{ $order->customer_name }}</p>
                            <p class="ds-cell-sub">{{ $order->customer_phone }}</p>
                        </td>
                        <td>
                            <p class="ds-cell-title" style="font-weight:600;">{{ $order->itemsSummary() }}</p>
                            <p class="ds-cell-sub">Catatan: {{ $order->note ?: '-' }}</p>
                        </td>
                        <td>
                            <p class="ds-cell-title" style="font-weight:600;">{{ $order->typeLabel() }}</p>
                            <p class="ds-cell-sub">{{ $order->paymentLabel() }}</p>
                        </td>
                        <td class="ds-price">Rp{{ number_format($order->total, 0, ',', '.') }}</td>
                        <td>
                            <span class="ds-pill is-{{ $order->statusTone() }}" data-status-pill>{{ $order->statusLabel() }}</span>
                        </td>
                        <td>
                            <div class="ds-actions" style="flex-wrap:wrap">
                                @if ($order->awaitingPayment())
                                    <span class="ds-pill is-orange" title="Pesanan non-COD baru bisa diproses setelah lunas">Menunggu bayar</span>
                                @endif
                                @if (isset($nextLabel[$order->status]) && ! $order->awaitingPayment())
                                    <form method="POST" action="{{ route('seller.orders.advance', $order) }}">
                                        @csrf
                                        <button type="submit" class="ds-btn {{ $nextLabel[$order->status][1] }} ds-btn-sm">{{ $nextLabel[$order->status][0] }}</button>
                                    </form>
                                @endif
                                @if (in_array($order->status, ['menunggu', 'diproses']))
                                    <form method="POST" action="{{ route('seller.orders.reject', $order) }}" onsubmit="return askReason(this, 'Alasan menolak / membatalkan pesanan:')">
                                        @csrf
                                        <input type="hidden" name="alasan">
                                        <button type="submit" class="ds-btn ds-btn-danger-soft ds-btn-sm">Tolak</button>
                                    </form>
                                @endif
                                @if ($manualPayment && $order->payment_status === 'belum_bayar' && $order->status !== 'dibatalkan')
                                    <form method="POST" action="{{ route('seller.orders.paid', $order) }}" onsubmit="return confirm('Tandai pembayaran pesanan ini sudah lunas?')">
                                        @csrf
                                        <button type="submit" class="ds-btn ds-btn-outline ds-btn-sm" title="Konfirmasi manual sebelum payment gateway terpasang">Lunas</button>
                                    </form>
                                @endif
                                <button
                                    type="button"
                                    class="ds-btn ds-btn-outline ds-btn-sm"
                                    onclick='showSellerOrderDetail(@json($detail))'
                                >
                                    Detail
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="ds-empty" id="sellerOrderEmpty" @if($orders->isNotEmpty()) hidden @endif>
        <strong>Pesanan tidak ditemukan</strong>
        <p>Coba ubah filter status atau kata kunci pencarian.</p>
    </div>
</section>

{{-- MODAL DETAIL PESANAN --}}
<div class="ds-modal" id="sellerOrderModal" hidden>
    <div class="ds-modal-dialog">
        <div class="ds-modal-head">
            <h3 id="modalOrderCode">Detail Pesanan</h3>
            <button type="button" class="ds-btn ds-btn-outline ds-btn-icon" onclick="funfullCloseModal('sellerOrderModal')" aria-label="Tutup">✕</button>
        </div>

        <div style="display:grid;gap:12px;">
            <div class="ds-card" style="padding:14px 16px;background:var(--ds-cream-soft);">
                <p class="ds-cell-sub">Pelanggan</p>
                <p class="ds-cell-title" id="modalOrderCustomer"></p>
                <p class="ds-cell-sub" id="modalOrderService"></p>
            </div>
            <div class="ds-card" style="padding:14px 16px;">
                <p class="ds-cell-sub">Item Dipesan</p>
                <p class="ds-cell-title" id="modalOrderItems"></p>
                <p class="ds-cell-sub" id="modalOrderNote" style="margin-top:6px;"></p>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 4px;">
                <span style="font-weight:700;">Total Pembayaran</span>
                <span class="ds-price" style="font-size:18px;" id="modalOrderTotal"></span>
            </div>
        </div>

        <div class="ds-modal-foot">
            <button type="button" class="ds-btn ds-btn-outline" onclick="funfullCloseModal('sellerOrderModal')">Tutup</button>
            <button type="button" class="ds-btn ds-btn-primary" onclick="printOrder()">Cetak Struk</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        let activeTab = 'semua';
        const rows = document.querySelectorAll('#sellerOrdersTable tbody tr');
        const searchInput = document.getElementById('sellerOrderSearch');
        const empty = document.getElementById('sellerOrderEmpty');

        function applyFilter() {
            const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
            let visible = 0;
            rows.forEach(function (row) {
                const matchTab = activeTab === 'semua' || row.dataset.status === activeTab;
                const matchQ = !q || (row.dataset.search || '').includes(q);
                const show = matchTab && matchQ;
                row.hidden = !show;
                if (show) visible++;
            });
            if (empty) empty.hidden = visible > 0;
        }

        document.querySelectorAll('[data-order-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('[data-order-tab]').forEach(b => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                activeTab = btn.dataset.orderTab;
                applyFilter();
            });
        });

        if (searchInput) searchInput.addEventListener('input', applyFilter);
    })();

    let currentOrder = null;

    function askReason(form, label) {
        const reason = prompt(label);
        if (!reason || !reason.trim()) return false;
        form.querySelector('[name="alasan"]').value = reason.trim();
        return true;
    }

    function printOrder() {
        if (!currentOrder) return;
        const o = currentOrder;
        const w = window.open('', '_blank', 'width=380,height=600');
        if (!w) return;
        const esc = (v) => String(v).replace(/[&<>"]/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]));
        w.document.write('<pre style="font:13px monospace">' + esc([
            @json(auth()->user()->store->name), o.waktu, '------------------------------',
            'Pesanan : ' + o.kode, 'Nama    : ' + o.pelanggan, 'Layanan : ' + o.tipe, '',
            o.items.split(', ').join('\n'), '', 'Catatan : ' + o.catatan,
            o.diskon ? 'Diskon  : -Rp' + Number(o.diskon).toLocaleString('id-ID') : '',
            'TOTAL   : Rp' + Number(o.total).toLocaleString('id-ID'), o.bayar,
        ].join('\n')) + '</pre>');
        w.document.close();
        w.print();
    }

    function showSellerOrderDetail(order) {
        currentOrder = order;
        document.getElementById('modalOrderCode').textContent = 'Detail ' + order.kode;
        document.getElementById('modalOrderCustomer').textContent = order.pelanggan + ' (' + order.hp + ')';
        document.getElementById('modalOrderService').textContent = order.tipe + ' · ' + order.bayar;
        document.getElementById('modalOrderItems').textContent = order.items;
        document.getElementById('modalOrderNote').textContent = 'Catatan: ' + order.catatan + (order.promo ? ' · Promo ' + order.promo : '') + ' · Status: ' + order.status;
        document.getElementById('modalOrderTotal').textContent = 'Rp' + Number(order.total).toLocaleString('id-ID');
        funfullOpenModal('sellerOrderModal');
    }
</script>
@endpush
