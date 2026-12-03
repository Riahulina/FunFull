@extends('layouts.app')

@section('title', 'Data Pemesanan - Funfull')

@section('content')

@php
    // $preview (CheckoutService::preview) & $form (isian sebelumnya) dari CheckoutController
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $val = fn ($k, $old) => old($old, $form[$k] ?? '');
@endphp

<section class="ff-page">
    <div class="container">

        {{-- STEPPER --}}
        <div class="ff-steps">
            <div class="ff-step is-on"><span class="ff-step-n">1</span> Keranjang</div>
            <div class="ff-step is-on"><span class="ff-step-n">2</span> Data Pemesanan</div>
            <div class="ff-step"><span class="ff-step-n">3</span> Pembayaran</div>
        </div>

        <form class="ff-layout" method="POST" action="{{ route('checkout.details.store') }}" novalidate>
            @csrf

            {{-- FORM --}}
            <div class="ff-form">
                @if ($errors->any())
                    <div class="fx-alert err">
                        Periksa kembali isian berikut:
                        <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <div class="ff-block">
                    <h1 class="ff-h2">Data Pemesan</h1>

                    <div class="ff-fields">
                        <div class="ff-field">
                            <svg class="ff-ico" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <label for="nama_pemesan" class="ff-sr">Nama lengkap</label>
                            <input type="text" id="nama_pemesan" name="nama_pemesan" class="ff-input" placeholder="Nama lengkap" autocomplete="name" value="{{ $val('customer_name', 'nama_pemesan') }}" required>
                        </div>

                        <div class="ff-field">
                            <svg class="ff-ico" viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            <label for="telepon_pemesan" class="ff-sr">Nomor telepon</label>
                            <input type="tel" id="telepon_pemesan" name="telepon_pemesan" class="ff-input" placeholder="Nomor telepon (08xxxxxxxxxx)" autocomplete="tel" value="{{ $val('customer_phone', 'telepon_pemesan') }}" required>
                        </div>
                    </div>
                </div>

                <div class="ff-block">
                    <h2 class="ff-h2">Tipe Pemesan</h2>

                    <div class="ff-radio-group">
                        <label class="ff-radio-opt">
                            <input type="radio" name="tipe_pemesan" value="delivery" @checked($val('order_type', 'tipe_pemesan') === 'delivery')>
                            <span class="ff-radio"></span>
                            <span>Delivery</span>
                        </label>

                        <label class="ff-radio-opt">
                            <input type="radio" name="tipe_pemesan" value="pickup" @checked($val('order_type', 'tipe_pemesan') !== 'delivery')>
                            <span class="ff-radio"></span>
                            <span>Pick UP</span>
                        </label>
                    </div>
                </div>

                {{-- Alamat hanya muncul kalau memilih Delivery --}}
                <div class="ff-block" id="alamatWrap" hidden>
                    <h2 class="ff-h2">Alamat Pengiriman</h2>
                    <label for="alamat" class="ff-sr">Alamat pengiriman</label>
                    <textarea id="alamat" name="alamat" class="ff-textarea" rows="3" placeholder="Nama jalan, nomor rumah, dan detail alamat lainnya">{{ $val('address', 'alamat') }}</textarea>
                </div>

                <div class="ff-block">
                    <h2 class="ff-h2">Catatan <small>(Opsional)</small></h2>
                    <label for="catatan" class="ff-sr">Catatan pesanan</label>
                    <textarea id="catatan" name="catatan" class="ff-textarea" rows="4" placeholder="Contoh: tidak pedas, extra saus, dll.">{{ $val('note', 'catatan') }}</textarea>
                </div>

                <div class="ff-block">
                    <h2 class="ff-h2">Kode Promo <small>(Opsional)</small></h2>
                    <label for="kode_promo" class="ff-sr">Kode promo</label>
                    <input type="text" id="kode_promo" name="kode_promo" class="ff-input" style="padding-left:18px;text-transform:uppercase" placeholder="Contoh: CAKE20" value="{{ $val('promo_code', 'kode_promo') }}">
                    @error('kode_promo')<p class="fx-error" style="margin-top:6px">{{ $message }}</p>@enderror
                    @if ($preview['promo'])
                        <p class="fx-muted" style="margin-top:6px">Promo {{ $preview['promo']->code }} aktif untuk {{ $preview['promo']->scopeLabel() }}.</p>
                    @endif
                    <p class="fx-muted" style="margin-top:6px">Lihat daftar kode voucher di halaman <a href="/promo#voucher" class="fx-link">Promo</a>.</p>
                </div>

            </div>

            {{-- RINGKASAN PESANAN --}}
            @include('components.order-summary', ['preview' => $preview, 'cta' => 'Pilih Pembayaran'])

        </form>
    </div>
</section>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const radios = document.querySelectorAll('input[name="tipe_pemesan"]');
    const alamatWrap = document.getElementById('alamatWrap');

    function toggleAlamat() {
        const selected = document.querySelector('input[name="tipe_pemesan"]:checked');
        alamatWrap.hidden = !(selected && selected.value === 'delivery');
    }

    radios.forEach(function (radio) {
        radio.addEventListener('change', toggleAlamat);
    });

    toggleAlamat();
});
</script>
@endpush