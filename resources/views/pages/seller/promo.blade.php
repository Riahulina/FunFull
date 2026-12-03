@extends('layouts.seller')

@section('title', 'Promo & Diskon - Seller Funfull')
@section('page_title', 'Promo & Diskon')
@section('page_subtitle', 'Buat flash sale, penawaran spesial, dan voucher hemat untuk menarik pelanggan')

@section('content')
@php
    // $promos, $flashSales, $products, $stats dari Seller\PromoController@index
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $fsTone = ['Berlangsung' => 'green', 'Terjadwal' => 'blue', 'Habis' => 'orange', 'Berakhir' => 'red', 'Nonaktif' => 'red'];
@endphp

<section class="ds-stats ds-stats-3">
    <x-dashboard.stat-card :value="$stats['active']" label="Promo & Flash Sale Aktif" :trend="$stats['activeNote']" tone="green">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card :value="$stats['claims'].'x'" label="Total Klaim Promo" trend="Voucher terpakai + porsi flash sale" tone="orange">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <polyline points="20 6 9 17 4 12"/>
        </svg>
    </x-dashboard.stat-card>

    <x-dashboard.stat-card :value="$stats['revenue']" label="Penjualan dari Promo" :trend="$stats['share']" tone="yellow">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
        </svg>
    </x-dashboard.stat-card>
</section>

{{-- ================= FLASH SALE ================= --}}
<section class="ds-card">
    <div class="ds-card-head">
        <div>
            <h3 class="ds-card-title">⚡ Flash Sale</h3>
            <p class="ds-card-sub">Harga spesial dengan kuota & waktu terbatas — tampil di Beranda dan halaman Promo</p>
        </div>
        <button type="button" class="ds-btn ds-btn-primary" onclick="openFlashForm()" @disabled($products->isEmpty())>+ Jadwalkan Flash Sale</button>
    </div>

    <div class="ds-table-wrap">
        <table class="ds-table">
            <thead>
                <tr>
                    <th>Menu</th>
                    <th>Harga Flash</th>
                    <th>Waktu</th>
                    <th>Terjual</th>
                    <th>Status</th>
                    <th>Aktif</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($flashSales as $fs)
                    @php $pct = $fs->quota ? round($fs->sold / $fs->quota * 100) : 0; $label = $fs->statusLabel(); @endphp
                    <tr>
                        <td>
                            <p class="ds-cell-title">{{ $fs->product?->name ?? 'Menu dihapus' }}</p>
                            <p class="ds-cell-sub">Normal {{ $rp($fs->product?->price ?? 0) }} · maks {{ $fs->max_per_order }}/pesanan</p>
                        </td>
                        <td class="ds-price">{{ $rp($fs->flash_price) }}</td>
                        <td>{{ $fs->starts_at->translatedFormat('d M H.i') }} – {{ $fs->ends_at->translatedFormat('d M H.i') }}</td>
                        <td style="min-width:150px;">
                            <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:600;margin-bottom:4px;">
                                <span>{{ $fs->sold }}/{{ $fs->quota }}</span><span>{{ $pct }}%</span>
                            </div>
                            <div class="ds-progress"><span style="width:{{ $pct }}%"></span></div>
                        </td>
                        <td><span class="ds-pill is-{{ $fsTone[$label] ?? 'yellow' }}">{{ $label }}</span></td>
                        <td>
                            <label class="ds-switch">
                                <input type="checkbox" {{ $fs->is_active ? 'checked' : '' }} data-toggle-url="{{ route('seller.flash.toggle', $fs) }}">
                                <span class="ds-switch-track"></span>
                            </label>
                        </td>
                        <td>
                            <div class="ds-actions">
                                <button type="button" class="ds-btn ds-btn-outline ds-btn-sm" onclick="openFlashForm({{ json_encode([
                                    "url" => route("seller.flash.update", $fs), "product_id" => $fs->product_id, "flash_price" => $fs->flash_price,
                                    "quota" => $fs->quota, "max_per_order" => $fs->max_per_order,
                                    "starts_at" => $fs->starts_at->format("Y-m-d\TH:i"), "ends_at" => $fs->ends_at->format("Y-m-d\TH:i"),
                                ]) }})">Edit</button>
                                <form method="POST" action="{{ route('seller.flash.destroy', $fs) }}" onsubmit="return confirm('Hapus flash sale ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="ds-btn ds-btn-danger-soft ds-btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada flash sale. Jadwalkan flash sale pertama untuk menarik pembeli!</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- ================= VOUCHER / PROMO ================= --}}
<section class="ds-card">
    <div class="ds-card-head">
        <div>
            <h3 class="ds-card-title">Daftar Promo Toko</h3>
            <p class="ds-card-sub">Kode voucher yang dimasukkan pelanggan saat checkout (hanya berlaku untuk menu toko ini)</p>
        </div>
        <button type="button" class="ds-btn ds-btn-primary" onclick="openPromoForm()">+ Buat Promo Baru</button>
    </div>

    <div class="ds-table-wrap">
        <table class="ds-table">
            <thead>
                <tr>
                    <th>Nama Promo</th>
                    <th>Kode</th>
                    <th>Potongan</th>
                    <th>Periode</th>
                    <th>Kuota Terpakai</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($promos as $promo)
                    @php $pct = $promo->quota > 0 ? round(($promo->used / $promo->quota) * 100) : 0; @endphp
                    <tr>
                        <td>
                            <p class="ds-cell-title">{{ $promo->title }}</p>
                            <p class="ds-cell-sub">{{ $promo->label }}@if ($promo->min_order) · min. {{ $rp($promo->min_order) }}@endif</p>
                        </td>
                        <td><span class="ds-pill is-yellow">{{ $promo->code }}</span></td>
                        <td class="ds-price">{{ $promo->valueLabel() }}@if ($promo->max_discount)<br><small class="ds-cell-sub">maks {{ $rp($promo->max_discount) }}</small>@endif</td>
                        <td>{{ $promo->starts_at->translatedFormat('d M') }} - {{ $promo->ends_at->translatedFormat('d M Y') }}</td>
                        <td style="min-width:150px;">
                            <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:600;margin-bottom:4px;">
                                <span>{{ $promo->used }}/{{ $promo->quota ?: '∞' }}</span>
                                <span>{{ $promo->quota ? $pct.'%' : '' }}</span>
                            </div>
                            <div class="ds-progress"><span style="width:{{ $pct }}%"></span></div>
                        </td>
                        <td>
                            <label class="ds-switch">
                                <input type="checkbox" {{ $promo->is_active ? 'checked' : '' }} data-toggle-url="{{ route('seller.promo.toggle', $promo) }}">
                                <span class="ds-switch-track"></span>
                            </label>
                        </td>
                        <td>
                            <div class="ds-actions">
                                <button type="button" class="ds-btn ds-btn-outline ds-btn-sm" onclick="openPromoForm({{ json_encode([
                                    "url" => route("seller.promo.update", $promo), "title" => $promo->title, "code" => $promo->code, "label" => $promo->label,
                                    "type" => $promo->type, "value" => $promo->value, "min_order" => $promo->min_order, "max_discount" => $promo->max_discount,
                                    "quota" => $promo->quota, "starts_at" => $promo->starts_at->toDateString(), "ends_at" => $promo->ends_at->toDateString(),
                                ]) }})">Edit</button>
                                <form method="POST" action="{{ route('seller.promo.destroy', $promo) }}" onsubmit="return confirm('Hapus promo {{ $promo->code }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="ds-btn ds-btn-danger-soft ds-btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada promo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- MODAL PROMO --}}
<div class="ds-modal" id="addPromoModal" hidden>
    <div class="ds-modal-dialog">
        <div class="ds-modal-head">
            <h3 id="promoFormTitle">Buat Promo</h3>
            <button type="button" class="ds-btn ds-btn-outline ds-btn-icon" onclick="funfullCloseModal('addPromoModal')">✕</button>
        </div>

        <form class="ds-form-grid" id="promoForm" method="POST" action="{{ route('seller.promo.store') }}">
            @csrf
            <input type="hidden" name="_method" value="POST" id="promoFormMethod">
            <div class="ds-field is-full">
                <label class="ds-label" for="pName">Judul Promo</label>
                <input class="ds-input" id="pName" name="title" type="text" placeholder="Contoh: Diskon Akhir Pekan 25%" required maxlength="120">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="pCode">Kode Promo</label>
                <input class="ds-input" id="pCode" name="code" type="text" placeholder="WEEKEND25" required maxlength="40" style="text-transform:uppercase">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="pLabel">Jenis</label>
                <select class="ds-select" id="pLabel" name="label">
                    <option>Voucher Toko</option><option>Menu Murah</option><option>Paket Hemat</option>
                </select>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="pType">Tipe Potongan</label>
                <select class="ds-select" id="pType" name="type">
                    <option value="persen">Persen (%)</option><option value="nominal">Nominal (Rp)</option>
                </select>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="pDisc">Nilai Diskon</label>
                <input class="ds-input" id="pDisc" name="value" type="number" min="1" placeholder="25 atau 10000" required>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="pMin">Minimal Belanja (Rp)</label>
                <input class="ds-input" id="pMin" name="min_order" type="number" min="0" value="0">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="pMax">Maks. Potongan (Rp, opsional)</label>
                <input class="ds-input" id="pMax" name="max_discount" type="number" min="0">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="pQuota">Kuota (0 = tanpa batas)</label>
                <input class="ds-input" id="pQuota" name="quota" type="number" min="0" value="50" required>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="pStart">Tanggal Mulai</label>
                <input class="ds-input" id="pStart" name="starts_at" type="date" value="{{ today()->toDateString() }}" required>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="pEnd">Tanggal Berakhir</label>
                <input class="ds-input" id="pEnd" name="ends_at" type="date" value="{{ today()->addDays(10)->toDateString() }}" required>
            </div>
            <div class="ds-modal-foot" style="grid-column:1/-1;margin-top:4px;">
                <button type="button" class="ds-btn ds-btn-outline" onclick="funfullCloseModal('addPromoModal')">Batal</button>
                <button type="submit" class="ds-btn ds-btn-primary">Simpan Promo</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL FLASH SALE --}}
<div class="ds-modal" id="flashModal" hidden>
    <div class="ds-modal-dialog">
        <div class="ds-modal-head">
            <h3 id="flashFormTitle">Jadwalkan Flash Sale</h3>
            <button type="button" class="ds-btn ds-btn-outline ds-btn-icon" onclick="funfullCloseModal('flashModal')">✕</button>
        </div>

        <form class="ds-form-grid" id="flashForm" method="POST" action="{{ route('seller.flash.store') }}">
            @csrf
            <input type="hidden" name="_method" value="POST" id="flashFormMethod">
            <div class="ds-field is-full">
                <label class="ds-label" for="fProduct">Menu</label>
                <select class="ds-select" id="fProduct" name="product_id" required>
                    @foreach ($products as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} — {{ $rp($p->price) }} (stok {{ $p->stock }})</option>
                    @endforeach
                </select>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="fPrice">Harga Flash Sale (Rp)</label>
                <input class="ds-input" id="fPrice" name="flash_price" type="number" min="100" required>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="fQuota">Kuota Porsi</label>
                <input class="ds-input" id="fQuota" name="quota" type="number" min="1" value="20" required>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="fMax">Maks per Pesanan</label>
                <input class="ds-input" id="fMax" name="max_per_order" type="number" min="1" max="50" value="3" required>
            </div>
            <div class="ds-field"></div>
            <div class="ds-field">
                <label class="ds-label" for="fStart">Mulai</label>
                <input class="ds-input" id="fStart" name="starts_at" type="datetime-local" value="{{ now()->addMinutes(5)->format('Y-m-d\TH:i') }}" required>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="fEnd">Selesai</label>
                <input class="ds-input" id="fEnd" name="ends_at" type="datetime-local" value="{{ now()->addHours(3)->format('Y-m-d\TH:i') }}" required>
            </div>
            <div class="ds-modal-foot" style="grid-column:1/-1;margin-top:4px;">
                <button type="button" class="ds-btn ds-btn-outline" onclick="funfullCloseModal('flashModal')">Batal</button>
                <button type="submit" class="ds-btn ds-btn-primary">Simpan Flash Sale</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function fillForm(prefix, formId, modal, storeUrl, data, titles) {
        const form = document.getElementById(formId);
        form.reset();
        form.action = data ? data.url : storeUrl;
        document.getElementById(prefix + 'FormMethod').value = data ? 'PUT' : 'POST';
        document.getElementById(prefix + 'FormTitle').textContent = data ? titles[1] : titles[0];
        if (data) {
            Object.keys(data).forEach(function (k) {
                const el = form.querySelector('[name="' + k + '"]');
                if (el && k !== 'url') el.value = data[k] ?? '';
            });
        }
        funfullOpenModal(modal);
    }
    function openPromoForm(d) { fillForm('promo', 'promoForm', 'addPromoModal', @json(route('seller.promo.store')), d, ['Buat Promo', 'Edit Promo']); }
    function openFlashForm(d) { fillForm('flash', 'flashForm', 'flashModal', @json(route('seller.flash.store')), d, ['Jadwalkan Flash Sale', 'Edit Flash Sale']); }

    document.querySelectorAll('[data-toggle-url]').forEach(function (cb) {
        cb.addEventListener('change', function () {
            ff.request(cb.dataset.toggleUrl, { method: 'PATCH', body: { aktif: cb.checked } })
                .then(function (res) { funfullToast(res.message); })
                .catch(function (err) { cb.checked = !cb.checked; funfullToast(err.message); });
        });
    });
</script>
@endpush
