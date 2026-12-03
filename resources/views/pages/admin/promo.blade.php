@extends('layouts.admin')

@section('title', 'Promo Platform - Admin Funfull')
@section('page_title', 'Promo Platform')
@section('page_subtitle', 'Atur kampanye promo global, voucher platform, dan kuota subsidi Funfull')

@section('content')
{{-- $campaigns & $subsidy dari Admin\AdminPageController@promos --}}
@php $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.'); @endphp
<section class="ds-card">
    <div class="ds-card-head">
        <div>
            <h3 class="ds-card-title">Kampanye & Voucher Platform</h3>
            <p class="ds-card-sub">Berlaku untuk semua toko mitra, tampil di halaman Promo pengguna. Total subsidi terpakai: <strong>{{ $subsidy }}</strong></p>
        </div>
        <button type="button" class="ds-btn ds-btn-primary" onclick="openCampaign()">+ Buat Kampanye Promo</button>
    </div>

    <div class="ds-table-wrap">
        <table class="ds-table">
            <thead>
                <tr>
                    <th>Kampanye Promo</th>
                    <th>Kode Voucher</th>
                    <th>Potongan</th>
                    <th>Periode</th>
                    <th>Kuota Nasional</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($campaigns as $cp)
                    @php $pct = $cp->quota ? round(($cp->used / $cp->quota) * 100) : 0; @endphp
                    <tr>
                        <td>
                            <p class="ds-cell-title">{{ $cp->title }}</p>
                            <p class="ds-cell-sub">{{ $cp->scopeLabel() }} · {{ $cp->label }}@if ($cp->min_order) · min. {{ $rp($cp->min_order) }}@endif</p>
                        </td>
                        <td><span class="ds-pill is-yellow">{{ $cp->code }}</span></td>
                        <td class="ds-price">{{ $cp->valueLabel() }}@if ($cp->max_discount) <span class="ds-cell-sub" style="display:block">maks {{ $rp($cp->max_discount) }}</span>@endif</td>
                        <td>{{ $cp->starts_at->translatedFormat('d M') }} – {{ $cp->ends_at->translatedFormat('d M Y') }}</td>
                        <td style="min-width:160px;">
                            <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:600;margin-bottom:4px;">
                                <span>{{ $cp->used }}/{{ $cp->quota ?: '∞' }}</span>
                                <span>{{ $cp->quota ? $pct.'%' : '' }}</span>
                            </div>
                            <div class="ds-progress"><span style="width:{{ $pct }}%"></span></div>
                        </td>
                        <td>
                            <label class="ds-switch">
                                <input type="checkbox" {{ $cp->is_active ? 'checked' : '' }} data-toggle-url="{{ route('admin.promos.toggle', $cp) }}">
                                <span class="ds-switch-track"></span>
                            </label>
                        </td>
                        <td>
                            <div class="ds-actions">
                                <button type="button" class="ds-btn ds-btn-outline ds-btn-sm" onclick="openCampaign({{ json_encode([
                                    'url' => route('admin.promos.update', $cp), 'title' => $cp->title, 'code' => $cp->code, 'label' => $cp->label, 'type' => $cp->type,
                                    'value' => $cp->value, 'min_order' => $cp->min_order, 'max_discount' => $cp->max_discount, 'quota' => $cp->quota,
                                    'starts_at' => $cp->starts_at->toDateString(), 'ends_at' => $cp->ends_at->toDateString(),
                                ]) }})">Edit</button>
                                @if ($cp->isUsable())
                                    <form method="POST" action="{{ route('admin.promos.end', $cp) }}" onsubmit="return confirm('Akhiri kampanye {{ $cp->code }} sekarang?')">
                                        @csrf
                                        <button type="submit" class="ds-btn ds-btn-danger-soft ds-btn-sm">Akhiri</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada kampanye promo platform.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="ds-modal" id="admPromoModal" hidden>
    <div class="ds-modal-dialog">
        <div class="ds-modal-head">
            <h3 id="admPromoTitle">Kampanye Promo Platform</h3>
            <button type="button" class="ds-btn ds-btn-outline ds-btn-icon" onclick="funfullCloseModal('admPromoModal')">✕</button>
        </div>
        <form class="ds-form-grid" id="admPromoForm" method="POST" action="{{ route('admin.promos.store') }}">
            @csrf
            <input type="hidden" name="_method" value="POST" id="admPromoMethod">
            <div class="ds-field is-full">
                <label class="ds-label" for="apTitle">Nama Kampanye</label>
                <input class="ds-input" id="apTitle" name="title" type="text" placeholder="Contoh: Promo Akhir Tahun Funfull" required maxlength="120">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="apCode">Kode Voucher</label>
                <input class="ds-input" id="apCode" name="code" type="text" placeholder="FUN2026" required maxlength="40" style="text-transform:uppercase">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="apLabel">Jenis</label>
                <select class="ds-select" id="apLabel" name="label"><option>Voucher Toko</option><option>Menu Murah</option><option>Paket Hemat</option></select>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="apType">Tipe Potongan</label>
                <select class="ds-select" id="apType" name="type"><option value="persen">Persen (%)</option><option value="nominal">Nominal (Rp)</option></select>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="apValue">Nilai</label>
                <input class="ds-input" id="apValue" name="value" type="number" min="1" required>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="apMin">Minimal Belanja (Rp)</label>
                <input class="ds-input" id="apMin" name="min_order" type="number" min="0" value="0">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="apMax">Maks. Potongan (Rp)</label>
                <input class="ds-input" id="apMax" name="max_discount" type="number" min="0">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="apQuota">Kuota (0 = tanpa batas)</label>
                <input class="ds-input" id="apQuota" name="quota" type="number" min="0" value="500" required>
            </div>
            <div class="ds-field"></div>
            <div class="ds-field">
                <label class="ds-label" for="apStart">Mulai</label>
                <input class="ds-input" id="apStart" name="starts_at" type="date" value="{{ today()->toDateString() }}" required>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="apEnd">Berakhir</label>
                <input class="ds-input" id="apEnd" name="ends_at" type="date" value="{{ today()->addDays(14)->toDateString() }}" required>
            </div>
            <div class="ds-modal-foot" style="grid-column:1/-1;margin-top:4px;">
                <button type="button" class="ds-btn ds-btn-outline" onclick="funfullCloseModal('admPromoModal')">Batal</button>
                <button type="submit" class="ds-btn ds-btn-primary">Simpan Kampanye</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openCampaign(d) {
        const f = document.getElementById('admPromoForm');
        f.reset();
        f.action = d ? d.url : @json(route('admin.promos.store'));
        document.getElementById('admPromoMethod').value = d ? 'PUT' : 'POST';
        document.getElementById('admPromoTitle').textContent = d ? 'Edit Kampanye' : 'Kampanye Promo Platform';
        if (d) Object.keys(d).forEach(k => { const el = f.querySelector('[name="' + k + '"]'); if (el && k !== 'url') el.value = d[k] ?? ''; });
        funfullOpenModal('admPromoModal');
    }
    document.querySelectorAll('[data-toggle-url]').forEach(function (cb) {
        cb.addEventListener('change', function () {
            ff.request(cb.dataset.toggleUrl, { method: 'PATCH', body: { aktif: cb.checked } })
                .then(function (res) { funfullToast(res.message); })
                .catch(function (err) { cb.checked = !cb.checked; funfullToast(err.message); });
        });
    });
</script>
@endpush
