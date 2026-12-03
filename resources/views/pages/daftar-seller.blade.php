@extends('layouts.app')

@section('title', 'Daftar Seller - Funfull')

@section('content')
<section class="fx-page">
    <div class="container" style="max-width:920px">
        <a href="/" class="fx-link">← Kembali ke Beranda</a>
        <h1 style="margin-top:14px">Gabung Jadi Seller Funfull</h1>
        <p class="fx-muted" style="font-size:15px;margin:-10px 0 20px">Lengkapi data akun dan toko. Tim Admin akan memverifikasi pendaftaran sebelum tokomu tampil di katalog.</p>

        @if ($errors->any())
            <div class="fx-alert err">
                Periksa kembali isian berikut:
                <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('seller.register.store') }}" class="fx-stack">
            @csrf
            <div class="fx-card">
                <h2>1. Data Akun Pemilik</h2>
                <p class="fx-muted" style="margin-bottom:14px">Gunakan email yang berbeda dari akun pelanggan.</p>
                <div class="fx-grid2">
                    <div class="fx-field">
                        <label for="name">Nama pemilik</label>
                        <input id="name" name="name" class="fx-input" value="{{ old('name') }}" required maxlength="255" autocomplete="name">
                    </div>
                    <div class="fx-field">
                        <label for="phone">Nomor WhatsApp</label>
                        <input id="phone" name="phone" type="tel" class="fx-input" value="{{ old('phone') }}" required placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="fx-field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" class="fx-input" value="{{ old('email') }}" required autocomplete="email">
                    </div>
                    <div></div>
                    <div class="fx-field">
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" class="fx-input" minlength="8" required autocomplete="new-password">
                    </div>
                    <div class="fx-field">
                        <label for="password_confirmation">Konfirmasi password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" class="fx-input" minlength="8" required autocomplete="new-password">
                    </div>
                </div>
            </div>

            <div class="fx-card">
                <h2>2. Data Toko</h2>
                <div class="fx-grid2" style="margin-top:14px">
                    <div class="fx-field">
                        <label for="store_name">Nama toko</label>
                        <input id="store_name" name="store_name" class="fx-input" value="{{ old('store_name') }}" required maxlength="120" placeholder="Contoh: Dita Kitchen">
                    </div>
                    <div class="fx-field">
                        <label for="main_category">Kategori utama</label>
                        <select id="main_category" name="main_category" class="fx-select" required>
                            @foreach ($categories as $c)
                                <option @selected(old('main_category') === $c)>{{ $c }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="fx-field" style="grid-column:1/-1">
                        <label for="address">Alamat toko</label>
                        <input id="address" name="address" class="fx-input" value="{{ old('address') }}" required maxlength="255">
                    </div>
                    <div class="fx-field">
                        <label for="hours">Jam operasional</label>
                        <input id="hours" name="hours" class="fx-input" value="{{ old('hours', '08.00 - 21.00 WIB') }}" maxlength="60">
                    </div>
                    <div class="fx-field" style="grid-column:1/-1">
                        <label for="description">Deskripsi toko</label>
                        <textarea id="description" name="description" class="fx-textarea" maxlength="1000" placeholder="Ceritakan menu andalan dan keunggulan tokomu">{{ old('description') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="fx-card" style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
                <label style="display:flex;gap:10px;align-items:flex-start;font-size:14px;max-width:560px">
                    <input type="checkbox" name="terms" value="1" required @checked(old('terms')) style="margin-top:3px">
                    <span>Saya menyetujui <a href="/syarat-ketentuan" target="_blank" class="fx-link">syarat &amp; ketentuan</a> Funfull dan menjamin data yang diisi benar.</span>
                </label>
                <button type="submit" class="fx-btn green">Kirim Pendaftaran</button>
            </div>
        </form>

        <p class="fx-muted" style="margin-top:16px">Sudah punya akun Seller? <a href="{{ route('login') }}" class="fx-link">Masuk</a></p>
    </div>
</section>
@endsection
