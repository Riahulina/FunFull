@extends('layouts.seller')

@section('title', 'Pengaturan Toko - Seller Funfull')
@section('page_title', 'Pengaturan')
@section('page_subtitle', 'Kelola profil toko, jam operasional, rekening pencairan, dan notifikasi')

@section('content')
{{-- $store & $banks dari Seller\SettingController@index --}}
<div class="ds-grid-2">
    {{-- PROFIL TOKO --}}
    <section class="ds-card">
        <div class="ds-card-head">
            <div>
                <h3 class="ds-card-title">Profil Toko</h3>
                <p class="ds-card-sub">Informasi ini ditampilkan kepada pelanggan di Funfull</p>
            </div>
            <label class="ds-switch">
                <input type="checkbox" {{ $store->is_open ? 'checked' : '' }} data-toggle-url="{{ route('seller.settings.open') }}">
                <span class="ds-switch-track"></span>
                <span class="ds-switch-text">Toko Buka</span>
            </label>
        </div>

        <form class="ds-form-grid" method="POST" action="{{ route('seller.settings.profile') }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="ds-field">
                <label class="ds-label" for="storeName">Nama Toko</label>
                <input class="ds-input" id="storeName" name="name" type="text" value="{{ old('name', $store->name) }}" required maxlength="120">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="ownerName">Nama Pemilik</label>
                <input class="ds-input" id="ownerName" name="owner_name" type="text" value="{{ old('owner_name', $store->owner_name) }}" required maxlength="120">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="storePhone">Nomor WhatsApp</label>
                <input class="ds-input" id="storePhone" name="phone" type="tel" value="{{ old('phone', $store->phone) }}" required>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="storeHours">Jam Operasional</label>
                <input class="ds-input" id="storeHours" name="hours" type="text" value="{{ old('hours', $store->hours) }}" maxlength="60">
            </div>
            <div class="ds-field is-full">
                <label class="ds-label" for="storeAddress">Alamat Toko</label>
                <input class="ds-input" id="storeAddress" name="address" type="text" value="{{ old('address', $store->address) }}" required maxlength="255">
            </div>
            <div class="ds-field is-full">
                <label class="ds-label" for="storeDesc">Deskripsi Toko</label>
                <textarea class="ds-textarea" id="storeDesc" name="description" maxlength="1000">{{ old('description', $store->description) }}</textarea>
            </div>
            <div class="ds-field is-full">
                <label class="ds-label" for="storeLogo">Logo Toko (maks 1 MB)</label>
                <div style="display:flex;gap:12px;align-items:center">
                    @if ($store->logoUrl())<img src="{{ $store->logoUrl() }}" alt="Logo" class="ds-thumb">@endif
                    <input class="ds-input" id="storeLogo" name="logo_file" type="file" accept="image/png,image/jpeg,image/webp">
                </div>
            </div>
            <div class="ds-field is-full" style="display:flex;justify-content:flex-end;">
                <button type="submit" class="ds-btn ds-btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </section>

    {{-- REKENING & NOTIFIKASI --}}
    <div style="display:grid;gap:20px;">
        <section class="ds-card">
            <div class="ds-card-head">
                <div>
                    <h3 class="ds-card-title">Rekening Pencairan Dana</h3>
                    <p class="ds-card-sub">Tujuan transfer pendapatan penjualan (tidak ditampilkan ke Admin/pelanggan)</p>
                </div>
            </div>

            <form class="ds-form-grid" method="POST" action="{{ route('seller.settings.bank') }}">
                @csrf @method('PUT')
                <div class="ds-field is-full">
                    <label class="ds-label" for="bankName">Nama Bank / E-Wallet</label>
                    <select class="ds-select" id="bankName" name="bank_name">
                        @foreach ($banks as $bank)
                            <option @selected(old('bank_name', $store->bank_name) === $bank)>{{ $bank }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="ds-field is-full">
                    <label class="ds-label" for="bankAcc">Nomor Rekening</label>
                    <input class="ds-input" id="bankAcc" name="bank_account" type="text" inputmode="numeric" value="{{ old('bank_account', $store->bank_account) }}" required>
                </div>
                <div class="ds-field is-full">
                    <label class="ds-label" for="bankHolder">Atas Nama</label>
                    <input class="ds-input" id="bankHolder" name="bank_holder" type="text" value="{{ old('bank_holder', $store->bank_holder) }}" required>
                </div>
                <div class="ds-field is-full" style="display:flex;justify-content:flex-end;">
                    <button type="submit" class="ds-btn ds-btn-green">Update Rekening</button>
                </div>
            </form>
        </section>

        <section class="ds-card">
            <div class="ds-card-head">
                <h3 class="ds-card-title">Preferensi Notifikasi</h3>
            </div>
            <div style="display:grid;gap:14px;">
                @foreach ([
                    'sound' => ['Suara notifikasi pesanan masuk', true],
                    'auto_accept' => ['Terima otomatis pesanan QRIS Lunas (aktif setelah payment gateway terpasang)', false],
                    'daily_email' => ['Ringkasan penjualan harian via email', true],
                ] as $key => [$label, $default])
                    <label class="ds-switch" style="justify-content:space-between;">
                        <span class="ds-switch-text">{{ $label }}</span>
                        <input type="checkbox" {{ $store->pref($key, $default) ? 'checked' : '' }} data-pref="{{ $key }}">
                        <span class="ds-switch-track"></span>
                    </label>
                @endforeach
            </div>
        </section>

        <section class="ds-card">
            <div class="ds-card-head">
                <div>
                    <h3 class="ds-card-title">Ulasan untuk Funfull</h3>
                    <p class="ds-card-sub">Bagikan pengalaman berjualan di Funfull (tampil di beranda)</p>
                </div>
            </div>
            @php $pr = auth()->user()->platformReview; @endphp
            <form class="ds-form-grid" method="POST" action="{{ route('platform-review.store') }}">
                @csrf
                <div class="ds-field">
                    <label class="ds-label" for="prRating">Rating</label>
                    <select class="ds-select" id="prRating" name="rating">
                        @for ($i = 5; $i >= 1; $i--)
                            <option value="{{ $i }}" @selected(($pr?->rating ?? 5) === $i)>{{ str_repeat('★', $i) }}</option>
                        @endfor
                    </select>
                </div>
                <div class="ds-field">
                    <label class="ds-label" for="prTitle">Judul</label>
                    <input class="ds-input" id="prTitle" name="judul" maxlength="120" value="{{ $pr?->title }}">
                </div>
                <div class="ds-field is-full">
                    <label class="ds-label" for="prComment">Ulasan</label>
                    <textarea class="ds-textarea" id="prComment" name="komentar" required minlength="5" maxlength="1000">{{ $pr?->comment }}</textarea>
                </div>
                <div class="ds-field is-full" style="display:flex;justify-content:flex-end;">
                    <button type="submit" class="ds-btn ds-btn-outline">{{ $pr ? 'Perbarui Ulasan' : 'Kirim Ulasan' }}</button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-toggle-url]').forEach(function (cb) {
        cb.addEventListener('change', function () {
            ff.request(cb.dataset.toggleUrl, { method: 'PATCH', body: { aktif: cb.checked } })
                .then(function (res) { funfullToast(res.message); })
                .catch(function (err) { cb.checked = !cb.checked; funfullToast(err.message); });
        });
    });
    document.querySelectorAll('[data-pref]').forEach(function (cb) {
        cb.addEventListener('change', function () {
            ff.request(@json(route('seller.settings.prefs')), { method: 'PATCH', body: { key: cb.dataset.pref, aktif: cb.checked } })
                .then(function (res) { funfullToast(res.message); })
                .catch(function (err) { cb.checked = !cb.checked; funfullToast(err.message); });
        });
    });
</script>
@endpush
